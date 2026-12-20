# EnergyHost — Permanent Project Rules

> Read this file and `PROGRESS.md` before doing anything. They are the memory of this project across sessions and Claude
> accounts. Git history is the source of truth. `docs/` holds the requirement documents of the backend this app was built
> from (AmbitionHost); the billing, security and automation rules there still apply, the brand and design do not.

## 1. What we are building

A **100% self-hosted, standalone Laravel application** for EnergyHost (Indian web hosting company, JIXTECH PRIVATE LIMITED):
public marketing site + native cart/checkout + client dashboard + admin billing portal + live chat.

**Owner's standing rules:**
- **The frontend design is locked.** It is the uploaded EnergyHost design kept verbatim in `design/original/`
  (PHP prototype) and served from `public/assets/css/style.css` + `public/assets/img/*` (byte-identical copies, guarded by
  `DesignTest`). Never change its colours, layout or type. New pages and content are welcome, built from its own classes.
- **No WHMCS.** There is no WHMCS importer, legacy password provider, `legacy_whmcs_*` column or WHMCS link anywhere.
  The backend (billing, provisioning, domains, DNS, VPS, tickets, wallet, themes, roles) is our own.
- The backend must plug into any template (themes are swappable, brand is data, backend never depends on a theme).

## 2. Stack

- Laravel 12 on **PHP 8.2+** (composer `config.platform.php` is pinned to 8.2.0 so the lock installs on 8.2; CI runs 8.2, 8.3, 8.4).
  Blade templates + anonymous Blade components. Never put `<?xml` in a Blade file (breaks with `short_open_tag`): print it from PHP.
- Tailwind CSS v4 via Vite (`@theme` tokens in `resources/css/app.css`), vanilla JS modules (Alpine.js allowed if needed).
- Fonts self-hosted via `@fontsource/*` npm packages. No third-party font CDN.
- DB: SQLite locally (`database/database.sqlite`), MySQL/MariaDB in production. Migrations must stay portable.
- Payments (Phase 4): Razorpay (UPI / RuPay / cards / net banking) first, Stripe ready for USD.

## 3. Centralised pricing & currency rule (NON-NEGOTIABLE)

- **Never hardcode a price, renewal rate, TLD price or currency symbol in Blade, JS or a controller.**
- Live data lives in the DB tables: `currencies`, `hosting_plans`, `hosting_plan_prices`, `domain_tlds`, `domain_tld_prices`.
  The Admin Pricing Manager (`/admin/pricing`) edits these (inputs per month, stored as cycle totals). Model saves flush the pricing cache automatically.
- `config/ambition_pricing.php` is the **seed + fallback** catalogue only (`php artisan db:seed --class=PricingSeeder`).
  If the DB is empty or unreachable, `PricingService` falls back to it, so the site always renders prices.
- **One read path:** `App\Services\Pricing\PricingService` (singleton). In Blade use the components:
  - `<x-price plan="shared-business" />` per-month (or per-year for SSL) price in the active currency
  - `<x-price plan="..." cycle="annually" field="renewal_per_unit" />` (fields: `per_unit`, `price`, `renewal`, `renewal_per_unit`, `list_per_unit`, `list`)
  - `<x-price plan="..." all-cycles />` inside `[data-cycle-scope]` to follow a `<x-cycle-toggle>`
  - `<x-tld-price tld="co.in" action="register|renew|transfer" />`
  - `<x-currency-switcher />`, `<x-cycle-toggle>`, `<x-tax-note />` (e.g. "+18% GST" only while INR is active)
  - `<x-add-to-cart plan="..." cycle="..." />` posts to the internal cart.
- DB stores **cycle totals** (e.g. yearly ₹99/mo is stored as `price = 1188.00`); `PricingService::quote()` derives per-month figures.
  A currency with no explicit price row is auto-converted from the default currency with `currencies.exchange_rate`.
