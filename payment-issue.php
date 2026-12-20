<?php
/** "Money debited from your account?" — we check Razorpay ourselves first; a ticket opens only if nothing is found. */
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: account.php'); exit; }
csrf_check();
$c = require_login('account.php');
$o = load_order((string)($_POST['o'] ?? ''));
if (!owns_order($o)) { http_response_code(404); exit('Order not found.'); }
if ($o['status'] !== 'pending' || $o['payment_method'] !== 'razorpay') { header('Location: account.php'); exit; }
[$res, $tid] = payment_issue($o, $c);
customer_log((int)$c['id'], 'payment_issue_reported', $o['order_no'] . ($res === 'paid' ? ' · payment found' : ' · ticket #' . $tid));
$_SESSION['acct_flash'] = $res === 'paid'
    ? 'Good news: we found your payment. Order ' . $o['order_no'] . ' is now paid.'
    : 'Thank you. We are checking your payment for order ' . $o['order_no'] . ' (ticket #' . $tid . '). Please wait up to 48 hours and do not pay again. Your money is safe with us. If we cannot deliver your service, we refund you in full, so please do not worry.';
header('Location: account.php');