<?php
/** Founder-only ticket page from the signed Telegram link. GET shows, POST resolves. */
require __DIR__ . '/includes/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
$id = (string)(int)($_REQUEST['i'] ?? 0); $exp = (int)($_REQUEST['e'] ?? 0); $sig = (string)($_REQUEST['s'] ?? '');
if ($id === '0' || !admin_link_ok('ticket', $id, $exp, $sig)) { http_response_code(403); exit('This link is invalid or has expired.'); }
$q = db()->prepare('SELECT t.*, c.name, c.email, c.phone, o.order_no, o.total, o.status AS order_status, o.gateway_order_id FROM tickets t JOIN customers c ON c.id = t.customer_id LEFT JOIN orders o ON o.id = t.order_id WHERE t.id = ?');
$q->execute([$id]); $t = $q->fetch();
if (!$t) { http_response_code(404); exit('Not found.'); }
$msg = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['act'] ?? '') === 'recheck' && $t['order_no']) { $o = load_order($t['order_no']); $msg = ($o && razorpay_reconcile($o)) ? 'Payment found — order marked paid.' : 'Still no payment on Razorpay for this order.'; }
    if (($_POST['act'] ?? '') === 'resolve') { ticket_resolve((int)$id, trim((string)($_POST['note'] ?? ''))); $msg = 'Ticket resolved. Alerts stop.'; }
    $q->execute([$id]); $t = $q->fetch();
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Ticket #<?= e($id) ?> · EnergyHost</title>
<style>body{font:16px/1.5 system-ui,sans-serif;margin:0;background:#F2F3EF;color:#0F1A16}main{max-width:560px;margin:24px auto;padding:0 16px}.card{background:#fff;border-radius:16px;padding:20px;margin-bottom:14px}dt{color:#5C6662;font-size:13px}dd{margin:0 0 10px;font-weight:600;word-break:break-word}button{font:inherit;font-weight:700;border:0;border-radius:999px;padding:12px 20px;cursor:pointer;background:#D5F26B;margin-top:8px}.alt{background:#E8EAE4}input{font:inherit;width:100%;box-sizing:border-box;padding:10px;border:1px solid #ccc;border-radius:10px;margin:4px 0 8px}.msg{background:#E7F5D9;padding:12px;border-radius:12px;margin-bottom:14px}</style></head><body><main>
<h1 style="font-size:24px">Ticket #<?= e($id) ?> · <?= e($t['status']) ?></h1>
<?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>
<div class="card"><dl>
  <dt>Subject</dt><dd><?= e($t['subject']) ?></dd>
  <dt>Customer</dt><dd><?= e($t['name']) ?> · <?= e($t['phone']) ?> · <?= e($t['email']) ?></dd>
  <?php if ($t['order_no']): ?><dt>Order</dt><dd><?= e($t['order_no']) ?> · Rs <?= number_format((float)$t['total'], 2) ?> · <?= e($t['order_status']) ?><br>Razorpay order: <?= e($t['gateway_order_id'] ?: '—') ?></dd><?php endif; ?>
  <dt>Opened</dt><dd><?= e(date('d M Y H:i', strtotime($t['created_at']))) ?> · alerts sent: <?= (int)$t['alerts_sent'] ?></dd>
</dl></div>
<?php if ($t['status'] === 'open'): ?>
<form method="post" class="card">
  <input type="hidden" name="i" value="<?= e($id) ?>"><input type="hidden" name="e" value="<?= $exp ?>"><input type="hidden" name="s" value="<?= e($sig) ?>">
  <?php if ($t['order_no']): ?><button class="alt" name="act" value="recheck">Check Razorpay again</button><br><?php endif; ?>
  <label>Note (optional)<input name="note" maxlength="200"></label>
  <button name="act" value="resolve">Mark resolved — stop alerts</button>
</form>
<?php endif; ?>
</main></body></html>