<?php
/** Razorpay checkout callback. The browser's word is never trusted: signature + order id + amount are checked on the server. */
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
csrf_check();
$no = (string)($_POST['o'] ?? '');
$o = load_order($no);
if (!owns_order($o)) { http_response_code(404); exit('Order not found.'); }

$pid = (string)($_POST['razorpay_payment_id'] ?? '');
$rid = (string)($_POST['razorpay_order_id'] ?? '');
$sig = (string)($_POST['razorpay_signature'] ?? '');

$ok = $rid !== '' && hash_equals((string)$o['gateway_order_id'], $rid) && razorpay_signature_ok($rid, $pid, $sig);
if ($ok) {
    // Double-check amount and status with Razorpay itself.
    try {
        $p = razorpay_request('GET', '/payments/' . rawurlencode($pid));
        $ok = ($p['order_id'] ?? '') === $rid && (int)($p['amount'] ?? 0) === (int)round($o['total'] * 100) && in_array($p['status'] ?? '', ['captured', 'authorized'], true);
    } catch (Throwable $e) { error_log($e->getMessage()); $ok = false; }
}
if (!$ok) {
    error_log('Payment verification failed for ' . $no);
    telegram_alert('⚠️ Payment verification FAILED for ' . $no . ' (payment ' . $pid . '). Check Razorpay dashboard.');
    page_head('Payment not confirmed | EnergyHost', '');
    echo '<section class="section-tight"><div class="wrap" style="max-width:760px"><div class="panel" style="margin-top:24px"><h1 style="font-size:36px">We could not confirm your payment</h1><p class="lead" style="margin-top:10px">If money left your account, do not pay again. Contact us with order ' . e($no) . ' and we will check it within one business day.</p><a class="btn btn-dark" style="margin-top:20px" href="contact.php">Contact us</a></div></div></section>';
    page_foot(); exit;
}
mark_paid($o, 'razorpay:' . $pid);
header('Location: order-success.php?o=' . urlencode($no));