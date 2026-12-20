<?php
require __DIR__ . '/includes/bootstrap.php';
page_head('Domain Names — search and register .com, .in, .co.in | EnergyHost', 'Search and register your domain name. .com, .in, .co.in, .net and more, with the renewal price shown before you pay.', 'domains');
?>
<section class="section-tight"><div class="wrap"><div class="panel-forest center" style="padding:72px 32px">
  <p class="eyebrow eyebrow-dark">Domains</p>
  <h1 style="font-size:clamp(38px,5.4vw,64px);line-height:1.05;margin:18px auto 14px;max-width:880px">Find the name your idea deserves.</h1>
  <p class="lead" style="color:var(--muted-dark);max-width:640px;margin:0 auto 32px">Search hundreds of extensions. The first-year price and the renewal price are both shown before you pay.</p>
  <form class="dsearch" action="domain-search.php" method="get" role="search" style="max-width:860px;margin:0 auto;background:#fff;padding:8px;border-radius:999px">
    <label for="q" class="sr-only">Domain name</label>
    <input id="q" name="q" type="text" placeholder="Search for your domain, e.g. myshop.in" autocomplete="off" required style="border:0;background:#fff">
    <button class="btn btn-lime" type="submit">Search</button>
  </form>
  <p style="margin-top:18px;font-size:14px;color:var(--muted-dark)">Already own a domain? <a href="domain-transfer.php" style="color:var(--lime)">Transfer it to EnergyHost</a></p>
</div></div></section>

<section class="section"><div class="wrap">
  <?php section_head('Popular extensions', 'Prices you can plan around', 'First-year and renewal prices per year, excluding GST.'); ?>
  <div class="grid grid-4">
    <?php foreach (EH_POPULAR_TLDS as $t):
      $reg = domain_price_inr($t); $ren = domain_price_inr($t, 'renew'); if ($reg === null) continue; ?>
      <div class="card" style="display:flex;flex-direction:column;gap:6px">
        <b style="font-family:var(--display);font-size:30px;font-weight:600">.<?= e($t) ?></b>
        <p style="color:var(--ink)"><b style="font-size:22px"><?= inr($reg) ?></b> <span class="muted">first year</span></p>
        <p style="font-size:14px">Renews at <?= inr((float)$ren) ?>/yr</p>
        <a class="btn btn-ghost" style="margin-top:10px;min-height:44px;padding:10px 18px" href="domain-search.php?q=<?= urlencode('yourname.' . $t) ?>">Search .<?= e($t) ?></a>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="fineprint center">.ai domains are registered on request: <a href="contact.php">contact us</a>.</p>
</div></section>

<?php
feature_cards('Every domain includes', 'More than just a name', [
  ['dns', 'Easy DNS management', 'Point your domain to EnergyHost hosting or anywhere else, and change nameservers when you need to.'],
  ['right', 'Renewal price shown upfront', 'Every search result shows what the domain costs next year, not just the first-year offer.'],
  ['clock', 'Activation in minutes', 'Most registrations go live within minutes of payment, and always within 24 hours.'],
]);
?>
<section class="section"><div class="wrap"><div class="panel split" style="align-items:center">
  <div>
    <p class="eyebrow">Domain + hosting</p>
    <h2 class="h-section">Get your domain and website together</h2>
    <p class="lead">Add a domain to any hosting plan at checkout. Choose Turbo Cloud on yearly billing and your first .com or .in year is free.</p>
    <div class="hero-ctas" style="margin-top:24px">
      <a class="btn btn-lime btn-arrow" href="shared-hosting.php#plans">Hosting from ₹39<span class="dot"><?= icon('arrow', '#fff', 16) ?></span></a>
      <a class="btn btn-outline" href="cloud-hosting.php#plans">See Turbo Cloud</a>
    </div>
  </div>
  <div class="status-list">
    <div>Search <span class="pill">Instant</span></div>
    <div>Renewal price <span class="pill lime">Shown upfront</span></div>
    <div>Payment <span class="pill">UPI · Cards</span></div>
    <div>Activation <span class="pill">Up to 24 hrs</span></div>
  </div>
</div></div></section>
<?php
steps('How to register', 'Your domain in three steps', [
  ['Search', 'Type the name you want. We check it and suggest alternatives across popular extensions.'],
  ['Add to cart', 'Choose how many years to register. The renewal price is shown before you pay.'],
  ['Check out', 'Pay by UPI, card or net banking. Registration starts right after payment is confirmed.'],
]);
faq('Domain questions', [
  ['How long does registration take?', 'Most domains are active within minutes of payment, and always within 24 hours.'],
  ['Can I transfer my domain from another registrar?', 'Yes. Unlock it at your current registrar, get the transfer (EPP) code and start a transfer with us.'],
  ['Are domains refundable?', 'No. Once a domain is registered it cannot be refunded.'],
  ['Do you sell .ai domains?', 'Yes, on request. Contact us and we will register it for you manually.'],
  ['Is the search result final?', 'Availability is checked live, and confirmed again with the registry when we register the domain.'],
]);
page_foot(['title' => 'Your name is waiting. Claim it today.', 'href' => '#q', 'label' => 'Search domains']);