- Plan technical data also lives on `hosting_plans`: `resources` (JSON: cpu, ram, storage, io, iops, ep, nproc, php_workers,
  inodes, backups, security, …; labels/icons in `ambition.resource_labels`) and `free_domain` (e.g. `.in`). Offers and
  discount badges are derived, never typed: `PricingService::cycleSavings($group)`, `cheapestPlan()`, `cheapestPlanWithFreeDomain()`.
- Currency switcher: INR ₹ (default) / USD $ / EUR €. First visit: India → INR, every other country → USD (EUR only by choice);
  billing: India always INR + GST, abroad USD, or EUR when the client chose EUR (0% export, Stripe). Choice persists in `localStorage` + the unencrypted `eh_currency`
  cookie, which `ResolveCurrency` middleware reads (cookie > session > default) and mirrors into the session.
  JS (`resources/js/currency.js`) re-renders every `[data-amounts]` element instantly with no reload.
- Prices displayed with `.price` (tabular numerals). The cart always recalculates from `PricingService`; never trust a posted amount.
- Promo codes are evaluated only by `Promotions::evaluate()` on priced lines (cart, checkout, and again under a lock in
  `BillingService::placeOrder()`); the discount is a negative `discount` invoice item, so GST is charged on the discounted amount.

## 4. Internal routes only

- All "Buy now" / "Order" buttons → `POST /cart/add` (`route('cart.add')`). Domain search → `GET /domains/check` (JSON, RDAP-based, concurrent).
- Client login → `route('login')` (native Laravel auth); logged-in users → `route('dashboard')`.
- Link to a product group with `app(PricingService::class)->groupUrl('vps')` (route + anchor from the group's `route`/`anchor`
  in `config/ambition_pricing.php`), never a literal path. The original site's `*.php` URLs 301 to the new pages (`ambition.live_redirects`).
- Sensitive cart data (EPP/auth codes) is stored encrypted (`Crypt`) and never echoed back to the page.
  `domains.epp_code` uses the `encrypted` cast, is `$hidden`, and is shown only in the response to an explicit POST.

## 4a. Billing rules (Phase 4)

- Every invoice amount comes from `PricingService` via `BillingService`; never from the request. Tax only from `TaxCalculator`.
- Billing currency follows the billing country (INR in India, USD elsewhere), not the header switcher.
- An invoice is paid only through `BillingService::markPaid()` (idempotent, checks amount + currency, assigns the FY number).
  Gateways verify signatures; webhooks live under `/webhooks/*` (CSRF-exempt). `TestGateway` must never work in production.
