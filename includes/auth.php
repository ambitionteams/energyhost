<?php
/**
 * Customer accounts: signup, login, logout, email OTP (verify + password reset).
 * Founder rules: emails never contain links — OTP codes only. Address is collected AFTER payment.
 */

function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45); }

/** Customer activity log (shown in the owner panel). Never stores passwords or codes. */
function customer_log(int $cid, string $action, string $detail = ''): void {
    $pdo = db(); if (!$pdo || !$cid) return;
    try {
        $pdo->prepare('INSERT INTO customer_log (customer_id, action, detail, ip, user_agent, created_at) VALUES (?,?,?,?,?,NOW())')
            ->execute([$cid, $action, mb_substr($detail, 0, 255), PHP_SAPI === 'cli' ? 'system' : client_ip(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]);
    } catch (Throwable $e) { error_log('customer_log: ' . $e->getMessage()); }
}

function current_customer(bool $fresh = false): ?array {
    static $c = false;
    if ($fresh) $c = false;
    if ($c !== false) return $c;
    $c = null;
    $id = (int)($_SESSION['cid'] ?? 0);
    if ($id && ($pdo = db())) {
        $st = $pdo->prepare('SELECT * FROM customers WHERE id = ?'); $st->execute([$id]);
        $c = $st->fetch() ?: null;
        if (!$c) unset($_SESSION['cid']);
    }
    return $c;
}

/** Only allow same-site relative redirects. */
function safe_next(?string $n, string $default = 'account.php'): string {
    $n = (string)$n;
    if ($n === '' || !preg_match('#^[a-z0-9\-]+\.php(\?[A-Za-z0-9_\-=&%.]*)?$#', $n)) return $default;
    return $n;
}

function require_login(?string $next = null): array {
    $c = current_customer();
    if (!$c) {
        $next = $next ?? basename($_SERVER['SCRIPT_NAME'] ?? 'account.php') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
        header('Location: login.php?next=' . urlencode(safe_next($next))); exit;
    }
    return $c;
}

function needs_address(array $c): bool {
    return trim((string)$c['address']) === '' || trim((string)$c['city']) === '' || trim((string)$c['state']) === '' || trim((string)$c['pincode']) === '';
}

function customer_has_paid_order(int $cid): bool {
    $st = db()->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND status IN ('paid','awaiting_verification')");
    $st->execute([$cid]); return (int)$st->fetchColumn() > 0;
}

function clean_phone(string $p): string { return preg_replace('/[\s\-()]/', '', $p); }

/** Returns [customer_id|null, errors[]]. */
function auth_register(array $in): array {
    $err = [];
    $type  = ($in['account_type'] ?? '') === 'business' ? 'business' : 'personal';
    $name  = trim((string)($in['name'] ?? ''));
    $email = strtolower(trim((string)($in['email'] ?? '')));
    $phone = clean_phone((string)($in['phone'] ?? ''));
    $pass  = (string)($in['password'] ?? '');
    $pass2 = (string)($in['password2'] ?? '');
    $company = trim((string)($in['company'] ?? ''));
    $gstin = strtoupper(preg_replace('/\s+/', '', (string)($in['gstin'] ?? '')));

    if (mb_strlen($name) < 2) $err[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Please enter a valid email address.';
    if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) $err[] = 'Please enter a valid mobile number.';
    if (strlen($pass) < 8) $err[] = 'Password must be at least 8 characters.';
    elseif ($pass !== $pass2) $err[] = 'Passwords do not match.';
    if ($type === 'business') {
        if ($company === '') $err[] = 'Please enter your business name.';
        [$ok, $why] = gstin_validate($gstin);
        if (!$ok) $err[] = 'GSTIN: ' . $why;
    }
    $pdo = db();
    if (!$pdo) $err[] = 'Signup is not available right now. Please try again in a minute.';
    if ($err) return [null, $err];

    $st = $pdo->prepare('SELECT id FROM customers WHERE email = ?'); $st->execute([$email]);
    if ($st->fetch()) return [null, ['An account with this email already exists. Please log in.']];

    $state = $type === 'business' ? (gstin_decode($gstin)['state'] ?? null) : null;
    $st = $pdo->prepare('INSERT INTO customers (account_type, name, email, password_hash, phone, company, gstin, gst_status, state, country, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())');
    $st->execute([$type, $name, $email, password_hash($pass, PASSWORD_DEFAULT), $phone,
        $type === 'business' ? $company : null, $type === 'business' ? $gstin : null,
        $type === 'business' ? 'pending' : 'none', $state, 'India']);
    $id = (int)$pdo->lastInsertId();
    customer_log($id, 'signup', $type . ($type === 'business' ? ' · GSTIN ' . $gstin : ''));
    if ($type === 'business') gst_queue_check($id);
    auth_set_session($id);
    return [$id, []];
}

function auth_set_session(int $id): void {
    session_regenerate_id(true);
    $_SESSION['cid'] = $id;
    current_customer(true);
}

/** Too many failures? 5 per email or 20 per IP in 15 minutes. */
function login_blocked(string $email): bool {
    $pdo = db(); if (!$pdo) return false;
    $st = $pdo->prepare('SELECT SUM(email = ?) AS e, COUNT(*) AS i FROM login_attempts WHERE created_at > (NOW() - INTERVAL 15 MINUTE) AND (email = ? OR ip = ?)');
    $st->execute([$email, $email, client_ip()]); $r = $st->fetch();
    return (int)$r['e'] >= 5 || (int)$r['i'] >= 20;
}

/** Returns error string or null on success. */
function auth_login(string $email, string $pass): ?string {
    $email = strtolower(trim($email));
    $pdo = db(); if (!$pdo) return 'Login is not available right now. Please try again in a minute.';
    if (login_blocked($email)) return 'Too many attempts. Please wait 15 minutes and try again.';
    $st = $pdo->prepare('SELECT id, password_hash FROM customers WHERE email = ?'); $st->execute([$email]); $c = $st->fetch();
    if (!$c || !$c['password_hash'] || !password_verify($pass, $c['password_hash'])) {
        $pdo->prepare('INSERT INTO login_attempts (email, ip, created_at) VALUES (?,?,NOW())')->execute([$email, client_ip()]);
        if ($c) customer_log((int)$c['id'], 'login_failed', 'wrong password');
        return 'Email or password is incorrect.';
    }
    if (password_needs_rehash($c['password_hash'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE customers SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $c['id']]);
    }
    $pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
    $pdo->prepare('UPDATE customers SET last_login_at = NOW() WHERE id = ?')->execute([$c['id']]);
    auth_set_session((int)$c['id']);
    customer_log((int)$c['id'], 'login');
    return null;
}

function auth_logout(): void {
    if (!empty($_SESSION['cid'])) customer_log((int)$_SESSION['cid'], 'logout');
    $cart = $_SESSION['cart'] ?? null;
    $_SESSION = [];
    session_regenerate_id(true);
    if ($cart) $_SESSION['cart'] = $cart;
}

// ---- Email (plain text, never any link) ---------------------------------------
function send_mail(string $to, string $subject, string $body): bool {
    $from = (string)cfg('company.email', 'support@energyhost.in');
    $body .= "\n\nEnergyHost\nOur emails never contain links. If an email asks you to click a link, it is not from us.\n";
    return @mail($to, $subject, $body, 'From: EnergyHost <' . $from . ">\r\nContent-Type: text/plain; charset=UTF-8");
}

// ---- OTP ------------------------------------------------------------------------
/** Sends a 6-digit code. Returns error string or null. Limits: 1 per 60 s, 5 per hour per email+purpose. */
function otp_send(string $email, string $purpose, ?int $cid = null): ?string {
    $pdo = db(); if (!$pdo) return 'Please try again in a minute.';
    $email = strtolower(trim($email));
    $st = $pdo->prepare('SELECT MAX(created_at) > (NOW() - INTERVAL 60 SECOND) AS recent, COUNT(*) AS n FROM email_otps WHERE email = ? AND purpose = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([$email, $purpose]); $r = $st->fetch();
    if ((int)$r['recent'] === 1) return 'A code was just sent. Please wait one minute before asking again.';
    if ((int)$r['n'] >= 5) return 'Too many codes requested. Please try again in an hour.';
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $pdo->prepare('UPDATE email_otps SET used_at = NOW() WHERE email = ? AND purpose = ? AND used_at IS NULL')->execute([$email, $purpose]);
    $pdo->prepare('INSERT INTO email_otps (customer_id, email, purpose, code_hash, expires_at, created_at) VALUES (?,?,?,?, NOW() + INTERVAL 10 MINUTE, NOW())')
        ->execute([$cid, $email, $purpose, password_hash($code, PASSWORD_DEFAULT)]);
    $what = ['reset' => 'reset your password', 'chat' => 'confirm it is you in EnergyHost live chat'][$purpose] ?? 'verify your email address';
    send_mail($email, 'Your EnergyHost code: ' . $code,
        "Hello,\n\nUse this code to " . $what . ":\n\n    " . $code . "\n\nThe code expires in 10 minutes. Do not share it with anyone, including anyone who says they are from EnergyHost.\n\nIf you did not ask for this code, you can ignore this email.");
    return null;
}

/** True if the code matches the latest unused, unexpired code. Max 5 tries per code. */
function otp_check(string $email, string $purpose, string $code): bool {
    $pdo = db(); if (!$pdo) return false;
    $email = strtolower(trim($email)); $code = preg_replace('/\D/', '', $code);
    $st = $pdo->prepare('SELECT * FROM email_otps WHERE email = ? AND purpose = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
    $st->execute([$email, $purpose]); $o = $st->fetch();
    if (!$o || (int)$o['attempts'] >= 5) return false;
    if (strlen($code) !== 6 || !password_verify($code, $o['code_hash'])) {
        $pdo->prepare('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?')->execute([$o['id']]);
        return false;
    }
    $pdo->prepare('UPDATE email_otps SET used_at = NOW() WHERE id = ?')->execute([$o['id']]);
    return true;
}

// ---- Account page chrome ------------------------------------------------------
function account_nav(string $active): string {
    $l = ['account.php' => 'Dashboard', 'account-profile.php' => 'Profile & password'];
    $h = '<nav class="acct-nav" aria-label="Account">';
    foreach ($l as $href => $label) $h .= '<a href="' . $href . '"' . ($active === $href ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    return $h . '<a href="logout.php?t=' . e(csrf_token()) . '">Log out</a></nav>';
}