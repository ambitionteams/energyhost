<?php

return [
    // URL path of the admin area and its staff login (/{path}/login). Change it in /{path}/settings (saved in site_settings),
    // like a renamed WHMCS admin folder; the old path then returns 404. ADMIN_PATH sets the default.
    'path' => env('ADMIN_PATH', 'admin'),

    // Staff must have two-factor sign-in on to open /admin. Keep this on in production.
    // On by default in production; off on a laptop (APP_ENV=local) unless ADMIN_REQUIRE_2FA=true.
    // Staff must turn on two-factor sign-in before the admin area opens. Off by default; an Administrator turns it on
    // at /{admin}/settings > Security (site_settings.admin_require_2fa). The old ADMIN_REQUIRE_2FA env line is ignored.
    'require_two_factor' => false,

    // A scheduled command is shown as unhealthy on /admin when its last good run is older than this.
    'cron_stale_hours' => 26,

    // Commands whose heartbeat the dashboard shows.
    'monitored_commands' => ['billing:generate-renewals', 'billing:send-reminders', 'billing:process-overdue', 'domains:sync', 'orders:remind-pending'],

    // Where /admin/themes installs uploaded ZIP themes (keep it on persistent storage that deploys do not replace).
    'themes_path' => env('ADMIN_THEMES_PATH') ?: storage_path('app/themes'),
];
