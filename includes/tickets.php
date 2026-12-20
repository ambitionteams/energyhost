<?php
/**
 * Tickets + founder alerts. No human in the normal flow:
 *  - "Money debited?" → we first re-check Razorpay ourselves; only if nothing is found a ticket opens.
 *  - Open tickets are announced on Telegram every 15 minutes until resolved (auto-resolved if the order gets paid).
 */

function admin_sign(string $scope, string $id, int $exp): string { return hash_hmac('sha256', $scope . '|' . $id . '|' . $exp, admin_secret()); }
function admin_link(string $page, string $scope, string $id, int $days = 14): string {
    $exp = time() + $days * 86400;
    return rtrim((string)cfg('base_url'), '/') . '/' . $page . '?i=' . urlencode($id) . '&e=' . $exp . '&s=' . admin_sign($scope, $id, $exp);
}
function admin_link_ok(string $scope, string $id, int $exp, string $sig): bool {
    return $exp > time() && hash_equals(admin_sign($scope, $id, $exp), $sig);
}

/** Razorpay: looks for a captured/authorized payment of the exact amount on this order. Marks paid if found. */
function razorpay_reconcile(array $o): bool {
    if ($o['payment_method'] !== 'razorpay' || $o['status'] !== 'pending' || empty($o['gateway_order_id'])) return false;
    try { $res = razorpay_request('GET', '/orders/' . rawurlencode($o['gateway_order_id']) . '/payments'); }
    catch (Throwable $e) { error_log('Reconcile ' . $o['order_no'] . ': ' . $e->getMessage()); return false; }
    foreach ($res['items'] ?? [] as $p) {
        if (in_array($p['status'] ?? '', ['captured', 'authorized'], true)
            && ($p['order_id'] ?? '') === $o['gateway_order_id']
            && (int)($p['amount'] ?? 0) === (int)round((float)$o['total'] * 100)) {
            return mark_paid($o, 'razorpay:' . $p['id']);
        }
    }
    return false;
}

function open_ticket_for_order(int $orderId): ?array {
    $st = db()->prepare("SELECT * FROM tickets WHERE order_id = ? AND status = 'open' ORDER BY id DESC LIMIT 1");
    $st->execute([$orderId]); return $st->fetch() ?: null;
}

/** Customer says money was debited but the order is unpaid. Returns ['paid'] or ['ticket', id]. */
function payment_issue(array $o, array $c): array {
    if (razorpay_reconcile($o)) return ['paid', null];
    if ($t = open_ticket_for_order((int)$o['id'])) return ['ticket', (int)$t['id']];
    db()->prepare("INSERT INTO tickets (customer_id, order_id, type, subject, status, created_at, last_alert_at, alerts_sent) VALUES (?,?, 'payment_debited', ?, 'open', NOW(), NOW(), 1)")
        ->execute([$c['id'], $o['id'], 'Money debited but order ' . $o['order_no'] . ' unpaid']);
    $id = (int)db()->lastInsertId();
    send_mail($c['email'], 'We are checking your payment - ticket #' . $id,
        "Hello " . $c['name'] . ",\n\nThank you for telling us. We are checking the payment for order " . $o['order_no'] . " (Rs " . number_format((float)$o['total'], 2) . ").\n\n"
        . "Please wait up to 48 hours and do not pay again. Most cases are cleared much sooner, and we will email you as soon as it is done.\n\n"
        . "Your money is safe with us. If we cannot deliver your service, we will refund you in full. If the payment did not reach us, your bank returns the money to your account automatically.\n\nTicket: #" . $id);
    telegram_alert("🆘 Ticket #" . $id . " — money debited, order unpaid\nOrder " . $o['order_no'] . " · Rs " . number_format((float)$o['total'], 2)
        . "\n" . $c['name'] . " · " . $c['phone'] . " · " . $c['email'] . "\nRazorpay order: " . ($o['gateway_order_id'] ?: '—')
        . "\nOur automatic check found no payment yet.\nResolve: " . admin_link('admin-ticket.php', 'ticket', (string)$id));
    return ['ticket', $id];
}

function ticket_resolve(int $id, string $note = ''): void {
    db()->prepare("UPDATE tickets SET status = 'resolved', resolved_at = NOW(), message = CONCAT(COALESCE(message,''), ?) WHERE id = ? AND status = 'open'")
        ->execute([$note !== '' ? "\n[resolved] " . $note : '', $id]);
}