- Client-area controllers call `$this->own($record)` before touching a record (another account's id → 404).
- **Wallet** (credit balance): only `WalletService` changes `users.wallet_balance` (row lock + `wallet_transactions` ledger line
  with `balance_after` + `Audit::log`). Funds come in only through billing staff at `/admin/clients/{user}#wallet` after the sales team
  takes payment (WhatsApp / UPI / bank); a top-up **requires a transaction ID, unique across top-ups**, and carries **no GST** (an advance,
  not a sale). Clients pay checkout or an unpaid invoice with `gateway=wallet` (full amount only); `payInvoice()` debits and calls
  `markPaid(..., 'wallet', 'WALLET-{line id}')` in one transaction, so GST stays on the invoice. One currency per wallet.
- **Management plans need a VPS:** `vps-managed` is an add-on (cPanel & WHM + server team), never a server. `Cart::needsServer()`
  blocks checkout until the cart has a `vps` plan or the client already owns a VPS service.
- **Sign-up** is short: account type (personal / business + company + GSTIN or VAT/tax ID), name, email, phone with country code
  (`config/dial_codes.php`), password (8+, letters + numbers). The address is asked at checkout. A 6-digit email code
  (`EmailCode`: hashed, 15 min, 5 tries, resend once a minute) must be entered before checkout (`email.code` middleware).
- Money in invoices/dashboard renders with `<x-money :amount :currency />` (2 decimals); status with `<x-status :status />`.

## 4b. White-label, security and automation rules (Phase 5)

- **Brand is data.** Company name, tagline, logo, support email, WhatsApp, phone, GSTIN, legal name, address and the active
  theme live in `site_settings`, edited at `/admin/settings`. `BrandService::apply()` (boot) overlays them onto `config('ambition.*')`,
  the mail From name and `billing.seller_state`. Views, mails and invoices read `config('ambition.name')` etc.: never type the
  company name, email or GSTIN into a view.
- **Themes:** a theme is `{root}/{slug}/theme.json` (`slug`, `name`, `version`, `author`,
  `description`, `screenshot`, `layouts`) + `views/` holding only the views it changes; `ThemeManager` puts the active
  theme's `views/` in front of `resources/views`. Roots: `resources/themes` (bundled: `default` = the approved light UI in
  `resources/views`, `cloud-pro` starter) and `config('admin.themes_path')` (ZIP uploads, default `storage/app/themes`).
  A theme only overrides Blade views and reads the same data contracts (`PricingService`, `<x-price>`, `<x-add-to-cart>`,
  `config('ambition.*')`); it never touches controllers, billing or provisioning. Backend services never render views.
  Keep overridable seams small: page sections that themes may restyle become components (e.g. `components/home/hero`).
  `/admin/themes` (admin role): gallery, staff-only live preview `?preview_theme=slug` (`ApplyTheme` middleware, session,
  `?preview_theme=off`), 1-click activate, ZIP install via `ThemeInstaller` (allow-listed files, no PHP tags/`@inject`,
  deny-listed calls, no admin/invoices/mail/billing/errors overrides, compiled Blade must parse). `/admin` always renders with
  the default theme; recovery from the shell: `php artisan theme:use default`. Every theme must render every public page (`ThemeTest`)
  and keep the locked EnergyHost look unless the owner asks for a new theme.
- **First-visit currency:** cookie > session > visitor country (`CountryResolver`: CF-IPCountry and other CDN headers, then
  optional `GEOIP_LOOKUP_URL`) mapped through `billing.currency_by_country` > default.
- **Admin URL + staff login:** the admin area lives under `config('admin.path')` (default `admin`, env `ADMIN_PATH`, changed by an
  admin at `/{path}/settings` > Admin URL, saved as `site_settings.admin_path`; reserved first segments of public routes are refused;
  cached routes are rebuilt). Staff sign in at `route('admin.login')` (`/{path}/login`, clients get the generic error); guests of the
  admin area are sent there (`redirectGuestsTo`). Never hardcode `/admin` or `is('admin/*')`: use the route names / `config('admin.path')`.
  A custom path is never listed in robots.txt. First admin: `php artisan admin:user`.
- **Roles:** `users.role` = client | support | billing | admin | staff (custom role), plus
  `users.staff_role_id` → `staff_roles` (permissions JSON). 32 permissions in `config/permissions.php`; system roles Administrator,
  Billing, Support, Sales, Domain team, Managed services team; custom roles at `/admin/staff/roles`, staff at `/admin/staff`.
  `EnsureStaff` checks the route name against `permissions.routes` (wildcards; **every new admin route needs an entry**), else
  falls back to the old `staff:billing` / `staff:admin` strings. Check with `$user->hasPermission()` or `@can('domains.manage')`.
  Clients and disabled staff get 404, missing permission 403, admins pass all; the last Administrator cannot be removed.
  Staff need 2FA when `ADMIN_REQUIRE_2FA`. First admin: `php artisan admin:user`.
  2FA is TOTP (`Totp`, `TwoFactor`) with hashed recovery codes.
- **Secrets:** server and registrar credentials are `encrypted` casts, write-only in forms (blank = keep), never echoed,
  and redacted by `Audit::log()`. Record every staff/security/provisioning action with `Audit::log($action, $subject, $meta)`.
