<?php
require __DIR__ . '/includes/bootstrap.php';
page_head('Transfer your domain to EnergyHost', 'Move your domain to EnergyHost with the transfer price shown upfront.', 'domains');
$d = (string)($_GET['d'] ?? '');
?>
<section class="section-tight"><div class="wrap"><div class="panel-forest center" style="padding:64px 32px">
  <p class="eyebrow eyebrow-dark">Domain transfer</p>
  <h1 style="font-size:clamp(36px,5vw,58px);line-height:1.05;margin:18px auto 14px;max-width:820px">Bring your domain home to EnergyHost.</h1>
  <p class="lead" style="color:var(--muted-dark);max-width:620px;margin:0 auto 28px">Keep your website and email running while the transfer happens. You will need the transfer (EPP) code from your current registrar.</p>
  <form class="dsearch" method="post" action="cart.php" style="max-width:820px;margin:0 auto;background:#fff;padding:8px;border-radius:999px">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_domain"><input type="hidden" name="mode" value="transfer">
    <label for="domain" class="sr-only">Domain to transfer</label>
    <input id="domain" name="domain" type="text" value="<?= e($d) ?>" placeholder="yourdomain.com" required style="border:0;background:#fff">
    <button class="btn btn-lime" type="submit">Transfer</button>
  </form>
</div></div></section>
<?php
steps('How transfers work', 'Three steps to move your domain', [
  ['Unlock and get the code', 'At your current registrar, turn off the domain lock and copy the transfer (EPP) code.'],
  ['Start the transfer here', 'Add the domain above, pay, and send us the EPP code from your client area or by email.'],
  ['Approve and wait', 'Approve the email from your current registrar. Most transfers finish in 5 to 7 days.'],
]);
faq('Transfer questions', [
  ['Will my website go down during the transfer?', 'No. Your nameservers stay the same during the transfer, so your site and email keep working.'],
  ['Can I transfer a domain I registered recently?', 'Most extensions require the domain to be at least 60 days old and not transferred in the last 60 days.'],
  ['Is a transfer refundable?', 'No. Domain registrations and transfers are not refundable.'],
]);
page_foot(['title' => 'Move your domain. Keep your peace of mind.', 'href' => '#domain', 'label' => 'Start a transfer']);
