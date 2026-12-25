# EnergyHost — Progress

Updated 2026-12-25. The backend history before this repository lives in the git history of its source project;
this file tracks EnergyHost from its first commit.

## (a) Done

1. **Design import** (`design/original/`): the uploaded EnergyHost PHP prototype, kept as the reference. Its stylesheet and
   images are served byte-identical from `public/assets/` (guarded by `tests/Feature/DesignTest.php`).
2. **Backend import without WHMCS**: billing (GST invoices, Razorpay/Stripe/test gateways, wallet, coupons, credit notes,
   quotes), client area, admin (roles, staff, pricing, clients, orders, services, domains, DNS, servers, registrars, VPS
   nodes, tickets, themes, audit), provisioning, registrar drivers, DNS manager, VPS control, renewals and crons.
   Removed: WHMCS importer, admin migration page, legacy WHMCS password provider and `legacy_whmcs_*` columns.
3. **Catalogue** (`config/ambition_pricing.php`): Spark ₹39, Boost ₹99, Power ₹199; Charge ₹149, Surge ₹249, Turbo ₹349;
   VPS Volt ₹899, Thunder ₹1,099, Titan ₹1,399; n8n / Hermes Agent / OpenClaw on the same three VPS sizes; monthly = yearly
   rate = renewal; 61 TLDs; INR / USD / EUR. VPS plans are located in India (node placement).
4. **Public pages in the EnergyHost design** (all copy in `config/energyhost.php`):
   `/` home, `/shared-hosting`, `/cloud-hosting`, `/vps-hosting`, `/ai-agents`, `/n8n-hosting`, `/hermes-hosting`,
   `/openclaw-hosting`, `/domains`, `/domains/search` (noindex results), `/domains/transfer`, `/contact`, `/about`,
   `/status`, `/terms`, `/privacy`, `/refund-policy`, `/acceptable-use`, cart, checkout, auth pages, gateway pages,
   error pages. The original `*.php` URLs 301 to the new routes.
5. **Client area + admin** retuned to the EnergyHost palette and fonts (Tailwind tokens in `resources/css/app.css`),
   EnergyHost logo mark, theme preview bar styled inline.
6. **Themes**: bundled `cloud-pro` starter rebuilt on `components/eh/{hero,page-hero}`; `<x-eh.text>` lets themes render
   copy tokens without static calls.
7. **Live chat "Urja"** (original `ehc-*` widget): answers from the site FAQs with live prices, optional
   OpenAI-compatible AI (`CHAT_AI_KEY`), escalates refunds / legal / unknown questions to a real ticket (signed-in
   client) or a contact inquiry (guest). Tickets tab lists the client's tickets and opens new ones.
8. Header currency switcher is a dropdown (`<details data-currency-menu>`, works without JS, closes on outside
   click / Escape); the footer currency switcher was removed (owner, 2026-12-20).
9. `admin:user`: generated passwords are 16 letters/digits (no symbols to mistype), `--reset-password`, `--password`;
   admin 2FA is required by default only when APP_ENV=production; staff without 2FA see a clear banner on Security.
10. Staff always land in the admin after login (any login page; a remembered client/public URL is dropped, a remembered
    admin URL is kept). Public header shows "Admin panel" for staff, client top bar has an "Admin panel" button.
11. Admin > Clients > **Add client** (`admin.clients.create|store`, permission `clients.edit`): personal/business,
    GSTIN checked, optional password (blank = 14 letters/digits, shown once on the client page), email marked verified.
12. Pricing Manager: **Add a plan** (`admin.pricing.plans.add`): group (+ agent for AI Agent VPS), name, monthly
    price in the default currency (monthly + yearly, renewal the same), features, specs, server module/package.
    Saved with `hosting_plans.custom = true` (migration 2026_12_20_000002), listed with catalogue plans, sold on the
    group's page (VPS/agent pages build their cards from the group, compare table keeps the 3 catalogue plans).
    Each plan also has an editable **Features** list.
13. Admin > Clients > client > **Login as client** (`admin.clients.impersonate`, permission `clients.login_as`, audited,
    client accounts only) with a "Back to admin" bar (`impersonate.leave`). Staff opening `/dashboard` go to the admin
    (`client.area` middleware; Security page stays open). Staff 2FA requirement is an admin setting
    (`site_settings.admin_require_2fa`, off by default; `.env` ADMIN_REQUIRE_2FA is no longer read).
14. Paid services stay **pending** until the provisioner builds them (plan with server module + package) or staff press
    **Mark active** (service page, list menu, bulk). Panel VPS nodes must have the default OS template.