- **Throttles carry a route prefix:** `throttle:N,M,route.name` (a plain `throttle:N,M` shares one counter per user across routes).
- **Automation:** provisioning goes through `Provisioner` (server drivers implement `ServerDriver`), registrar work through
  `DomainOperations` (drivers implement `RegistrarDriver`, DNS via `ManagesDns`). Both return a result and record the error on the
  record instead of throwing at the client. A plan is automated only when `server_module` + `server_package` are set.
  `server_module = vps` builds a VM through `VpsManager::provision()` (node by plan location + capacity).
- **Domain policy (owner, 2026-12-09):** buying (register / transfer / renew) is **manual**: paid domains keep `pending_action`
  until staff press Mark active / Mark renewed in the admin. `DomainOperations` never calls `register/transfer/renew` on a driver.
  Nameservers, DNS, lock, EPP and sync are **automatic** through the registrar API. **BigRock** (`'manual' => true`) is the only
  registrar where NS/DNS are also done by hand (a `manual_task` is raised). Registrar modules are listed in `config/registrars.php`
  (`class`, `fields`, `docs`, `manual`, `experimental`); a new registrar = one driver class + one config entry + an `Http::fake` test.
- **EPP codes (blueprint):** never shown to a client from the API. Locked for `registrars.epp_lock_days` (60) after purchase; then a
  request = ticket + staff alerts (`EppRequests`); staff fetch the code once in admin. Per-TLD `auto_purchase` is the only automatic
  buying path. Clients keep our nameservers unless `clients_can_change_nameservers` is on.
- **Renewals:** bill `services.recurring_amount` / `domains.recurring_amount` (per year), catalogue price only as fallback
  or on downgrade. Invoice loop 10 / 5 / 3 days, suspend on the due date (`config/billing.php`); unpaid invoices are proformas.
- **Clients:** `client_number` ("Client #N") and a unique 6-digit `support_pin` (hidden, redacted in Audit); search
  clients only through `User::search()`.
- **Order alerts:** every order → Telegram (team chat) + mail to sales (+ domain team when it has a domain) via `OrderAlerts`;
  `orders:remind-pending` repeats on Telegram every N minutes (default 30) while a paid order is not active. Settings in `/admin/settings`.
- **Crons** (`routes/console.php`, record a heartbeat in `cron_runs`): `billing:generate-renewals`, `billing:process-overdue`,
  `domains:sync`, plus `queue:work --stop-when-empty` every minute. Production needs `* * * * * php artisan schedule:run`.
- **Pay all:** `BillingService::massPay()` raises an `invoices.type = mass_pay` invoice of `invoice_payment` items (no GST, never
  an FY number); paying it runs `markPaid` on each original. Revenue, overdue and invoice lists use `Invoice::billable()` (type `tax`).
- **DNS hosting:** only through `DnsManager` (`app/Services/Dns`). A zone lives at a `DnsProvider` (`cloudflare` API token +
  account ID, or `powerdns` on our VPS: API URL + key + cluster nameservers); credentials are `encrypted`, write-only. Our `dns_records`
  table is the source of truth: every add/edit/delete is validated by `RecordRules` and published with `push()` (Cloudflare per-record
  reconcile with `remote_id`; PowerDNS RRset REPLACE/DELETE). Domains without a zone still push to the registrar DNS. Default
  nameservers = `billing.nameservers`, edited at `/admin/dns/providers` (site_settings `nameservers`). Live NS checks go through
  `NsLookup` (faked in tests). Zone editor UI = `components/dns/zone-editor` (+ `record-form`, `nameservers`) for admin and client.
- **VPS control:** only through `VpsManager` (audits every action, returns `[ok, client message]`, technical errors go to the
  audit log). New root/VNC passwords are shown only in the POST response: never stored, flashed or logged. The `simulator` driver
  is refused in production. Features a panel lacks are hidden via `supports()`.
