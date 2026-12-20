<?php
/** Founder-only "mark as paid" page for USDT and UPI QR (WhatsApp) orders, opened from the signed Telegram link. GET shows, POST acts. */
require __DIR__ . '/includes/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
$no = (string)($_REQUEST['o'] ?? ''); $exp = (int)($_REQUEST['e'] ?? 0); $sig = (string)($_REQUEST['s'] ?? '');
if ($no === '' || !order_admin_sig_ok($no, $exp, $sig)) { http_response_code(403); exit('This link is invalid or has expired.'); }
$o = load_order($no);
if (!$o) { http_response_code(404); exit('Order not found.'); }
$msg = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'paid') {
    if (!in_array($o['payment_method'], ['usdt', 'manual'], true)) $msg = 'Only USDT and UPI QR orders can be marked paid here.';
    else {
        $ref = $o['payment_ref'] ?: ('manual:' . $o['order_no'] . ($_POST['ref'] ?? '' ? ':' . preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$_POST['ref']) : ''));
        $msg = mark_paid($o, mb_substr($ref, 0, 120)) ? 'Marked as paid. The customer has been emailed.' : 'This order was already paid.';
        $o = load_order($no);
    }
}
$method = ['usdt' => 'USDT', 'manual' => 'UPI QR (WhatsApp)', 'razorpay' => 'Razorpay'][$o['payment_method']] ?? $o['payment_method'];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Order <?= e($no) ?> · EnergyHost</title>
<style>body{font:16px/1.5 system-ui,sans-serif;margin:0;background:#F2F3EF;color:#0F1A16}main{max-width:560px;margin:24px auto;padding:0 16px}.card{background:#fff;border-radius:16px;padding:20px;margin-bottom:14px}dt{color:#5C6662;font-size:13px}dd{margin:0 0 10px;font-weight:600;word-break:break-word}button{font:inherit;font-weight:700;border:0;border-radius:999px;padding:12px 20px;cursor:pointer;background:#D5F26B}input{font:inherit;width:100%;box-sizing:border-box;padding:10px;border:1px solid #ccc;border-radius:10px;margin:4px 0 12px}.msg{background:#E7F5D9;padding:12px;border-radius:12px;margin-bottom:14px}</style></head><body><main>
<h1 style="font-size:24px">Order <?= e($no) ?></h1>
<?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>
<div class="card"><dl>
  <dt>Customer</dt><dd><?= e($o['name']) ?> · <?= e($o['phone']) ?> · <?= e($o['email']) ?></dd>
  <dt>Items</dt><dd><?php foreach ($o['items'] as $i): ?><?= e($i['description']) ?><?= $i['domain'] ? ' (' . e($i['domain']) . ')' : '' ?><br><?php endforeach; ?></dd>
  <dt>Total</dt><dd>Rs <?= number_format((float)$o['total'], 2) ?> · <?= e($method) ?><?= (float)$o['tax'] > 0 ? '' : ' · no GST' ?></dd>
  <?php if ($o['payment_method'] === 'usdt'): ?><dt>USDT amount / transaction</dt><dd><?= e(usdt_amount($o)) ?> USDT<br><?= e((string)$o['payment_ref']) ?></dd><?php endif; ?>
  <dt>Status</dt><dd><?= e($o['status']) ?></dd>
</dl></div>
<?php if (in_array($o['status'], ['pending', 'awaiting_verification'], true) && in_array($o['payment_method'], ['usdt', 'manual'], true)): ?>
<form method="post" class="card">
  <input type="hidden" name="o" value="<?= e($no) ?>"><input type="hidden" name="e" value="<?= $exp ?>"><input type="hidden" name="s" value="<?= e($sig) ?>">
  <?php if ($o['payment_method'] === 'manual'): ?><label>UPI reference / UTR (optional)<input name="ref" maxlength="40"></label><?php endif; ?>
  <button name="act" value="paid">Money received — mark as paid</button>
</form>
<?php endif; ?>
</main></body></html>