15. Browser QA by three testers (client checkout INR/USD/EUR + GST, admin automation with the simulator VPS node,
    public site + 360px): fixes for chat price answers, cart gap, 360px overflow, contact company line, wallet currency,
    simulator VM ids, readable server connection errors.
16. Tests: 309 passing (`php artisan test`), `npm run build` clean (`tests/Feature/Admin/AdminWorkflowTest.php`).
17. Removed from the admin on the owner's request: Themes (ThemeManager, ZIP installer, preview, `theme:use`,
    resources/themes), UI kit page and Mass mail (controller, view, routes, `themes.manage` permission). The mailable
    `MassMailMessage` stays: it sends single staff emails to a client and template tests. Tests: 299 passing.
18. QA round 2 (client orders for every plan/domain in INR/USD/EUR, admin crawl of 77 pages, security probe):
    Turbo yearly gives one .com/.in registration its first year free (`Cart::applyFreeDomains`, `PricingService::freeDomainTlds`);
    checkout plan-domain errors show; each cart domain suggested to one plan; admin edits a client's profile + address
    (`admin.clients.details`); a renewal marked done before the queue runs is not queued again; security headers,
    trusted hosts, email change needs password + code, password change signs out other devices, drafts hidden from
    clients, test payment only on unpaid invoices and off by default; composer audit clean. Tests: 307 passing.
19. Pre-launch review: never-paid new orders with a promo code are now cancelled like the others, and the order itself closes
    too (`ProcessOverdue` + `OrderManager::cancel`); a paid upgrade replaces an open renewal invoice with one at the new
    price (`BillingService::repriceOpenRenewal`, skipped when "Pay all" has just paid it); CI runs on pushes to `main`;
    Composer packages updated for security advisories. Migrations + seed checked on MariaDB 10.4.
    Tests: 310 passing (`tests/Feature/Billing/OverdueAndUpgradeTest.php`).
20. The site is live at https://energyhost.in (cPanel). Admin + client area restyled to the website: staff login on the public
    layout, forest sidebar with lime active pill, flat white cards, pill buttons (`resources/css/app.css`, `components/ui/*`).
21. **Domain prices in INR only** (`/admin/pricing#tlds`): USD / EUR are shown converted and follow the exchange rate.
22. **Domain mapping** (`/admin/domains/mapping`, `Admin\DomainMappingController`, migration 2026_12_25_000001): client + registrar
    account confirmed by the registrar API, many accounts per registrar, live nameserver check (`domains:check-ns`), nameserver
    changes through the API for staff and for the client of a mapped domain.
23. **Login as client** also in the client list; password, support PIN, 2FA, EPP and VPS password are locked meanwhile
    (`BlockWhileImpersonating`). Tests: 315 passing. The migration was run on SQLite only, not on MySQL yet.

## (b) Architecture notes

- Public site = `layouts/app.blade.php` + `components/eh/*` on the original `style.css`; extra classes only in
  `resources/css/energyhost.css`; JS bundle `resources/js/energyhost.js` (currency, billing toggle, tabs, forms, chat).
- Prices only through `PricingService` (`<x-price>`, `{price:slug}` tokens via `App\Support\Copy`).
- Currency cookie `eh_currency` (unencrypted, read by `ResolveCurrency`).
- Brand renames (`/admin/settings`) also rewrite `config('energyhost')` copy (`BrandService::apply`).
- Domain availability uses RDAP (rdap.org); tests fake it.

## (c) Next steps

1. Owner: set production `.env` (APP_URL, mail, Razorpay/Stripe keys, `AMBITION_*` brand values, `ADMIN_PATH`,
   optional `CHAT_AI_KEY`), upload `public/build` (not in git), run `php artisan migrate --seed --force` (seed on the first
   deploy only: it resets catalogue prices), `php artisan admin:user`, `php artisan optimize`, and the cron.
2. Add real servers / registrars / VPS nodes in the admin and map plans to packages (`server_module`, `server_package`).
3. Optional: admin screen to read chat transcripts and rate answers (`chat_threads`, `chat_messages` are stored).
4. Exists in AmbitionHost, not here yet (owner to pick): SMTP + email-code settings in the admin, payment history (transactions),
   service details edit (server, username, plan), staff profile, welcome email, buying mode + registrar per extension, client
   nameserver requests, domain delete / rename, order risk score, daily renewal digest on Telegram, service transfers between
   clients, win-back offer, domain search source, Titan / Google email plans, SSH server panel, BIND DNS driver, AI access (MCP).