- **Cache arrays, not objects:** `cache.serializable_classes = false`, so an object read back from the cache is
  `__PHP_Incomplete_Class`. Tests serialize the array store too (`tests/TestCase.php`) so this fails in CI, not in production.
  (idempotent), chunked, `--dry-run` rolls back. Never call it from the site at runtime.

## 5. Zero broken links rule

- Every link in the header mega-menu, footer sitemap and pages must use `route('name')` for a route that exists in
  `routes/web.php` and renders a styled Blade view. Never link to a page "that will exist later": add it to the menu
  in the same commit that creates the route.
- `tests/Feature/RouteAuditTest.php` crawls every internal link from `/`. It must pass before every commit (`php artisan test`).
  It also requires every page in `SeoController::publicRoutes()` (the sitemap list) to be linked somewhere.

## 5a. SEO rules

- Every public page passes `title` and `description` to `@extends('layouts.app', [...])`; private pages pass `'noindex' => true`
  and their route name goes in `SeoController::PRIVATE`. The layout renders canonical, Open Graph, Twitter and Organization JSON-LD.
- Product pages add `<x-product.schema group="..." />` (Product/AggregateOffer priced by `PricingService`) and `<x-product.faq-section>` (FAQPage).
- JSON-LD is printed with `{!! \App\Support\JsonLd::encode($data) !!}` (it adds `@context`), never multi-line `@json()`.
  Never type `'@context'` in a Blade file: Laravel 12.75+ compiles it as a directive even inside an echo (`JsonLdTest` guards this).
- `/sitemap.xml` and `/robots.txt` are dynamic routes; there is no static `public/robots.txt`. Outside production robots disallows everything.

## 6. Design system: EnergyHost (locked)

- **Public site:** `public/assets/css/style.css` is the original stylesheet, unchanged. Palette tokens there: `--bg #F2F3EF`,
  `--ink #0F1A16`, `--forest #0E2A22`, `--lime #D5F26B`, `--green #2E7D5B`, `--mint`, `--lavender`, `--orange`. Fonts:
  Space Grotesk (display) + Inter (body), self-hosted via `@fontsource/*` in `resources/css/energyhost.css`.
  `energyhost.css` only adds classes the original had no equivalent for (currency pills, prose, form errors); it never
  redefines a design token. Laravel views use the original class names (`panel`, `hero`, `plan`, `btn btn-lime`, `faq`, …).
- **Building blocks** (`resources/views/components/eh/*`): hero, page-hero, section-head, plans (cycle toggle + `<x-price>` +
  cart form), compare-table, faq (FAQPage JSON-LD), steps, dark-tiles, feature-cards, forest-band, field, billing-fields,
  auth, flash, icon, logo, text. Page copy lives in `config/energyhost.php`; prices inside copy are tokens
  `{price:slug}`, `{price:slug:year}`, `{tld:com}` rendered by `App\Support\Copy` / `<x-eh.text>` (themes use `<x-eh.text>`:
  static calls are not allowed in uploaded themes).
- **Client area + admin** use the Tailwind UI kit (`resources/css/app.css`) with tokens retuned to the EnergyHost palette
  (ink, green-ink primary `#1F5C43`, lime tints, Space Grotesk + Inter). Token names (`cobalt`, `indigo`, …) are kept so
  every view follows; change values in `@theme`, never raw hex in Blade.
- **Contrast (WCAG AA):** body ≥ 4.5:1, large text ≥ 3:1. Lime is a background with ink text, never text on white.
- Copy: plain, sentence case, user-centred, active verbs. Indian context: GST, UPI, RuPay, ₹ first.
- **Reviews and ratings must be real.** Never invent quotes, ratings or figures; illustrative numbers are labelled.
- Every page: responsive to 360px, visible keyboard focus, semantic headings, `aria` where needed.

## 7. Code map

