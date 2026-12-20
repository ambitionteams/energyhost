<?php

/*
| EnergyHost brand, trust signals, contact details and shared copy.
| Brand values are defaults: /admin/settings (site_settings, BrandService) overrides them at runtime.
| Prices are NOT here: see config/ambition_pricing.php / PricingService. Page copy lives in config/energyhost.php.
*/

return [
    'brand' => env('AMBITION_BRAND', 'EnergyHost'),
    'tagline' => env('AMBITION_TAGLINE', 'Hosting without the fine print. The price you join at is the price you renew at, this year, next year and every year after.'),
    'logo_url' => env('AMBITION_LOGO_URL'),
    'theme' => env('AMBITION_THEME', 'default'),   // slug of a theme in resources/themes or storage/app/themes (ThemeManager, /admin/themes)
    'domain' => 'energyhost.in',
    'legal_name' => env('AMBITION_LEGAL_NAME', 'JIXTECH PRIVATE LIMITED'),
    'address' => env('AMBITION_ADDRESS', 'Pahari, Ramkrishna Nagar, Patna, Bihar 800007'),
    'gstin' => env('AMBITION_GSTIN', '10AAGCJ9699B1ZH'),

    'seo' => [
        'description' => 'Shared hosting from ₹39/month, cloud hosting and AI agent VPS in India. Monthly billing, no lock-in, free SSL and the same price on renewal.',
        'og_image' => 'images/og-default.png',   // 1200x630, relative to /public
        'twitter' => env('AMBITION_TWITTER', ''),
        'same_as' => array_values(array_filter(explode(',', (string) env('AMBITION_SOCIAL_URLS', '')))),
    ],

    'trust' => [
        'payments' => ['UPI', 'Cards', 'Net banking', 'Wallets'],
    ],

    // Announcement bar above the header. Empty text = no bar.
    'offer_bar' => [
        'text' => env('AMBITION_OFFER_BAR', 'Launch offer: Spark at {price:shared-spark}/mo for life, for our first 1,000 customers.'),
        'cta' => 'Claim Spark',
    ],

    // Lifetime Spark price applies to the first N Spark customers (shown on the shared hosting page).
    'spark_lifetime_cap' => (int) env('ENERGYHOST_SPARK_CAP', 1000),

    'server_location' => env('AMBITION_SERVER_LOCATION', 'India'),

    // Icon per product group (cart items, menus). Unknown groups fall back to "server".
    'group_icons' => [
        'shared' => 'zap', 'cloud' => 'cloud', 'vps' => 'terminal', 'agent' => 'bot', 'domains' => 'globe',
    ],

    // Cart trust strip.
    'cart_trust' => [
        ['shield-check', '7-day refund on hosting', 'Shared and Cloud hosting. Domains and VPS are not refundable.'],
        ['zap', 'Instant setup', 'Shared and Cloud start as soon as payment clears; VPS in 4 to 24 hours.'],
        ['credit-card', 'Pay your way', 'UPI, cards, net banking and wallets'],
    ],

    'contact' => [
        'sales_email' => env('AMBITION_SALES_EMAIL', 'sales@energyhost.in'),
        'support_email' => env('AMBITION_SUPPORT_EMAIL', 'support@energyhost.in'),
        'billing_email' => env('AMBITION_BILLING_EMAIL', 'billing@energyhost.in'),
        'abuse_email' => env('AMBITION_ABUSE_EMAIL', 'abuse@energyhost.in'),
        'phone' => env('AMBITION_PHONE', ''),
        'whatsapp' => env('AMBITION_WHATSAPP', ''),
        'sales_whatsapp' => env('AMBITION_SALES_WHATSAPP', env('AMBITION_WHATSAPP', '')),
        'hours' => 'Live chat and tickets, day and night.',
        'reply_time' => 'We reply to every message within a few hours, usually much sooner.',
        'inquiry_recipient' => env('AMBITION_INQUIRY_EMAIL', env('AMBITION_SALES_EMAIL', 'sales@energyhost.in')),
        'languages' => 'Hindi and English',
        'departments' => ['sales' => 'Choosing a plan', 'support' => 'Technical support', 'billing' => 'Billing & GST invoices', 'partnership' => 'Partnerships'],
    ],

    'domains' => [
        // Availability driver: 'rdap' (free, public registry lookups). Registrar API drivers plug into the same interface.
        'availability_driver' => env('DOMAIN_AVAILABILITY_DRIVER', 'rdap'),
        'rdap_endpoint' => env('DOMAIN_RDAP_ENDPOINT', 'https://rdap.org/domain/'),
        'cache_seconds' => 600,
        'timeout' => 6,
        'hero_tlds' => ['com', 'in', 'co.in', 'net'],
        'categories' => ['popular' => 'Popular', 'india' => 'India', 'tech' => 'Tech', 'new' => 'New'],
        // Sold on request only (no online checkout).
        'manual_tlds' => ['ai'],
    ],

    // Service status (/status). state: operational | degraded | outage | maintenance.
    'status' => [
        'uptime_30d' => env('AMBITION_UPTIME_30D', '99.9%'),
        'services' => [
            'Shared hosting' => 'operational',
            'Cloud hosting' => 'operational',
            'VPS & AI agents' => 'operational',
            'Email' => 'operational',
            'DNS' => 'operational',
            'Billing & client area' => 'operational',
        ],
    ],

    'spec_labels' => [
        'websites' => 'Websites', 'storage' => 'Storage', 'bandwidth' => 'Bandwidth', 'email' => 'Email accounts',
        'databases' => 'Databases', 'backups' => 'Backups', 'visits' => 'Monthly visits', 'staging' => 'Staging site',
        'cpu' => 'CPU', 'ram' => 'Memory', 'ip' => 'IP addresses', 'models' => 'Model size', 'accounts' => 'Client accounts',
        'whm' => 'WHM access', 'aliases' => 'Aliases', 'webmail' => 'Webmail', 'validation' => 'Validation',
        'domains' => 'Covers', 'warranty' => 'Warranty', 'subdomains' => 'Subdomains', 'sending' => 'Sending limit',
        'location' => 'Location', 'apps' => 'Apps',
    ],

    /*
    | Labels for the "See full server specs" drawer and the resources rows of comparison tables
    | (keys of `resources` on each plan in config/ambition_pricing.php / hosting_plans.resources).
    | Each entry: [label, lucide icon name, short explanation shown under the label].
    */
    'resource_labels' => [
        'cpu' => ['CPU', 'cpu', 'Guaranteed processor share'],
        'ram' => ['RAM', 'memory-stick', 'Physical memory for PHP and MySQL'],
        'storage' => ['Storage', 'hard-drive', 'Enterprise NVMe Gen4 SSD'],
        'io' => ['Disk I/O', 'gauge', 'CloudLinux LVE throughput limit'],
        'iops' => ['IOPS', 'activity', 'CloudLinux LVE operations per second'],
        'ep' => ['Entry processes', 'git-branch', 'Simultaneous PHP/CGI connections'],
        'nproc' => ['Processes (NPROC)', 'layers', 'Total processes for your account'],
        'php_workers' => ['PHP workers', 'zap', 'Uncached requests served in parallel'],
        'inodes' => ['Inodes', 'files', 'Files and folders you can store'],
        'php' => ['PHP versions', 'code', 'Switch per site from cPanel'],
        'network' => ['Network', 'network', 'Indian upstream carriers'],
        'ipv6' => ['IPv6', 'globe', 'Routed to your server'],
        'virt' => ['Virtualisation', 'box', 'Your own kernel'],
        'inference' => ['Inference', 'brain', 'Open-source models, on your server'],
        'backups' => ['Backups', 'archive-restore', 'Self-service restore from cPanel or panel'],
        'security' => ['Security', 'shield-check', 'Malware, WAF and brute-force protection'],
        'ddos' => ['DDoS protection', 'shield', 'Network-level filtering'],
        'management' => ['Management', 'wrench', 'Setup, security updates, monitoring and fixes'],
    ],

    /*
    | Old URLs of the first EnergyHost site (plain PHP pages), 301-redirected so bookmarks and search rankings carry over:
    | [path, route name, #anchor or null]. Inbound only: nothing links to them.
    */
    'live_redirects' => [
        ['/index.php', 'home', null],
        ['/shared-hosting.php', 'hosting.shared', null],
        ['/cloud-hosting.php', 'hosting.cloud', null],
        ['/vps-hosting.php', 'hosting.vps', null],
        ['/ai-agents.php', 'hosting.agent', null],
        ['/n8n-hosting.php', 'hosting.agent.n8n', null],
        ['/hermes-hosting.php', 'hosting.agent.hermes', null],
        ['/openclaw-hosting.php', 'hosting.agent.openclaw', null],
        ['/domains.php', 'domains.index', null],
        ['/domain-search.php', 'domains.index', null],
        ['/domain-transfer.php', 'domains.transfer', null],
        ['/contact.php', 'contact', null],
        ['/login.php', 'login', null],
        ['/signup.php', 'register', null],
        ['/forgot.php', 'password.request', null],
        ['/cart.php', 'cart.index', null],
        ['/account.php', 'dashboard', null],
    ],

    // Final call-to-action band above the footer, per page (default when a page sets none).
    'cta' => [
        'default' => ['title' => 'Get online today. Pay the same next year.', 'label' => 'Start building', 'route' => 'hosting.shared', 'anchor' => 'plans'],
        'legal' => ['title' => 'Questions about a policy? Just ask.', 'label' => 'Contact us', 'route' => 'contact', 'anchor' => null],
    ],

    // Real, permissioned customer reviews only (empty = section hidden). Never invent reviews or ratings.
    'reviews' => [
        'items' => [],
        'rating' => [
            'source' => env('AMBITION_RATING_SOURCE', 'Google'),
            'score' => env('AMBITION_RATING_SCORE'),
            'count' => env('AMBITION_RATING_COUNT'),
            'url' => env('AMBITION_RATING_URL'),
        ],
    ],
];
