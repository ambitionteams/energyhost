<?php
/**
 * EnergyHost configuration.
 * Copy this file to ONE level above public_html as `energyhost-config.php`
 * (e.g. /home/USER/energyhost-config.php) so it is never web-accessible.
 * Never commit real secrets.
 */
return [
    'site_name'   => 'EnergyHost',
    'base_url'    => 'https://energyhost.in',
    'env'         => 'production',          // 'production' | 'development'

    'company' => [
        'legal_name' => 'JIXTECH PRIVATE LIMITED',
        'address'    => 'Pahari, Ramkrishna Nagar, Patna, Bihar 800007',
        'gstin'      => '10AAGCJ9699B1ZH',
        'email'      => 'support@energyhost.in',
    ],

    // MySQL (cPanel → MySQL Databases)
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=CPANELUSER_energyhost;charset=utf8mb4',
        'user' => 'CPANELUSER_ehuser',
        'pass' => 'CHANGE_ME',
    ],

    // Razorpay (Dashboard → Settings → API Keys). Use test keys first.
    'razorpay' => [
        'key_id'     => 'rzp_test_XXXXXXXX',
        'key_secret' => 'CHANGE_ME',
    ],

    // Telegram order alerts (BotFather token + your chat id)
    'telegram' => [
        'bot_token' => '',
        'chat_id'   => '',
    ],

    // USDT (international customers) — Bitget Wallet addresses. Verification is manual at launch.
    'usdt' => [
        'trc20_address' => '',
        'bep20_address' => '',
        'inr_rate'      => 88.0,            // ₹ per 1 USDT used to quote amounts
    ],

    // Pricing
    'gst_rate'          => 0.18,
    'tax_label_personal'=> 'Fees',          // founder decision; confirm with CA
    'tax_label_business'=> 'GST (18%)',
    'usd_inr'           => 88.0,            // update regularly; domain costs are in USD
    'spark_lifetime_cap'=> 1000,
];