```
config/ambition.php               brand, trust signals, contact, domain-availability driver
config/ambition_pricing.php       pricing SEED + FALLBACK (currencies, groups, plans, TLDs)
app/Enums/BillingCycle.php        monthly…triennially, months(), label()
app/Models/{Currency,HostingPlan,HostingPlanPrice,DomainTld,DomainTldPrice}.php
app/Services/Pricing/PricingService.php   single read path (quote, amounts, tlds, format, clientConfig)
app/Services/Pricing/CatalogCompiler.php  DB → normalised catalogue, config fallback, currency auto-convert
app/Services/Domains/DomainAvailability.php  RDAP availability (registrar driver can replace lookup())
app/Services/Cart/Cart.php        session cart (stores choices, prices recalculated)
app/Http/Middleware/ResolveCurrency.php
resources/js/currency.js          currency + billing-cycle engine
app/Http/Controllers/ContactController.php  /contact form → Inquiry model (+ InquiryReceived mail, honeypot, throttle)
app/Http/Controllers/SeoController.php      sitemap.xml, robots.txt, publicRoutes() (also used by RouteAuditTest)
app/Http/Controllers/Auth/LoginController.php  client-area login/logout
resources/js/{currency,menu,domain-search}.js  currency+cycle engine, mega-menu/drawer, live RDAP search
resources/js/ui.js                progressive enhancement: specs drawers, tabs, speed model, TLD ticker, cache purge, play demos
resources/views/components/*      price, tld-price, add-to-cart, tax-note, pricing-boot, money, status, product/schema (UI kit for client/admin)
resources/views/components/eh/*   EnergyHost building blocks (see section 6)
app/Support/Copy.php              {price:..}/{tld:..} tokens + **bold** in config copy, brand rename
config/energyhost.php             all public page copy (nav, footer, home, shared, cloud, agents, vps_pages, domains, legal, …)
resources/views/layouts/app.blade.php       EnergyHost layout: announce bar, header (nav, currency pills, cart), footer, chat
resources/views/home.blade.php, hosting/{shared,cloud,agents,vps-page}.blade.php (vps-page: vps|n8n|hermes|openclaw)
resources/views/pages/{domains,domain-search,domain-transfer,contact,about,status}.blade.php, legal/page.blade.php ($doc)
app/Http/Controllers/DomainController.php   domains.check (JSON) + domains.search (server-rendered results, noindex)
resources/js/energyhost.js        public bundle: currency, billing toggle, tabs, forms, chat
resources/views/errors/*          standalone error pages on style.css
tests/Feature/{DesignTest,CatalogueTest,PagesAndAuthTest,PhaseThreeTest}.php   design lock, catalogue, pages
app/Support/Icons.php + resources/icons/lucide.php   vendored Lucide icons for client/admin (`npm run icons`)

# Live chat (Urja)
config/chat.php                   assistant name, optional OpenAI-compatible AI (CHAT_AI_KEY/URL/MODEL), escalation words, extra knowledge
app/Services/Chat/Urja.php        answers only from site FAQs (+ chat.knowledge); escalates refunds, legal, unknown questions
app/Http/Controllers/ChatController.php + app/Models/{ChatThread,ChatMessage}.php   routes chat.* (POST JSON, throttle)
                                  guests: email + session-scoped threads, escalation = Inquiry; clients: escalation = real Ticket
resources/js/chat.js + resources/views/partials/chat.blade.php   original ehc-* widget; tests/Feature/Chat/ChatTest.php

# Phase 4: client billing
config/billing.php                GST rate, seller state, SAC, LUT ARN, invoice prefix, gateways (preferred, test_mode), GST state codes
config/countries.php              ISO country list for billing addresses
app/Models/{Order,Service,Domain,Invoice,InvoiceItem,Payment,Ticket,TicketMessage}.php   (+ User billing fields, billingSnapshot())
app/Services/Billing/TaxCalculator.php    place of supply → intra (CGST+SGST) / inter (IGST) / export (0%, USD)
app/Services/Billing/BillingService.php   placeOrder, markPaid (idempotent, FY invoice numbers), renew, prorated upgrade
app/Services/Payments/{PaymentGateway,RazorpayGateway,StripeGateway,TestGateway,GatewayManager}.php
app/Services/Support/TicketService.php    open/reply tickets, emails the support desk (TicketUpdated)
app/Events/InvoicePaid.php        provisioning hook (fired once per paid invoice)
app/Http/Requests/{BillingDetails,Register,Account}Request.php + app/Rules/Gstin.php (checksum + state)
app/Http/Controllers/{CheckoutController,WebhookController}.php, Auth/{Register,PasswordReset}Controller.php
app/Http/Controllers/Client/*     Dashboard, Service, Domain, Invoice (pay + gateway returns), Ticket, Account; Concerns::own() → 404
app/Support/Status.php            status → [label, pill class]; use <x-status :status="..." />
resources/views/layouts/client.blade.php   client portal shell (fixed sidebar, top bar: search, currency, cart, bell, Order new service)
resources/views/{auth,checkout,billing,dashboard}/*   auth pages, checkout steps, gateway pages, client area (all noindex)
resources/views/components/{flash,status,money,checkout-steps}.blade.php, components/form/{field,billing-fields}.blade.php
tests/Feature/Billing/*           checkout + GST, gateways/webhooks, auth, client area (link crawl, ownership, renew/upgrade, domains, tickets)

# Phase 5: white-label, security, automation, admin
app/Models/SiteSetting.php + app/Services/Brand/{BrandService,ThemeManager}.php   brand + theme engine (cached)
app/Services/Geo/CountryResolver.php      visitor country for the first-visit currency
app/Services/Auth/{Totp,TwoFactor}.php    TOTP 2FA + recovery codes; Client\SecurityController, views auth/two-factor, dashboard/security
app/Http/Middleware/EnsureStaff.php       `staff[:role]` alias; config/admin.php (2FA required, cron staleness, monitored commands)
app/Support/Audit.php + app/Models/AuditLog.php   audit trail (secrets redacted)
app/Models/{Server,Registrar,DnsRecord,TicketAttachment,CronRun,ImportRun}.php
app/Services/Provisioning/{ServerDriver,Provisioner}.php + Drivers/{Cpanel,DirectAdmin}Driver.php
app/Services/Registrars/{RegistrarDriver,ManagesDns,DomainOperations,Contact}.php + Drivers/{Namecheap,ConnectReseller,Cosmotown}Driver.php
app/Listeners/ProvisionPaidInvoice.php    InvoicePaid → provision / register / transfer / unsuspend (queued, after commit)
app/Console/Commands/{GenerateRenewals,ProcessOverdue,SyncDomains,AdminUser}.php (+ Concerns/RecordsHeartbeat)
app/Http/Controllers/Admin/*              Dashboard, Pricing, Settings, Server, Registrar, Client, Service, Domain, Invoice, Ticket, Audit, Migrate
resources/views/layouts/admin.blade.php   admin shell (nav filtered by role); views in resources/views/admin/*
resources/views/invoices/document.blade.php   the GST invoice body (shared by client + admin invoice pages)
tests/Feature/{WhiteLabelTest,Security/*,Automation/*,Admin/*}.php

# Phase 6: client portal, VPS control panel, theme manager
app/Http/Controllers/Client/{Dashboard,Search,Vps,SshKey}Controller.php + app/Services/Client/Notifications.php   KPIs, Pay all, search, bell
app/Services/Virtualization/{VpsDriverInterface,VpsManager,VpsStatus,VncConsole}.php + Drivers/{Virtualizor,Proxmox,SolusVm,Simulator}Driver.php
app/Models/{VpsNode,SshKey}.php + config/virtualization.php (OS list, status cache, poll interval)   /admin/vps-nodes (encrypted creds)
resources/views/dashboard/vps/{index,show}.blade.php   power, OS reinstall, root password, SSH keys, telemetry, noVNC console
app/Services/Brand/{ThemeManager,ThemeInstaller,ThemeValidationException}.php + app/Http/Middleware/ApplyTheme.php   themes
app/Http/Controllers/Admin/ThemeController.php + resources/views/admin/themes.blade.php   /admin/themes gallery, preview, activate, ZIP
app/Console/Commands/ThemeUse.php         php artisan theme:use [slug]
resources/themes/{default,cloud-pro}/     bundled themes (theme.json + screenshot.svg; cloud-pro/views overrides components/eh/{hero,page-hero})
tests/Feature/{Vps/VpsControlTest,Admin/ThemeTest}.php

# Catalogue, cart + coupons
config/ambition_pricing.php       EnergyHost plans: shared-{spark,boost,power}, cloud-{charge,surge,turbo}, vps-{volt,thunder,titan},
                                  agent-{n8n,hermes,openclaw}-{volt,thunder,titan}; monthly = yearly rate = renewal; 61 TLDs; INR/USD/EUR
config/ambition.php live_redirects         original *.php paths → route (+anchor), 301 (routes/web.php legacy.live.*)
app/Models/PromoCode.php + app/Services/Cart/Promotions.php   coupon rules; Cart::summary() = lines, savings, discount, total
app/Http/Controllers/CartController.php    cart.cycle, cart.promo, cart.promo.remove; Admin\CouponController (/admin/coupons, staff:billing)
resources/views/cart/index.blade.php + components/art/empty-cart   two-column cart; discount = negative `discount` invoice item
tests/Feature/{Billing/CartCouponTest,CatalogueTest}.php

# Wallet + sign-up with email code
app/Models/WalletTransaction.php + app/Services/Billing/WalletService.php   topUp (transaction ID), adjust, payInvoice, canPay
app/Http/Controllers/Client/WalletController.php + dashboard/wallet   balance, ledger, "Add funds on WhatsApp" (AMBITION_SALES_WHATSAPP)
app/Http/Controllers/Admin/WalletController.php + admin/wallet/index   /admin/wallet ledger; POST admin.clients.wallet (staff:billing)
components/wallet-option.blade.php        "Wallet" payment radio on checkout and invoice pages (disabled + "Add funds" when short)
app/Http/Requests/RegisterRequest.php, Auth/EmailVerificationController, Services/Auth/EmailCode, Mail/EmailVerificationCode,
Middleware/EnsureEmailVerified (`email.code`), views auth/{register,verify-email}
tests/Feature/Billing/{WalletTest,AuthTest}.php

# DNS manager
app/Models/DnsProvider.php + migration 2026_12_14 (domains.dns_*, dns_records.proxied/remote_id), config/dns.php (default_ip, max_records)
app/Services/Dns/{DnsDriver,DnsManager,RecordRules,NsLookup,DnsException}.php + Drivers/{Cloudflare,PowerDns}Driver.php
app/Http/Controllers/Admin/{Dns,DnsProvider}Controller.php   /admin/dns (zones, staff:support,billing), /admin/dns/providers (staff:admin)
Client\DomainController storeDns/updateDns/destroyDns/exportDns/enableDns; views admin/dns/*, components/dns/*
tests/Feature/Dns/DnsManagerTest.php
```

## 8. Workflow & handoff rule

- Work on the assigned `claude/*` branch; commit with clear messages; run `php artisan test` and `npm run build` before committing.
- Setup from a fresh clone: `composer install && npm install && cp .env.example .env && php artisan key:generate && touch database/database.sqlite && php artisan migrate --seed && npm run build`.
- **After EVERY completed task or prompt, update `PROGRESS.md`** with: (a) completed files & routes,
  (b) current architecture notes, (c) the exact next step to execute. Then commit.
