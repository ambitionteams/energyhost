<?php
require __DIR__ . '/includes/bootstrap.php';
$c = require_login();
$paid = customer_has_paid_order((int)$c['id']);
if ($paid && needs_address($c)) { header('Location: billing-address.php?next=account.php'); exit; }

$st = db()->prepare('SELECT o.*, i.invoice_no, (SELECT id FROM tickets WHERE order_id = o.id AND status = \'open\' LIMIT 1) AS open_ticket, (SELECT GROUP_CONCAT(description SEPARATOR ", ") FROM order_items WHERE order_id = o.id) AS items_text
                     FROM orders o LEFT JOIN invoices i ON i.order_id = o.id WHERE o.customer_id = ? ORDER BY o.id DESC');
$st->execute([$c['id']]); $orders = $st->fetchAll();
$changed = false;
foreach ($orders as $o) if ($o['status'] === 'awaiting_verification' && $o['payment_method'] === 'usdt') { $full = load_order($o['order_no']); if ($full && usdt_recheck($full)) $changed = true; }
if ($changed) { $st->execute([$c['id']]); $orders = $st->fetchAll(); }
$flash = $_SESSION['acct_flash'] ?? null; unset($_SESSION['acct_flash']);
$statusMap = ['pending' => ['unk', 'Payment pending'], 'awaiting_verification' => ['unk', 'Verifying payment'], 'paid' => ['ok', 'Paid'],
              'failed' => ['no', 'Failed'], 'refunded' => ['unk', 'Refunded'], 'cancelled' => ['no', 'Cancelled']];
page_head('My account | EnergyHost', 'Your EnergyHost orders and invoices.');
?>
<section class="section-tight"><div class="wrap">
  <div class="acct-head">
    <div><p class="eyebrow">My account</p><h1 class="auth-h" style="margin-bottom:4px">Hello, <?= e(strtok($c['name'], ' ')) ?></h1>
      <p class="muted"><?= $c['account_type'] === 'business' ? e($c['company']) . ' · Business account' : 'Individual account' ?></p></div>
    <?= account_nav('account.php') ?>
  </div>

  <?php if ($flash): ?><div class="alert" role="status"><?= e($flash) ?></div><?php endif; ?>
  <?php foreach ($orders as $ot) if ($ot['open_ticket'] && $ot['status'] === 'pending'): ?>
    <div class="banner"><div><b>We are checking your payment for order <?= e($ot['order_no']) ?> (ticket #<?= (int)$ot['open_ticket'] ?>).</b><br><span class="muted">Please wait up to 48 hours and do not pay again. Your money is safe with us. If we cannot deliver your service, we refund you in full, so please do not worry.</span></div></div>
  <?php endif; ?>
  <?php if ($paid && !$c['email_verified_at']): ?>
    <div class="banner"><div><b>Please verify your email address.</b><br><span class="muted">We send service and renewal notices to <?= e($c['email']) ?>. It takes 30 seconds.</span></div><a class="btn btn-dark" href="verify-email.php">Verify email</a></div>
  <?php endif; ?>
  <?php if ($c['account_type'] === 'business' && $c['gst_status'] === 'pending'): ?>
    <div class="banner"><div><b>We are verifying your GSTIN <?= e($c['gstin']) ?>.</b><br><span class="muted">You can order now. Your GST invoice becomes available as soon as the check is done, usually within one business day.</span></div></div>
  <?php elseif ($c['account_type'] === 'business' && $c['gst_status'] === 'rejected'): ?>
    <div class="banner warn"><div><b>We could not verify GSTIN <?= e($c['gstin']) ?>.</b><br><span class="muted">Please check the number and business name in your profile, or contact us.</span></div><a class="btn btn-dark" href="account-profile.php">Update GSTIN</a></div>
  <?php endif; ?>

  <div class="panel" style="padding:28px;margin-top:18px">
    <h2 style="font-size:22px;margin-bottom:14px">Orders</h2>
    <?php if (!$orders): ?>
      <p class="muted">No orders yet. <a href="shared-hosting.php#plans">See hosting plans</a> or <a href="domains.php">find a domain</a>.</p>
    <?php else: ?>
    <div class="table-wrap"><table class="otable">
      <thead><tr><th>Order</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): [$cls, $lbl] = $statusMap[$o['status']] ?? ['unk', $o['status']]; ?>
        <tr>
          <td><b><?= e($o['order_no']) ?></b><br><small class="muted"><?= e(date('d M Y', strtotime($o['created_at']))) ?></small></td>
          <td><?= e($o['items_text']) ?></td>
          <td><?= inr((float)$o['total'], true) ?></td>
          <td><span class="status <?= $cls ?>"><?= e($lbl) ?></span></td>
          <td class="act">
            <?php if ($o['status'] === 'pending' && $o['open_ticket']): ?><small class="muted">Checking your payment · ticket #<?= (int)$o['open_ticket'] ?></small>
            <?php elseif ($o['status'] === 'pending'): ?><a class="btn btn-lime btn-sm" href="pay.php?o=<?= e(urlencode($o['order_no'])) ?>">Pay now</a>
              <?php if ($o['payment_method'] === 'razorpay' && $o['gateway_order_id']): ?>
              <form method="post" action="payment-issue.php" style="margin:6px 0 0"><?= csrf_field() ?><input type="hidden" name="o" value="<?= e($o['order_no']) ?>"><button class="linkbtn" type="submit">Money debited from your account?</button></form>
              <?php endif; ?>
            <?php elseif ($o['status'] === 'paid'): ?>
              <form method="post" action="invoice.php" style="margin:0"><?= csrf_field() ?><input type="hidden" name="o" value="<?= e($o['order_no']) ?>">
                <button class="btn btn-dark btn-sm" type="submit"><?= $o['invoice_no'] ? 'Download invoice' : 'Generate Invoice' ?></button></form>
              <?php if ($o['invoice_no']): ?><small class="muted"><?= e($o['invoice_no']) ?></small><?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
</div></section>
<?php page_foot(); ?>