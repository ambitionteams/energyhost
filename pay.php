<?php
require __DIR__ . '/includes/bootstrap.php';
$no = (string)($_GET['o'] ?? $_POST['o'] ?? '');
require_login();
$o = load_order($no);
if (!owns_order($o)) { http_response_code(404); exit('Order not found.'); }
if ($o['status'] === 'paid') { header('Location: order-success.php?o=' . urlencode($no)); exit; }

$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $o['payment_method'] === 'usdt') {
    csrf_check();
    $net = $_POST['network'] === 'bep20' ? 'bep20' : 'trc20';
    $tx = trim((string)($_POST['tx'] ?? ''));
    $valid = $net === 'trc20' ? preg_match('/^[0-9a-fA-F]{64}$/', $tx) : preg_match('/^0x[0-9a-fA-F]{64}$/', $tx);
    if (!$valid) { $err = 'That does not look like a valid transaction hash for the selected network.'; }
    else {
        $dup = db()->prepare("SELECT COUNT(*) FROM orders WHERE payment_ref = ? AND id <> ?"); $dup->execute([$net . ':' . strtolower($tx), $o['id']]);
        if ((int)$dup->fetchColumn() > 0) { $err = 'This transaction hash has already been used for another order.'; }
        else {
            [$vs, $vmsg] = usdt_verify($o, $net, $tx);
            if ($vs === 'invalid') { $err = $vmsg . ' If you are sure you paid this order, contact us with this transaction hash. Your money is safe with us.'; }
            else {
                $ref = $net . ':' . strtolower($tx);
                customer_log((int)$o['customer_id'], 'usdt_tx_submitted', $no . ' · ' . strtoupper($net) . ' ' . substr($tx, 0, 18) . '…');
                db()->prepare("UPDATE orders SET status = 'awaiting_verification', payment_ref = ? WHERE id = ? AND status = 'pending'")->execute([$ref, $o['id']]);
                if ($vs === 'ok') mark_paid(load_order($no), $ref);
                else send_mail($o['email'], 'We are checking your USDT payment - order ' . $no, "Hello " . $o['name'] . ",\n\nWe received your transaction hash for order " . $no . " and are checking it on the blockchain. This usually takes up to 15 minutes. We will email you as soon as it is confirmed.\n\nYour money is safe with us. If we cannot deliver your service, we will refund you in full.");
                header('Location: order-success.php?o=' . urlencode($no)); exit;
            }
        }
    }
}

