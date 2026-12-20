<?php

/*
|--------------------------------------------------------------------------
| EnergyHost — Pricing SEED + FALLBACK catalogue
|--------------------------------------------------------------------------
|
| The LIVE source of truth for prices is the database:
|   currencies, hosting_plans, hosting_plan_prices, domain_tlds, domain_tld_prices
| which the Admin Pricing Manager (/admin/pricing) edits.
|
| This file is used for two things only:
|   1. `php artisan db:seed --class=PricingSeeder` seeds the DB from it.
|   2. App\Services\Pricing\PricingService falls back to it when the DB is
|      empty or unreachable, so the public site never renders without prices.
|
| NEVER hardcode a price in a Blade file. Use <x-price>, <x-tld-price> or
| PricingService. See CLAUDE.md.
|
| RATE FORMAT: 'rates' => [cycle => [CURRENCY => [intro, renewal]]], per month.
| The DB stores the TOTAL charged for the whole cycle.
| A currency missing from a plan's rates is auto-converted from INR using currencies.exchange_rate.
|
| Founder-approved EnergyHost prices (INR per month, excl. GST). Every plan renews at the price it was bought at,
| monthly or yearly: yearly bills 12 x the monthly rate, there is no multi-year prepayment.
*/

$same = fn (float $monthly): array => [
    'monthly' => ['INR' => [$monthly, $monthly]],
    'annually' => ['INR' => [$monthly, $monthly]],
];

// VPS sizes shared by plain VPS and every AI agent: [key, name, vCore, RAM GB, NVMe GB, INR/month, featured, tagline]
$vpsSizes = [
    ['volt', 'Volt', 2, 4, 80, 899, false, 'Enough for one agent or a small app.'],
    ['thunder', 'Thunder', 3, 5, 100, 1099, true, 'Room for heavier workflows and browser automation.'],
    ['titan', 'Titan', 3, 6, 120, 1399, false, 'For agencies running several stacks.'],
];
$vps = function (string $prefix, ?string $agent) use ($vpsSizes, $same): array {
    $plans = [];
    foreach ($vpsSizes as [$key, $name, $cpu, $ram, $disk, $price, $featured, $tagline]) {
        $plans[] = [
            'slug' => $prefix.$key,
            'name' => $agent ? "{$agent} {$name}" : $name,
            'featured' => $featured,
            'tagline' => $tagline,
            'specs' => ['cpu' => "{$cpu} vCore", 'ram' => "{$ram} GB", 'storage' => "{$disk} GB NVMe", 'os' => 'Ubuntu'],
            'features' => array_values(array_filter([
                "**{$cpu}** vCore", "**{$ram} GB** RAM", "**{$disk} GB** NVMe", 'Full root access', 'Ubuntu',
                $agent ? "{$agent} installed for you, with HTTPS" : null,
            ])),
            'resources' => ['cpu' => "{$cpu} vCPU", 'ram' => "{$ram} GB RAM", 'storage' => "{$disk} GB NVMe", 'virt' => 'Unmanaged, full root', 'location' => 'India'],
            'rates' => $same($price),
        ];
    }

    return $plans;
};

