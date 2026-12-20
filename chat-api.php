<?php
/** JSON endpoint for the live chat widget. Every call is POST + CSRF token. */
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/chat.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
function out(array $a): void { echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(400); out(['error' => 'Please reload the page and try again.']); }
if (!db()) out(['error' => 'Chat is not available right now. Please try again in a minute.']);

// simple rate limit: 40 calls per minute per session
$_SESSION['chat_rl'] = array_values(array_filter($_SESSION['chat_rl'] ?? [], fn($t) => $t > time() - 60));
$_SESSION['chat_rl'][] = time();
if (count($_SESSION['chat_rl']) > 40) out(['error' => 'Too many messages. Please wait a minute.']);

$a = (string)($_POST['a'] ?? '');
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$u = chat_user();

switch ($a) {
case 'state':
    out(['logged' => (bool)$u, 'email' => $u['email'] ?? null, 'prefill' => current_customer()['email'] ?? null]);

case 'email':
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) out(['error' => 'That does not look like an email address. Please check it.']);
    $_SESSION['chat_email'] = $email;
    $cu = chat_user_by_email($email);
    if ($cu && $cu['pin_hash']) {
        if ($cu['locked_until'] && strtotime($cu['locked_until']) > time()) out(['next' => 'locked']);
        out(['next' => 'pin']);
    }
    out(['next' => 'setpin']);

case 'setpin':
    $email = (string)($_SESSION['chat_email'] ?? '');
    if (!$email) out(['error' => 'Please enter your email first.']);
    if ((string)($_POST['pin'] ?? '') !== (string)($_POST['pin2'] ?? '')) out(['error' => 'The two PINs did not match. Please try again.']);
    if ($err = chat_set_pin($email, (string)$_POST['pin'])) out(['error' => $err]);
    out(['ok' => true]);

case 'pin':
    $email = (string)($_SESSION['chat_email'] ?? '');
    [$ok, $msg, $locked] = chat_check_pin($email, (string)($_POST['pin'] ?? ''));
    out($ok ? ['ok' => true] : ['error' => $msg, 'locked' => $locked]);

case 'send_code':      // forgot PIN / unlock / verify account
    $why = (string)($_POST['why'] ?? '');
    $target = $why === 'verify' ? ($u['email'] ?? '') : (string)($_SESSION['chat_email'] ?? '');
    if (!$target) out(['error' => 'Please enter your email first.']);
    if ($why === 'verify' && !chat_customer_for($target)) out(['error' => 'No account found for this email.']);
    $err = otp_send($target, 'chat');
    out($err ? ['error' => $err] : ['ok' => true, 'masked' => preg_replace('/^(.)(.*)(@.*)$/', '$1•••$3', $target)]);

case 'check_code':
    $why = (string)($_POST['why'] ?? '');
    $target = $why === 'verify' ? ($u['email'] ?? '') : (string)($_SESSION['chat_email'] ?? '');
    if (!$target || !otp_check($target, 'chat', (string)($_POST['code'] ?? ''))) out(['error' => 'That code is wrong or has expired. Please try again or send a new code.']);
    if ($why === 'verify') {
        $c = chat_customer_for($target); $_SESSION['chat_verified'] = (int)$c['id'];
        customer_log((int)$c['id'], 'chat_verified', 'email code');
        $q = $_SESSION['chat_pending_question'] ?? null; unset($_SESSION['chat_pending_question']);
        out(['ok' => true, 'resend' => $q]);
    }
    $_SESSION['chat_pin_reset_ok'][$target] = true;      // forgot PIN / unlock → set a new PIN
    db()->prepare('UPDATE chat_users SET fails = 0, locked_until = NULL WHERE email = ?')->execute([$target]);
    out(['ok' => true, 'next' => 'setpin']);

case 'logout':
    unset($_SESSION['chat_uid'], $_SESSION['chat_verified'], $_SESSION['chat_email']); out(['ok' => true]);
}

if (!$u) out(['error' => 'Please enter your email and Chat PIN first.', 'relogin' => true]);
db()->prepare('UPDATE chat_users SET last_seen_at = NOW() WHERE id = ?')->execute([$u['id']]);

switch ($a) {
case 'open':           // open (or continue) a chat thread
    $topic = ($_POST['topic'] ?? '') === 'sales' ? 'sales' : 'support';
    $st = db()->prepare("SELECT * FROM chat_threads WHERE chat_user_id = ? AND kind = 'chat' AND topic = ? AND status = 'open' AND updated_at > NOW() - INTERVAL 24 HOUR ORDER BY id DESC LIMIT 1");
    $st->execute([$u['id'], $topic]); $t = $st->fetch();
    $tid = $t ? (int)$t['id'] : chat_new_thread((int)$u['id'], 'chat', $topic);
    out(['thread' => $tid, 'messages' => chat_messages($tid)]);

case 'send':
    $t = chat_thread((int)($_POST['thread'] ?? 0), (int)$u['id']);
    $text = trim((string)($_POST['text'] ?? ''));
    if (!$t || $text === '') out(['error' => 'Message is empty.']);
    if (mb_strlen($text) > 2000) $text = mb_substr($text, 0, 2000);
    $since = (int)($_POST['since'] ?? 0);
    chat_add((int)$t['id'], 'customer', $text, null);
    if ($t['kind'] === 'ticket' && $t['status'] === 'escalated') {   // senior team is handling it — no AI reply
        out(['messages' => chat_messages((int)$t['id'], $since)]);
    }
    $flags = chat_handle($u, $t, $text);
    out(['messages' => chat_messages((int)$t['id'], $since)] + $flags);

case 'poll':
    $t = chat_thread((int)($_POST['thread'] ?? 0), (int)$u['id']);
    out(['messages' => $t ? chat_messages((int)$t['id'], (int)($_POST['since'] ?? 0)) : []]);

case 'rate':
    $mid = (int)($_POST['mid'] ?? 0); $r = ($_POST['r'] ?? '') === 'up' ? 1 : -1;
    db()->prepare("UPDATE chat_messages m JOIN chat_threads t ON t.id = m.thread_id SET m.rating = ?, m.review_status = IF(? < 0 AND m.review_status IS NULL, 'pending', m.review_status) WHERE m.id = ? AND t.chat_user_id = ? AND m.sender = 'ai'")
        ->execute([$r, $r, $mid, $u['id']]);
    out(['ok' => true]);

case 'tickets':
    $st = db()->prepare("SELECT id, subject, status, topic, created_at, updated_at FROM chat_threads WHERE chat_user_id = ? AND kind = 'ticket' ORDER BY id DESC LIMIT 50");
    $st->execute([$u['id']]);
    out(['tickets' => $st->fetchAll()]);

case 'new_ticket':
    $text = trim((string)($_POST['text'] ?? '')); $cat = mb_substr(trim((string)($_POST['cat'] ?? 'General')), 0, 40);
    if (mb_strlen($text) < 5) out(['error' => 'Please describe the problem in a few words.']);
    $tid = chat_new_thread((int)$u['id'], 'ticket', 'support', $cat . ': ' . mb_substr($text, 0, 100));
    chat_add($tid, 'customer', $text, null);
    if ($c = chat_customer_for($u['email'])) customer_log((int)$c['id'], 'ticket_created', '#' . $tid);
    $flags = chat_handle($u, chat_thread($tid, (int)$u['id']), $text);
    out(['thread' => $tid, 'messages' => chat_messages($tid)] + $flags);
}
out(['error' => 'Unknown action.']);