$rzId = null;
if ($o['payment_method'] === 'razorpay') {
    try { $rzId = razorpay_order_for($o); } catch (Throwable $e) { error_log($e->getMessage()); $err = 'Payment gateway is not reachable right now. Please try again shortly.'; }
}
page_head('Pay for order ' . $no . ' | EnergyHost', 'Complete your payment.');
?>
<section class="section-tight"><div class="wrap" style="max-width:760px">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Order <?= e($no) ?></p>
    <?php if ($o['payment_method'] === 'usdt'): ?>
    <h1 style="font-size:clamp(30px,4vw,42px);margin:16px 0 8px">Pay <?= e(usdt_amount($o)) ?> USDT</h1>
    <p class="lead">Order total <?= inr((float)$o['total'], true) ?> · no GST</p>
    <?php else: ?>
    <h1 style="font-size:clamp(30px,4vw,42px);margin:16px 0 8px">Pay <?= inr((float)$o['total'], true) ?></h1>
    <p class="lead">Includes <?= e($o['tax_label']) ?> of <?= inr((float)$o['tax'], true) ?>.</p>
    <?php endif; ?>
    <?php if ($err): ?><div class="alert" style="margin-top:16px"><?= e($err) ?></div><?php endif; ?>

    <?php if ($o['payment_method'] === 'razorpay' && $rzId): ?>
      <button id="rzp-btn" class="btn btn-lime btn-block" style="margin-top:24px" type="button">Pay securely with UPI, card or net banking</button>
      <form method="post" action="payment-issue.php" style="margin-top:12px;text-align:center"><?= csrf_field() ?><input type="hidden" name="o" value="<?= e($no) ?>"><button class="linkbtn" type="submit">Money already debited from your account?</button></form>
      <form id="rzp-form" method="post" action="verify.php" hidden>
        <?= csrf_field() ?><input type="hidden" name="o" value="<?= e($no) ?>">
        <input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_signature">
      </form>
      <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
      <script>
        (function () {
          var opts = {
            key: <?= json_encode((string)cfg('razorpay.key_id')) ?>, order_id: <?= json_encode($rzId) ?>, name: 'EnergyHost',
            description: 'Order <?= e($no) ?>', currency: 'INR',
            prefill: { name: <?= json_encode($o['name']) ?>, email: <?= json_encode($o['email']) ?>, contact: <?= json_encode($o['phone']) ?> },
            theme: { color: '#0F1A16' },
            handler: function (r) {
              var f = document.getElementById('rzp-form');
              f.razorpay_payment_id.value = r.razorpay_payment_id; f.razorpay_order_id.value = r.razorpay_order_id; f.razorpay_signature.value = r.razorpay_signature;
              f.submit();
            }
          };
          document.getElementById('rzp-btn').addEventListener('click', function () { new Razorpay(opts).open(); });
        })();
      </script>
    <?php elseif ($o['payment_method'] === 'usdt'): $amt = usdt_amount($o); ?>
      <div class="notice" style="margin-top:24px">Send <b><?= e($amt) ?> USDT</b> to one of the addresses below, then paste the transaction hash. We check it on the blockchain automatically and start your service as soon as it is confirmed.</div>
      <div class="grid grid-2" style="margin-top:16px">
        <div class="card" style="border:1px solid var(--line)"><b>TRC20 (Tron)</b><p style="word-break:break-all;margin-top:8px;color:var(--ink);font-family:monospace"><?= e(cfg('usdt.trc20_address') ?: '[TRC20 address not set]') ?></p></div>
        <div class="card" style="border:1px solid var(--line)"><b>BEP20 (BNB Chain)</b><p style="word-break:break-all;margin-top:8px;color:var(--ink);font-family:monospace"><?= e(cfg('usdt.bep20_address') ?: '[BEP20 address not set]') ?></p></div>
      </div>
      <form method="post" style="margin-top:20px" class="form-grid">
        <?= csrf_field() ?><input type="hidden" name="o" value="<?= e($no) ?>">
        <div class="field"><label for="network">Network used</label><select id="network" name="network"><option value="trc20">TRC20</option><option value="bep20">BEP20</option></select></div>
        <div class="field" style="grid-column:1/-1"><label for="tx">Transaction hash</label><input id="tx" name="tx" required autocomplete="off"><small>Copy it from your wallet after sending.</small></div>
        <button class="btn btn-lime" type="submit">Verify payment</button>
      </form>
    <?php elseif ($o['payment_method'] === 'manual'): $wa = preg_replace('/\D/', '', (string)cfg('sales_whatsapp', '')); ?>
      <div class="notice" style="margin-top:24px">Message our sales team on WhatsApp with your order number <b><?= e($no) ?></b>. They will send you a UPI QR code for <b><?= inr((float)$o['total'], true) ?></b>. Your service starts as soon as the payment is confirmed.</div>
      <?php if ($wa): ?>
        <a class="btn btn-lime btn-block" style="margin-top:20px" href="https://wa.me/<?= e($wa) ?>?text=<?= e(rawurlencode('Hi EnergyHost, I want to pay for order ' . $no . ' (' . inr((float)$o['total'], true) . ') by UPI QR.')) ?>" target="_blank" rel="noopener">Open WhatsApp</a>
        <p class="muted" style="margin-top:10px;text-align:center;font-size:14px">WhatsApp: +<?= e($wa) ?></p>
      <?php else: ?>
        <p class="muted" style="margin-top:14px">Our team will contact you on <?= e($o['phone']) ?> shortly.</p>
      <?php endif; ?>
      <a class="btn btn-ghost btn-block" style="margin-top:12px" href="account.php">Go to my account</a>
    <?php endif; ?>
  </div>
</div></section>
<?php page_foot(); ?>