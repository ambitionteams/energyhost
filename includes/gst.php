<?php
/**
 * GSTIN verification workflow.
 *  1. Signup: offline check (format + state code + check digit) in gstin_validate().
 *  2. Customer saved with gst_status = 'pending'; a row is queued in gst_checks; founder gets an info-only Telegram message.
 *  3. Later (n8n): n8n PULLS queued checks from api/gst-pending.php, looks the GSTIN up, and POSTS the result to
 *     api/gst-result.php. Both calls are HMAC-signed with cfg('n8n.secret'). Only the GSTIN leaves our server.
 *  Rule: Active + business name matches → verified, otherwise rejected (customer can correct it). Fully automatic; Telegram is info only.
 */
require_once __DIR__ . '/gstin.php';

function admin_secret(): string {
    $s = (string)cfg('admin_secret', '');
    if ($s !== '') return $s;
    // Fallback: derived from the private key file outside the web root (stable even when API keys change).
    return hash('sha256', 'eh-admin|' . bin2hex(eh_secret_key()));
}

function gst_admin_link(int $cid): string {
    $exp = time() + 7 * 86400;
    $sig = hash_hmac('sha256', 'gst|' . $cid . '|' . $exp, admin_secret());
    return rtrim((string)cfg('base_url'), '/') . '/admin-gst.php?c=' . $cid . '&e=' . $exp . '&s=' . $sig;
}
function gst_admin_sig_ok(int $cid, int $exp, string $sig): bool {
    return $exp > time() && hash_equals(hash_hmac('sha256', 'gst|' . $cid . '|' . $exp, admin_secret()), $sig);
}

function order_admin_link(string $orderNo): string {
    $exp = time() + 14 * 86400;
    $sig = hash_hmac('sha256', 'order|' . $orderNo . '|' . $exp, admin_secret());
    return rtrim((string)cfg('base_url'), '/') . '/admin-order.php?o=' . urlencode($orderNo) . '&e=' . $exp . '&s=' . $sig;
}
function order_admin_sig_ok(string $orderNo, int $exp, string $sig): bool {
    return $exp > time() && hash_equals(hash_hmac('sha256', 'order|' . $orderNo . '|' . $exp, admin_secret()), $sig);
}

function gst_queue_check(int $cid): void {
    $pdo = db();
    $st = $pdo->prepare('SELECT * FROM customers WHERE id = ?'); $st->execute([$cid]); $c = $st->fetch();
    if (!$c || !$c['gstin']) return;
    $pdo->prepare("UPDATE gst_checks SET status = 'cancelled', updated_at = NOW() WHERE customer_id = ? AND status = 'queued'")->execute([$cid]);
    $pdo->prepare("INSERT INTO gst_checks (customer_id, gstin, status, created_at, updated_at) VALUES (?,?, 'queued', NOW(), NOW())")->execute([$cid, $c['gstin']]);
    $d = gstin_decode($c['gstin']);
    telegram_alert("ℹ️ New business account (info only)\n" . $c['company'] . " · " . $c['gstin']
        . "\n" . ($d['state'] ?? '?') . " · " . ($d['entity_type'] ?? '?') . "\nGST check queued — n8n verifies it automatically.");
}

/** Normalised name for loose matching ("M/s ABC Pvt. Ltd." ≈ "ABC PRIVATE LIMITED"). */
function gst_norm_name(string $s): string {
    $s = strtoupper($s);
    $s = str_replace(['PRIVATE', 'LIMITED', 'PVT', 'LTD', 'M/S', 'M/S.', 'LLP', 'THE ', '&', ' AND '], ' ', $s);
    return preg_replace('/[^A-Z0-9]/', '', $s);
}
function gst_names_match(string $given, array $official): bool {
    $g = gst_norm_name($given); if ($g === '') return false;
    foreach ($official as $o) {
        $n = gst_norm_name((string)$o); if ($n === '') continue;
        if ($g === $n || str_contains($n, $g) || str_contains($g, $n)) return true;
        similar_text($g, $n, $pct); if ($pct >= 85) return true;
    }
    return false;
}

/** Founder decision (manual) or automatic result. $status: verified | rejected */
function gst_set_status(int $cid, string $status, string $note, ?string $legalName = null): void {
    db()->prepare('UPDATE customers SET gst_status = ?, gst_note = ?, gst_legal_name = COALESCE(?, gst_legal_name), gst_checked_at = NOW() WHERE id = ?')
        ->execute([$status, mb_substr($note, 0, 255), $legalName, $cid]);
}

/** Applies an n8n lookup result. Returns what happened. */
function gst_apply_result(int $checkId, array $r): string {
    $pdo = db();
    $st = $pdo->prepare('SELECT g.*, c.company, c.name, c.gst_status FROM gst_checks g JOIN customers c ON c.id = g.customer_id WHERE g.id = ?');
    $st->execute([$checkId]); $g = $st->fetch();
    if (!$g) return 'not_found';
    if ($g['status'] !== 'queued') return 'already_done';
    if (strtoupper((string)($r['gstin'] ?? '')) !== $g['gstin']) return 'gstin_mismatch';
    $pdo->prepare("UPDATE gst_checks SET status = 'done', result = ?, updated_at = NOW() WHERE id = ?")->execute([json_encode($r, JSON_UNESCAPED_UNICODE), $checkId]);

    $found  = !empty($r['found']);
    $active = $found && preg_match('/\bactive\b/i', (string)($r['status'] ?? '')) && !preg_match('/cancel|suspend|inactive/i', (string)($r['status'] ?? ''));
    $names  = array_filter([(string)($r['legal_name'] ?? ''), (string)($r['trade_name'] ?? '')]);
    $legal  = (string)($r['legal_name'] ?? '') ?: null;

    if ($active && gst_names_match((string)$g['company'], $names)) {
        gst_set_status((int)$g['customer_id'], 'verified', 'Auto: active, name matched', $legal);
        telegram_alert("✅ GST auto-verified\n" . $g['company'] . " · " . $g['gstin'] . "\nOfficial: " . implode(' / ', $names));
        return 'verified';
    }
    $why = !$found ? 'GSTIN not found' : (!$active ? 'Status: ' . ($r['status'] ?? 'unknown') : 'Business name does not match GST records');
    gst_set_status((int)$g['customer_id'], 'rejected', 'Auto: ' . $why, $legal);   // customer sees a message and can correct it
    telegram_alert("ℹ️ GST auto-rejected (info only) — " . $why . "\n" . $g['company'] . " · " . $g['gstin']);
    return 'rejected';
}

/** HMAC check for n8n calls. Headers: X-EH-Time (unix), X-EH-Sign = hex HMAC-SHA256(secret, time . "\n" . raw body). */
function n8n_request_ok(string $body): bool {
    $secret = (string)cfg('n8n.secret', '');
    if (strlen($secret) < 32) return false;
    $t = (int)($_SERVER['HTTP_X_EH_TIME'] ?? 0);
    $s = (string)($_SERVER['HTTP_X_EH_SIGN'] ?? '');
    if (abs(time() - $t) > 300) return false;
    return hash_equals(hash_hmac('sha256', $t . "\n" . $body, $secret), $s);
}

function gst_status_label(string $s): string {
    return ['pending' => 'GST verification pending', 'verified' => 'GST verified', 'rejected' => 'GSTIN not verified', 'none' => ''][$s] ?? '';
}