/** Runs every few minutes from cron. Returns a short log. */
function run_automations(): array {
    $pdo = db(); $log = [];
    if (!$pdo) return ['db unavailable'];

    // 1) Razorpay: pending orders from the last 48 h that already have a Razorpay order
    $rows = $pdo->query("SELECT order_no FROM orders WHERE payment_method = 'razorpay' AND status = 'pending' AND gateway_order_id IS NOT NULL AND created_at > NOW() - INTERVAL 48 HOUR")->fetchAll();
    foreach ($rows as $r) { $o = load_order($r['order_no']); if ($o && razorpay_reconcile($o)) $log[] = 'razorpay paid ' . $r['order_no']; }

    // 2) USDT: transactions waiting for confirmation
    $rows = $pdo->query("SELECT order_no FROM orders WHERE payment_method = 'usdt' AND status = 'awaiting_verification'")->fetchAll();
    foreach ($rows as $r) { $o = load_order($r['order_no']); if ($o && usdt_recheck($o)) $log[] = 'usdt paid ' . $r['order_no']; }

    // 3) Tickets whose order is now paid → resolve automatically
    $n = $pdo->exec("UPDATE tickets t JOIN orders o ON o.id = t.order_id SET t.status = 'resolved', t.resolved_at = NOW() WHERE t.status = 'open' AND t.type = 'payment_debited' AND o.status = 'paid'");
    if ($n) $log[] = 'auto-resolved ' . $n;

    // 4) Every 15 minutes: open tickets + pending order summary on Telegram
    $open = $pdo->query("SELECT t.*, o.order_no, o.total FROM tickets t LEFT JOIN orders o ON o.id = t.order_id WHERE t.status = 'open' AND (t.last_alert_at IS NULL OR t.last_alert_at <= NOW() - INTERVAL 14 MINUTE) ORDER BY t.id")->fetchAll();
    if ($open) {
        $lines = array_map(fn($t) => '• #' . $t['id'] . ' ' . $t['subject'] . ($t['order_no'] ? ' (Rs ' . number_format((float)$t['total'], 2) . ')' : '') . ' — open since ' . date('d M H:i', strtotime($t['created_at'])) . "\n  " . admin_link('admin-ticket.php', 'ticket', (string)$t['id']), $open);
        telegram_alert("⏰ Open tickets: " . count($open) . "\n" . implode("\n", $lines));
        $pdo->exec("UPDATE tickets SET last_alert_at = NOW(), alerts_sent = alerts_sent + 1 WHERE status = 'open' AND (last_alert_at IS NULL OR last_alert_at <= NOW() - INTERVAL 14 MINUTE)");
        $log[] = 'ticket alert ' . count($open);
    }
    try {
        $esc = $pdo->query("SELECT t.id, t.topic, t.subject, t.escalate_reason, t.created_at, u.email FROM chat_threads t JOIN chat_users u ON u.id = t.chat_user_id WHERE t.status = 'escalated' AND (t.last_alert_at IS NULL OR t.last_alert_at <= NOW() - INTERVAL 14 MINUTE) ORDER BY t.id")->fetchAll();
        if ($esc) {
            telegram_alert("⏰ Live chat tickets waiting for the senior team: " . count($esc) . "\n" . implode("\n", array_map(fn($t) => '• #' . $t['id'] . ' (' . $t['topic'] . ') ' . mb_substr((string)$t['subject'], 0, 80) . ' — ' . ($t['escalate_reason'] ?: 'needs reply') . ' — since ' . date('d M H:i', strtotime($t['created_at'])), $esc)) . "\nReply in panel → Live chat & tickets.");
            $pdo->exec("UPDATE chat_threads SET last_alert_at = NOW() WHERE status = 'escalated' AND (last_alert_at IS NULL OR last_alert_at <= NOW() - INTERVAL 14 MINUTE)");
            $log[] = 'chat ticket alert ' . count($esc);
        }
    } catch (Throwable $e) { error_log('chat alerts: ' . $e->getMessage()); }
    $flag = (function_exists('domain_cache_dir') ? domain_cache_dir() : sys_get_temp_dir()) . '/last_pending_summary';
    if (!is_file($flag) || filemtime($flag) <= time() - 14 * 60) {
        $q = $pdo->query("SELECT
            SUM(status IN ('pending','awaiting_verification') AND created_at > NOW() - INTERVAL 48 HOUR) AS unpaid,
            SUM(status = 'paid' AND provisioned_at IS NULL) AS paid_waiting FROM orders")->fetch();
        $unpaid = (int)$q['unpaid']; $paidWaiting = (int)$q['paid_waiting'];
        if ($unpaid || $paidWaiting) {
            telegram_alert("📋 Pending orders\nStatus UNPAID: " . $unpaid . " (last 48 h)\nStatus PAID, setup pending: " . $paidWaiting);
            $log[] = 'summary sent';
        }
        @touch($flag);
    }
    return $log;
}