return [

    'default_currency' => env('AMBITION_DEFAULT_CURRENCY', 'INR'),

    // Cookie that persists the visitor's choice (left unencrypted so JS can write it).
    'currency_cookie' => 'eh_currency',

    // First-visit default currency from the visitor's country (App\Services\Geo\CountryResolver), mapped through
    // billing.currency_by_country (IN -> INR, everywhere else -> USD). The switcher always overrides it.
    'geo' => [
        'headers' => ['CF-IPCountry', 'CloudFront-Viewer-Country', 'X-AppEngine-Country', 'Fastly-Client-Country', 'X-Country-Code'],
        'lookup_url' => env('GEOIP_LOOKUP_URL'),
    ],

    // Seconds the compiled catalogue is cached. Model saves flush it automatically.
    'cache_ttl' => 3600,

    'currencies' => [
        'INR' => ['name' => 'Indian Rupee', 'symbol' => '₹', 'locale' => 'en_IN', 'decimals' => 0, 'exchange_rate' => 1, 'is_default' => true, 'tax_label' => '+ GST', 'sort_order' => 1],
        'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'locale' => 'en_US', 'decimals' => 2, 'exchange_rate' => 0.0114, 'is_default' => false, 'tax_label' => null, 'sort_order' => 2],
        'EUR' => ['name' => 'Euro', 'symbol' => '€', 'locale' => 'en_IE', 'decimals' => 2, 'exchange_rate' => 0.0098, 'is_default' => false, 'tax_label' => null, 'sort_order' => 3],
    ],

    /*
    | Product groups.
    |   route   named route of the group's public page (PricingService::groupUrl())
    |   anchor  #fragment of the plan list on that page
    */
    'groups' => [
        'shared' => ['name' => 'Shared Hosting', 'per' => 'month', 'default_cycle' => 'monthly', 'route' => 'hosting.shared', 'anchor' => 'plans'],
        'cloud' => ['name' => 'Cloud Hosting', 'per' => 'month', 'default_cycle' => 'monthly', 'route' => 'hosting.cloud', 'anchor' => 'plans'],
        'vps' => ['name' => 'VPS Hosting', 'per' => 'month', 'default_cycle' => 'monthly', 'route' => 'hosting.vps', 'anchor' => 'plans'],
        'agent' => ['name' => 'AI Agent VPS', 'per' => 'month', 'default_cycle' => 'monthly', 'route' => 'hosting.agent', 'anchor' => 'agents'],
    ],

    'plans' => [

        'shared' => [
            [
                'slug' => 'shared-spark', 'name' => 'Spark', 'featured' => false,
                'tagline' => 'For one personal site, portfolio or blog.',
                'specs' => ['websites' => '1', 'storage' => '10 GB NVMe', 'email' => '5', 'databases' => '5', 'subdomains' => '5', 'bandwidth' => 'Unmetered', 'backups' => 'Weekly'],
                'features' => ['**1** website', '**10 GB** NVMe storage', '**5** email accounts', '**5** MySQL databases', 'Unmetered bandwidth', 'Free SSL · Weekly backups'],
                'resources' => ['storage' => '10 GB NVMe SSD', 'security' => 'Imunify360', 'backups' => 'Weekly'],
                'rates' => $same(39),
            ],
            [
                'slug' => 'shared-boost', 'name' => 'Boost', 'featured' => true,
                'tagline' => 'For small businesses and freelancers with a few sites.',
                'specs' => ['websites' => '5', 'storage' => '30 GB NVMe', 'email' => '25', 'databases' => '25', 'subdomains' => 'Unlimited', 'bandwidth' => 'Unmetered', 'backups' => 'Weekly'],
                'features' => ['**5** websites', '**30 GB** NVMe storage', '**25** email accounts', '**25** MySQL databases', 'Unmetered bandwidth', 'Free SSL · Weekly backups'],
                'resources' => ['storage' => '30 GB NVMe SSD', 'security' => 'Imunify360', 'backups' => 'Weekly'],
                'rates' => $same(99),
            ],
            [
                'slug' => 'shared-power', 'name' => 'Power', 'featured' => false,
                'tagline' => 'For agencies and anyone running many sites.',
                'specs' => ['websites' => '25', 'storage' => '60 GB NVMe', 'email' => 'Unlimited', 'databases' => 'Unlimited', 'subdomains' => 'Unlimited', 'bandwidth' => 'Unmetered', 'backups' => 'Weekly'],
                'features' => ['**25** websites', '**60 GB** NVMe storage', '**Unlimited** email accounts', '**Unlimited** MySQL databases', 'Unmetered bandwidth', 'Free SSL · Weekly backups'],
                'resources' => ['storage' => '60 GB NVMe SSD', 'security' => 'Imunify360', 'backups' => 'Weekly'],
                'rates' => $same(199),
            ],
        ],

        'cloud' => [
            [
                'slug' => 'cloud-charge', 'name' => 'Charge', 'featured' => false,
                'tagline' => 'For a growing business site or a small store.',
                'specs' => ['ram' => '2 GB', 'websites' => 'Unlimited', 'storage' => 'Unlimited NVMe*', 'email' => 'Unlimited', 'backups' => 'Daily'],
                'features' => ['**2 GB** RAM', '**Unlimited** websites', '**Unlimited** NVMe storage*', '**Unlimited** email accounts', 'Daily backups', 'Free SSL'],
                'resources' => ['ram' => '2 GB', 'storage' => 'Unlimited NVMe (fair use)', 'backups' => 'Daily'],
                'rates' => $same(149),
            ],
            [
                'slug' => 'cloud-surge', 'name' => 'Surge', 'featured' => true,
                'tagline' => 'For busy WordPress sites and online stores.',
                'specs' => ['ram' => '3 GB', 'websites' => 'Unlimited', 'storage' => 'Unlimited NVMe*', 'email' => 'Unlimited', 'backups' => 'Daily'],
                'features' => ['**3 GB** RAM', '**Unlimited** websites', '**Unlimited** NVMe storage*', '**Unlimited** email accounts', 'Daily backups', 'Free SSL'],
                'resources' => ['ram' => '3 GB', 'storage' => 'Unlimited NVMe (fair use)', 'backups' => 'Daily'],
                'rates' => $same(249),
            ],
            [
                'slug' => 'cloud-turbo', 'name' => 'Turbo', 'featured' => false,
                'tagline' => 'For high-traffic sites and agencies.',
                'specs' => ['ram' => '4 GB', 'websites' => 'Unlimited', 'storage' => 'Unlimited NVMe*', 'email' => 'Unlimited', 'backups' => 'Daily'],
                'features' => ['**4 GB** RAM', '**Unlimited** websites', '**Unlimited** NVMe storage*', '**Unlimited** email accounts', 'Daily backups', 'Free .com or .in for 1 year on yearly billing'],
                'resources' => ['ram' => '4 GB', 'storage' => 'Unlimited NVMe (fair use)', 'backups' => 'Daily'],
                'free_domain' => '.com,.in',
                'rates' => $same(349),
            ],
        ],

        // Unmanaged Ubuntu VPS. Ready in 4 to 24 hours. Not refundable.
        'vps' => $vps('vps-', null),

        // The same VPS sizes with an AI agent installed for the client (n8n, Hermes Agent or OpenClaw).
        'agent' => array_merge($vps('agent-n8n-', 'n8n'), $vps('agent-hermes-', 'Hermes Agent'), $vps('agent-openclaw-', 'OpenClaw')),
    ],

    // Sold through the team, not the cart.
    'managed_addons' => [],

    // Domain deals for the announcement bar (none at launch).
    'domain_offers' => [],

    /*
    | Domain TLDs, INR per YEAR: [register, renew, transfer] = registrar cost + founder commission
    | (EnergyHost commission rules, 1 Nov 2026) at USD 1 = INR 88. .in / .co.in from Namecheap, the rest from Cosmotown.
    | .ai is not sold online (registered on request). Edit live prices at /admin/pricing.
    */
    'tlds' => [
        'com' => ['category' => 'popular', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [871, 1197, 1197]]],
        'in' => ['category' => 'india', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [967, 1187, 967]]],
        'co.in' => ['category' => 'india', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [791, 923, 923]]],
        'net' => ['category' => 'popular', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [1246, 1251, 1251]]],
        'org' => ['category' => 'popular', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [889, 1232, 1232]]],
        'online' => ['category' => 'new', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [352, 2918, 2918]]],
        'store' => ['category' => 'new', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [352, 4370, 4370]]],
        'xyz' => ['category' => 'new', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [272, 1416, 1416]]],
        'tech' => ['category' => 'tech', 'featured' => true, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [5117, 5117, 5117]]],
        'site' => ['category' => 'new', 'featured' => true, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [2918, 2918, 2918]]],
        'co' => ['category' => 'popular', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [1663, 3168, 3168]]],
        'io' => ['category' => 'tech', 'featured' => true, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [3336, 4652, 4652]]],
        'academy' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [1361, 3681, 3681]]],
        'agency' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [809, 2544, 2544]]],
        'art' => ['category' => 'new', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [2168, 2168, 2168]]],
        'bar' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [5189, 5287, 5287]]],
        'best' => ['category' => 'new', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [1926, 1926, 1926]]],
        'biz' => ['category' => 'popular', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [1747, 1747, 1747]]],
        'blog' => ['category' => 'new', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [2168, 2168, 2168]]],
        'cam' => ['category' => 'tech', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [812, 1559, 1559]]],
        'cc' => ['category' => 'popular', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [869, 869, 869]]],
        'center' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [525, 2612, 2612]]],
        'club' => ['category' => 'new', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [1408, 1408, 1408]]],
        'cyou' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [271, 1650, 1650]]],
        'digital' => ['category' => 'tech', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [340, 3341, 3341]]],
        'email' => ['category' => 'tech', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [624, 2544, 2544]]],
        'fun' => ['category' => 'new', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [3153, 3153, 3153]]],
        'global' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [3524, 7827, 7827]]],
        'guru' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [436, 3435, 3435]]],
        'host' => ['category' => 'tech', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [8204, 8204, 8204]]],
        'icu' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [413, 1650, 1650]]],
        'info' => ['category' => 'popular', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [482, 2074, 2074]]],
        'life' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [340, 2964, 2964]]],
        'live' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [342, 2638, 2638]]],
        'ltd' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [715, 2544, 2544]]],
        'me' => ['category' => 'popular', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [1781, 1781, 1781]]],
        'media' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [906, 3623, 3623]]],
        'mobi' => ['category' => 'popular', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [624, 3153, 3153]]],
        'monster' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [248, 1443, 1443]]],
        'network' => ['category' => 'tech', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [671, 2826, 2826]]],
        'news' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [1137, 2638, 2638]]],
        'photography' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [1138, 2964, 2964]]],
        'pro' => ['category' => 'popular', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [389, 2074, 2074]]],
        'rocks' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [906, 1841, 1841]]],
        'services' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [1133, 3153, 3153]]],
        'shop' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [166, 3168, 3168]]],
        'solutions' => ['category' => 'tech', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [859, 2544, 2544]]],
        'space' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [264, 2638, 2638]]],
        'studio' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [1370, 3247, 3247]]],
        'team' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [622, 2964, 2964]]],
        'technology' => ['category' => 'tech', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [1044, 2355, 2355]]],
        'tel' => ['category' => 'tech', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [1065, 1065, 1065]]],
        'today' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [528, 2379, 2379]]],
        'top' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [228, 499, 499]]],
        'tv' => ['category' => 'popular', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [2582, 2582, 2582]]],
        'us' => ['category' => 'popular', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [697, 716, 716]]],
        'vip' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [450, 1309, 1309]]],
        'website' => ['category' => 'new', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [2168, 2168, 2168]]],
        'win' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [482, 587, 491]]],
        'work' => ['category' => 'new', 'featured' => false, 'promo' => false, 'min_years' => 1, 'prices' => ['INR' => [863, 863, 863]]],
        'world' => ['category' => 'new', 'featured' => false, 'promo' => true, 'min_years' => 1, 'prices' => ['INR' => [528, 3341, 3341]]],
    ],
];
