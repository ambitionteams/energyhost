<?php
declare(strict_types=1);

// ---- Config -------------------------------------------------------------
$__cfgPaths = [
    dirname(__DIR__, 2) . '/energyhost-config.php',   // one level above web root (recommended)
    __DIR__ . '/config.php',                           // fallback (protected by .htaccess)
    __DIR__ . '/config.sample.php',                    // demo only
];
$CONFIG = null;
foreach ($__cfgPaths as $__p) { if (is_file($__p)) { $CONFIG = require $__p; break; } }

function cfg(string $key, $default = null) {
    global $CONFIG;
    $v = $CONFIG;
    foreach (explode('.', $key) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

if (cfg('env') !== 'development') { ini_set('display_errors', '0'); }

// ---- Session (secure cookie) ---------------------------------------------
if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_name('ehsid');
    session_start();
}

// ---- Security headers ----------------------------------------------------
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

require_once __DIR__ . '/domain_markup.php';
require_once __DIR__ . '/plans.php';
require_once __DIR__ . '/domains.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/partials.php';
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/gst.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/usdt.php';
require_once __DIR__ . '/tickets.php';
require_once __DIR__ . '/settings.php';

// ---- Helpers -------------------------------------------------------------
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function inr(float $amount, bool $decimals = false): string {
    $d = $decimals ? 2 : 0;
    $n = number_format($amount, $d, '.', '');
    [$int, $frac] = array_pad(explode('.', $n), 2, null);
    $last3 = substr($int, -3); $rest = substr($int, 0, -3);
    if ($rest !== '' && $rest !== false) { $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest); $int = $rest . ',' . $last3; }
    return '₹' . $int . ($frac !== null ? '.' . $frac : '');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) { http_response_code(400); exit('Invalid request. Please go back and try again.'); }
}

function db(): ?PDO {
    static $pdo = false;
    if (isset($GLOBALS['__EH_TEST_PDO'])) return $GLOBALS['__EH_TEST_PDO'];   // test harness only
    if ($pdo !== false) return $pdo;
    try {
        $pdo = new PDO(cfg('db.dsn'), cfg('db.user'), cfg('db.pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (Throwable $t) { error_log('DB connect failed: ' . $t->getMessage()); $pdo = null; }
    return $pdo;
}

/** Spark lifetime places left (real count from paid orders). Null if DB unavailable. */
function spark_places_left(): ?int {
    $pdo = db(); if (!$pdo) return null;
    try {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_key = 'spark' AND o.status = 'paid'")->fetchColumn();
        return max(0, (int)cfg('spark_lifetime_cap', 1000) - $n);
    } catch (Throwable $t) { return null; }
}

function telegram_alert(string $text): void {
    $token = cfg('telegram.bot_token'); $chat = cfg('telegram.chat_id');
    if (!$token || !$chat) return;
    $ch = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8,
        CURLOPT_POSTFIELDS => http_build_query(['chat_id' => $chat, 'text' => $text])]);
    curl_exec($ch); curl_close($ch);
}

function icon(string $name, string $stroke = '#0F1A16', int $size = 20): string {
    $p = [
        'check'  => '<path d="M5 12l5 5 9-10"/>',
        'arrow'  => '<path d="M7 17 17 7M9 7h8v8"/>',
        'lock'   => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'bolt'   => '<path d="M13 3 5 14h6l-1 7 8-11h-6z"/>',
        'panel'  => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M8 14h3"/>',
        'wp'     => '<circle cx="12" cy="12" r="9"/><path d="M8 9l2 7 2-5 2 5 2-7"/>',
        'shield' => '<path d="M12 3 5 6v6c0 4 3 7 7 9 4-2 7-5 7-9V6z"/>',
        'chat'   => '<path d="M4 6h16v10H8l-4 4z"/>',
        'cal'    => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'right'  => '<path d="M4 12h16M14 6l6 6-6 6"/>',
        'grid'   => '<rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="8" rx="1"/><rect x="3" y="13" width="8" height="8" rx="1"/><rect x="13" y="13" width="8" height="8" rx="1"/>',
        'code'   => '<path d="M8 7 3 12l5 5M16 7l5 5-5 5"/>',
        'backup' => '<path d="M4 12a8 8 0 1 0 3-6.2"/><path d="M4 4v4h4"/>',
        'pulse'  => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'server' => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 8h.01M7 17h.01"/>',
        'terminal'=> '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m7 9 3 3-3 3M13 15h4"/>',
        'robot'  => '<rect x="5" y="8" width="14" height="11" rx="3"/><path d="M12 4v4M9 13h.01M15 13h.01M9 16h6"/>',
        'flow'   => '<circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="12" cy="18" r="2.5"/><path d="M8 7.5 11 16M16 7.5 13 16M8.5 6h7"/>',
        'key'    => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3"/>',
        'cart'   => '<path d="M3 4h2l2.4 11h11l2-8H6.2"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
        'globe'  => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
        'transfer'=> '<path d="M4 8h14l-3-3M20 16H6l3 3"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'dns'    => '<path d="M4 6h16M4 12h16M4 18h10"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ][$name] ?? '';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="' . $stroke . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function page_head(string $title, string $description, string $active = ''): void {
    $GLOBALS['__active'] = $active;
    require __DIR__ . '/header.php';
}
function page_foot(array $cta = []): void {
    $GLOBALS['__cta'] = $cta;
    require __DIR__ . '/footer.php';
}

// Saved owner-panel settings override config values (API keys etc.).
settings_load_into_config();