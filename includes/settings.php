<?php
/**
 * Owner-panel settings: API keys and integration values stored ENCRYPTED in the database (AES-256-GCM).
 * The encryption key lives in a file outside the web root (/home/<user>/.eh-secret.key), created on first use.
 * At startup, saved settings override the matching values from the config file, so the whole site uses them.
 */

function eh_secret_key(): string {
    static $k = null;
    if ($k !== null) return $k;
    $f = dirname(__DIR__, 2) . '/.eh-secret.key';
    if (!is_file($f)) { $old = umask(077); @file_put_contents($f, bin2hex(random_bytes(32)), LOCK_EX); umask($old); @chmod($f, 0600); }
    $h = trim((string)@file_get_contents($f));
    $k = (strlen($h) === 64 && ctype_xdigit($h)) ? hex2bin($h) : hash('sha256', 'eh-fallback|' . cfg('db.pass') . '|' . __DIR__, true);
    return $k;
}
function enc_secret(string $plain): string {
    $iv = random_bytes(12); $tag = '';
    $c = openssl_encrypt($plain, 'aes-256-gcm', eh_secret_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $c);
}
function dec_secret(string $b64): ?string {
    $raw = base64_decode($b64, true);
    if ($raw === false || strlen($raw) < 29) return null;
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', eh_secret_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? null : $p;
}

/** Editable settings: group => [config.path => [label, isSecret, help]] */
const EH_SETTINGS = [
    'Razorpay' => [
        'razorpay.key_id'     => ['Key ID', false, 'rzp_test_… for testing, rzp_live_… for real payments'],
        'razorpay.key_secret' => ['Key secret', true, 'Dashboard → Settings → API Keys'],
    ],
    'Telegram alerts' => [
        'telegram.bot_token' => ['Bot token', true, 'From @BotFather'],
        'telegram.chat_id'   => ['Chat ID', false, 'Your ID or a group ID'],
    ],
    'USDT wallets' => [
        'usdt.trc20_address' => ['TRC20 address (Tron)', false, 'Starts with T'],
        'usdt.bep20_address' => ['BEP20 address (BNB Chain)', false, 'Starts with 0x'],
        'usdt.inr_rate'      => ['Fallback ₹ per USDT', false, 'Used only if the live rate cannot be fetched'],
    ],
    'Namecheap (domain check, .in / .co.in)' => [
        'namecheap.api_user'  => ['API user', false, 'Your Namecheap username'],
        'namecheap.username'  => ['Username', false, 'Usually same as API user'],
        'namecheap.api_key'   => ['API key', true, 'Profile → Tools → API Access'],
        'namecheap.client_ip' => ['Whitelisted server IP', false, 'This server: 15.235.141.47'],
    ],
    'Cosmotown (domain registration)' => [
        'cosmotown.api_user' => ['Reseller ID / user', false, ''],
        'cosmotown.api_key'  => ['API key', true, ''],
    ],
    'WHM (automatic hosting setup)' => [
        'whm.host'      => ['WHM host', false, 'e.g. vps.centreserver.com'],
        'whm.username'  => ['WHM / reseller username', false, ''],
        'whm.api_token' => ['API token', true, 'WHM → Manage API Tokens'],
    ],
    'VPS provider' => [
        'vps.provider' => ['Provider name', false, ''],
        'vps.api_url'  => ['API URL', false, ''],
        'vps.api_key'  => ['API key', true, ''],
    ],
    'DeepSeek (live chat AI)' => [
        'deepseek.api_key' => ['API key', true, 'platform.deepseek.com → API keys'],
        'deepseek.model'   => ['Model', false, 'Leave empty for deepseek-chat'],
    ],
    'n8n automation' => [
        'n8n.secret' => ['Shared secret', true, 'Same value goes into n8n. Use "Generate" to create one.'],
    ],
    'Pricing' => [
        'usd_inr' => ['₹ per US$ (domain costs)', false, 'Update when the rate moves'],
    ],
];

function settings_keys(): array { $k = []; foreach (EH_SETTINGS as $g) $k = array_merge($k, array_keys($g)); return $k; }

/** Overrides $CONFIG with saved settings. Silent if the table does not exist yet. */
function settings_load_into_config(): void {
    global $CONFIG;
    $pdo = db(); if (!$pdo) return;
    try { $rows = $pdo->query('SELECT k, v FROM settings')->fetchAll(); } catch (Throwable $e) { return; }
    $allowed = array_flip(settings_keys());
    foreach ($rows as $r) {
        if (!isset($allowed[$r['k']])) continue;
        $val = dec_secret($r['v']); if ($val === null) continue;
        $ref = &$CONFIG;
        foreach (explode('.', $r['k']) as $part) { if (!is_array($ref)) $ref = []; if (!array_key_exists($part, $ref)) $ref[$part] = null; $ref = &$ref[$part]; }
        $ref = is_numeric($val) && in_array($r['k'], ['usdt.inr_rate', 'usd_inr'], true) ? (float)$val : $val;
        unset($ref);
    }
}

function setting_save(string $key, string $value, ?int $staffId): void {
    if (!in_array($key, settings_keys(), true)) return;
    db()->prepare('INSERT INTO settings (k, v, updated_by, updated_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE v = VALUES(v), updated_by = VALUES(updated_by), updated_at = NOW()')
        ->execute([$key, enc_secret($value), $staffId]);
}

/** Shows only the last 4 characters of a secret. */
function mask_secret(?string $v): string {
    $v = (string)$v; if ($v === '') return '';
    return strlen($v) <= 4 ? '••••' : str_repeat('•', 8) . substr($v, -4);
}