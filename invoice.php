<?php
/** Generates (first click) or re-downloads the invoice PDF for a paid order. Never automatic. */
require __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/invoice.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: account.php'); exit; }
csrf_check();
$c = require_login('account.php');
$o = load_order((string)($_POST['o'] ?? ''));
if (!owns_order($o)) { http_response_code(404); exit('Order not found.'); }
[$inv, $err] = invoice_for_order($o, $c);
if (!$inv) {
    $_SESSION['acct_flash'] = $err;
    header('Location: ' . (needs_address($c) ? 'billing-address.php?next=account.php' : 'account.php')); exit;
}
customer_log((int)$c['id'], 'invoice_downloaded', $inv['invoice_no']);
$pdf = invoice_pdf($inv);
$fname = str_replace('/', '-', $inv['invoice_no']) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $fname . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;