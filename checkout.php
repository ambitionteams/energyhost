<?php
require __DIR__ . '/includes/bootstrap.php';
if (!cart()) { header('Location: cart.php'); exit; }
$c = current_customer();
if (!$c) { header('Location: signup.php?next=checkout.php'); exit; }

$hasVps = (bool)array_filter(cart(), fn($i) => $i['type'] === 'hosting' && plan($i['key'])['group'] === 'vps');
$business = $c['account_type'] === 'business';
$errors = []; $method = 'razorpay';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $method = (string)($_POST['method'] ?? '');
    if (!in_array($method, ['razorpay', 'usdt'], true)) $errors[] = 'Please choose a payment method.';
    if (empty($_POST['agree'])) $errors[] = 'Please accept the Terms and Refund Policy.';
    if (!$errors) {
        try {
            $no = create_order_from_cart($c, $method);
            cart_save([]);
            customer_log((int)$c['id'], 'order_created', $no . ' · ' . $method);
            header('Location: pay.php?o=' . urlencode($no)); exit;
        } catch (Throwable $e) {
            error_log('Order create failed: ' . $e->getMessage());
            $errors[] = 'We could not create your order right now. Please try again in a minute or contact us.';
        }
    }
}

$t = cart_totals($business);
$t0 = cart_totals($business, 'usdt');   // USDT: no GST
page_head('Checkout | EnergyHost', 'Complete your EnergyHost order.');
?>
<section class="section-tight"><div class="wrap">
  <h1 style="font-size:clamp(32px,4vw,46px);margin:24px 0 20px">Checkout</h1>
  <?php if ($errors): ?><div class="alert" role="alert" style="margin-bottom:16px"><b>Please fix the following:</b><ul style="margin:8px 0 0 18px"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post" class="cart-layout" novalidate>
    <?= csrf_field() ?>
    <div class="cart-items">
      <div class="panel" style="padding:32px">
        <h2 style="font-size:24px;margin-bottom:16px">1. Your account</h2>
        <div class="dlist" style="border:1px solid var(--line)">
          <div class="drow"><span class="dn">Account</span><b><?= $business ? 'Business' : 'Individual' ?></b></div>
          <div class="drow"><span class="dn">Name</span><b><?= e($c['name']) ?></b></div>
          <div class="drow"><span class="dn">Email</span><b><?= e($c['email']) ?></b></div>
          <div class="drow"><span class="dn">Mobile</span><b><?= e($c['phone']) ?></b></div>
          <?php if ($business): ?>
          <div class="drow"><span class="dn">Business</span><b><?= e($c['company']) ?></b></div>
          <div class="drow"><span class="dn">GSTIN</span><b><?= e($c['gstin']) ?> <span class="status <?= $c['gst_status'] === 'verified' ? 'ok' : 'unk' ?>"><?= e(gst_status_label($c['gst_status'])) ?></span></b></div>
          <?php endif; ?>
        </div>
        <p class="muted" style="margin-top:12px;font-size:14px">Not you? <a href="logout.php?t=<?= e(csrf_token()) ?>">Log out</a></p>
        <p class="notice" style="margin-top:12px">We ask for your billing address right after payment<?= $hasVps ? '. VPS orders also need your verified name, address and phone number, as required for VPS providers in India' : '' ?>.</p>
      </div>

      <div class="panel" style="padding:32px">
        <h2 style="font-size:24px;margin-bottom:16px">2. Payment method</h2>
        <div class="radio-cards pay-methods">
          <label><input type="radio" name="method" value="razorpay"<?= $method === 'razorpay' ? ' checked' : '' ?>><span><b>JixPay</b> <small class="muted">(Powered by Razorpay)</small><br><small class="muted">Card, UPI &amp; Netbanking</small></span></label>
          <label><input type="radio" name="method" value="usdt"<?= $method === 'usdt' ? ' checked' : '' ?>><span><b>USDT (TRC20 / BEP20)</b><br><small class="muted">Crypto · No GST</small></span></label>
        </div>
        <p class="pay-note">USDT payments are checked on the blockchain automatically. Your service starts as soon as the transaction is confirmed, usually within a few minutes.</p>
      </div>
    </div>

    <aside class="cart-summary">
      <h2 style="font-size:24px;margin-bottom:14px">Order summary</h2>
      <?php foreach (cart() as $it): $l = cart_line($it); ?>
        <div class="sum-row"><span><?= e($l['title']) ?><br><small class="muted"><?= e($l['note']) ?></small></span><b><?= inr($l['amount']) ?></b></div>
      <?php endforeach; ?>
      <?php if ($t['discount'] > 0): ?><div class="sum-row"><span>Free domain (Turbo yearly)</span><b>−<?= inr($t['discount']) ?></b></div><?php endif; ?>
      <div class="sum-row" data-tax="on"><span><?= e($t['tax_label']) ?></span><b><?= inr($t['tax'], true) ?></b></div>
      <div class="sum-row" data-tax="off" hidden><span>GST</span><b>Not charged</b></div>
      <div class="sum-row total" data-tax="on"><span>Total</span><span><?= inr($t['total'], true) ?></span></div>
      <div class="sum-row total" data-tax="off" hidden><span>Total</span><span><?= inr($t0['total'], true) ?></span></div>
      <label style="display:flex;gap:10px;align-items:flex-start;margin-top:16px;font-size:14px"><input type="checkbox" name="agree" value="1" required style="margin-top:3px"> <span>I agree to the <a href="legal.php?p=terms" target="_blank">Terms</a> and <a href="legal.php?p=refund" target="_blank">Refund Policy</a>.</span></label>
      <button class="btn btn-lime btn-block" style="margin-top:16px" type="submit">Continue to payment</button>
      <p class="fineprint">Nothing is set up until your payment is verified on our server.</p>
    </aside>
  </form>
</div></section>
<?php page_foot(['title' => 'Questions before you pay? Ask us in live chat.', 'href' => 'contact.php', 'label' => 'Contact us']); ?>