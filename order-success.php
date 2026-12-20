<?php
require __DIR__ . '/includes/bootstrap.php';
$no = (string)($_GET['o'] ?? '');
require_login();
$o = load_order($no);
if (!owns_order($o)) { http_response_code(404); exit('Order not found.'); }
if (usdt_recheck($o)) $o = load_order($no);
if (in_array($o['status'], ['paid', 'awaiting_verification'], true) && needs_address(current_customer())) {
    header('Location: billing-address.php?next=' . urlencode('order-success.php?o=' . $no)); exit;
}
$hasVps = (bool)array_filter($o['items'], fn($i) => $i['item_type'] === 'hosting' && (plan($i['product_key'])['group'] ?? '') === 'vps');
page_head('Order ' . $no . ' | EnergyHost', 'Order confirmation.');
?>
<section class="section-tight"><div class="wrap" style="max-width:820px">
  <div class="panel" style="margin-top:24px">
    <?php if ($o['status'] === 'paid'): ?>
      <span class="status ok">Payment confirmed</span>
      <h1 style="font-size:clamp(30px,4vw,44px);margin:14px 0 8px">Thank you! We have received your order.</h1>
    <?php else: ?>
      <span class="status unk">Awaiting verification</span>
      <h1 style="font-size:clamp(30px,4vw,44px);margin:14px 0 8px">Thanks! We are verifying your payment.</h1>
      <p class="lead">We received your transaction hash and are checking it on the blockchain. Please wait up to 15 minutes. This page refreshes by itself, and we also email you when it is confirmed.</p>
      <p class="muted" style="margin-top:8px">Your money is safe with us. If we cannot deliver your service, we refund you in full, so please do not worry.</p>
      <meta http-equiv="refresh" content="30">
    <?php endif; ?>
    <p class="lead">Order <b><?= e($no) ?></b> · Total <?= inr((float)$o['total'], true) ?></p>
    <div class="dlist" style="margin-top:20px;border:1px solid var(--line)">
      <?php foreach ($o['items'] as $i): ?><div class="drow"><span class="dn"><?= e($i['description']) ?><?= $i['domain'] ? ' · ' . e($i['domain']) : '' ?></span><b><?= inr((float)$i['amount']) ?></b></div><?php endforeach; ?>
    </div>
    <h2 style="font-size:22px;margin:28px 0 10px">What happens next</h2>
    <ul class="checklist">
      <li>Shared and Cloud hosting: your cPanel details are emailed shortly after payment.</li>
      <?php if ($hasVps): ?><li>VPS and AI agents: setup takes a minimum of 4 and a maximum of 24 hours. We email your login when it is ready.</li><?php endif; ?>
      <li>Domains: registration starts after payment and is usually active within minutes.</li>
      <li>Our emails never contain links. If an email asks you to click a link, it is not from us.</li>
    </ul>
    <?php if ($o['account_type'] === 'business'): ?><p class="notice" style="margin-top:18px">Your GST invoice will be issued to <?= e($o['company']) ?> (GSTIN <?= e($o['gstin']) ?>). You can generate it from your account once your GSTIN is verified.</p><?php endif; ?>
    <a class="btn btn-dark" style="margin-top:22px" href="account.php">Go to my account</a>
  </div>
</div></section>
<?php page_foot(); ?>