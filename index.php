<?php
require __DIR__ . '/includes/bootstrap.php';
page_head('EnergyHost — Hosting that renews at the same price', 'Shared hosting from ₹39/month, cloud hosting and AI agent VPS in India. Monthly billing, no lock-in, free SSL and the same price on renewal.');

hero([
  'eyebrow' => 'Monthly billing · No lock-in · Free SSL on every plan',
  'title' => 'The price you pay today is the price you renew at.',
  'lead' => 'Hosting from ₹39/month. No 4-year contract to unlock it, no surprise jump on renewal. Pay month by month and leave whenever you like.',
  'cta_label' => 'See hosting plans', 'cta_href' => 'shared-hosting.php#plans',
  'cta2_label' => 'Host an AI agent', 'cta2_href' => 'ai-agents.php',
  'points' => ['Same price on renewal', 'Free SSL on every plan', 'Live chat, day and night', '7-day refund on hosting'],
  'img' => 'assets/img/home-man.webp', 'alt' => 'Young man smiling while working on a laptop at his desk', 'pos' => '62% center',
  'chips' => [['SSL active', 'lock', 'left:0;top:70px'], ['Renews at ₹39', 'right', 'right:8px;top:340px', true], ['Website live', 'check', 'left:0;bottom:60px']],
]);
?>

<!-- Renewal comparison -->
<section class="section-tight"><div class="wrap split" style="gap:20px">
  <div class="panel" style="padding:40px;display:flex;flex-direction:column;justify-content:center">
    <p class="eyebrow" style="align-self:flex-start">Why our renewal matters</p>
    <h2 class="h-section" style="font-size:clamp(28px,3.4vw,40px)">Cheap today, four times the price tomorrow? Not here.</h2>
    <p class="lead">Many budget hosts show a low price that needs years of prepayment, then renew at several times that. Spark costs ₹39 in year one and ₹39 on renewal.</p>
  </div>
  <div class="meter">
    <small style="letter-spacing:.08em;text-transform:uppercase">Monthly price, year by year</small>
    <div class="cols">
      <div><p style="color:var(--muted-dark);font-size:14px;margin-bottom:14px">Typical promo plan*</p>
        <div class="bars">
          <div class="bar"><span style="color:var(--muted-dark)">₹69</span><div style="height:42px;background:#3A5248"></div><small>Yr 1</small></div>
          <div class="bar"><span style="color:var(--red-soft)">₹289</span><div style="height:144px;background:#6B4A42"></div><small>Renewal</small></div>
        </div></div>
      <div><p style="font-size:14px;font-weight:600;margin-bottom:14px">EnergyHost Spark</p>
        <div class="bars">
          <div class="bar"><span style="color:var(--lime)">₹39</span><div style="height:26px;background:var(--lime)"></div><small>Yr 1</small></div>
          <div class="bar"><span style="color:var(--lime)">₹39</span><div style="height:26px;background:var(--lime)"></div><small>Renewal</small></div>
        </div></div>
    </div>
    <p style="margin-top:20px"><small>*Illustrative: an intro price that needs a 48-month prepaid term, renewing at about 4×, as seen on public Indian price lists in Nov 2026. Prices exclude GST.</small></p>
  </div>
</div></section>

<!-- Trust strip -->
<section class="section-tight"><div class="wrap trust">
  <div><small>Support</small><b>Live chat, 24×7</b></div>
  <div><small>For businesses</small><b>GST invoice on every order</b></div>
  <div><small>Payments</small><b>Verified on our server</b></div>
  <div><small>Peace of mind</small><b>7-day refund on hosting</b></div>
</div></section>

<!-- Domain search -->
<section class="section-tight" id="domains"><div class="wrap"><div class="panel" style="padding:32px 40px">
  <form class="dsearch" action="domain-search.php" method="get" role="search">
    <label for="q" style="font-family:var(--display);font-weight:600;font-size:22px;margin-right:8px">Find your domain</label>
    <input id="q" name="q" type="text" placeholder="yourbusiness" autocomplete="off" required>
    <button class="btn btn-dark" type="submit">Search</button>
  </form>
  <div class="tld-chips">
    <?php foreach (['com', 'in', 'co.in', 'net'] as $t): $pr = domain_price_inr($t); if ($pr === null) continue; ?>
      <span>.<?= e($t) ?> <b><?= inr($pr) ?></b>/yr</span>
    <?php endforeach; ?>
    <span style="background:none">Renewal price shown before you pay.</span>
  </div>
</div></div></section>

<!-- Products (3) -->
<section class="section" id="plans"><div class="wrap">
  <?php section_head('One account. Every way to get online.', 'Pick your power level', 'Every plan is billed monthly, renews at the same price and comes with free SSL.'); ?>
  <div class="grid grid-3">
    <?php
    $products = [
      ['Shared Hosting', '1 to 25 websites on cPanel with NVMe storage. Right for blogs, portfolios and small business sites.', 39, 'shared-hosting.php', 'var(--lime)', false],
      ['Cloud Hosting', '2, 3 or 4 GB RAM with unlimited websites and email accounts. For stores and busy sites.', 149, 'cloud-hosting.php', 'var(--mint)', false],
      ['AI Agent Hosting', 'n8n, Hermes or OpenClaw on your own VPS, installed for you. Ready in 4 to 24 hours.', 899, 'ai-agents.php', 'var(--orange)', true],
    ];
    foreach ($products as [$name, $desc, $from, $href, $strip, $dark]): ?>
      <article class="plan<?= $dark ? ' featured' : '' ?>">
        <div class="strip" style="background:<?= $strip ?>"></div>
        <div class="body">
          <h3 style="font-size:24px"><?= e($name) ?></h3>
          <p class="desc" style="line-height:1.55"><?= e($desc) ?></p>
          <p style="margin-top:auto;font-size:15px">Starting from</p>
          <p class="price"><b style="font-size:44px<?= $dark ? ';color:var(--lime)' : '' ?>"><?= inr($from) ?></b> <span>/month</span></p>
          <a class="btn <?= $dark ? 'btn-lime' : 'btn-ghost' ?> btn-block" href="<?= $href ?>">See plans</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>

<!-- Help band -->
<?php forest_band('Quick answers, any time', 'Not sure which plan fits?', 'Tell us what you are building and we will suggest the smallest plan that does the job. No pressure to upgrade.', 'Ask us', 'contact.php'); ?>

<!-- Why (dark split) -->
<section class="section"><div class="wrap"><div class="panel-dark split">
  <div>
    <h2 class="h-section" style="font-size:clamp(32px,4vw,50px);line-height:1.05;margin-top:0">Hosting without the fine print</h2>
    <p class="lead" style="margin:20px 0 32px;max-width:460px">Low prices usually hide a long contract and a big renewal. Ours do not. What you see on the card is what you pay, month after month.</p>
    <a class="btn btn-lime btn-arrow" href="shared-hosting.php#plans">Start with Spark<span class="dot"><?= icon('arrow', '#fff', 16) ?></span></a>
  </div>
  <div class="stack">
    <?php foreach ([['right', 'Same price on renewal', 'The card price is the renewal price. We print both before you pay.'],
                    ['cal', 'Pay monthly, leave anytime', 'No multi-year prepayment to unlock the price. Yearly billing is there if you prefer it.'],
                    ['lock', 'Free SSL, always', 'HTTPS on every site and every plan, renewed automatically.'],
                    ['chat', 'Help any time', 'Ask in live chat or open a ticket, day or night.']] as [$ic, $t, $d]): ?>
      <div class="row-tile"><span class="ic"><?= icon($ic) ?></span><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</div></div></section>

<!-- Tabs -->
<section class="section"><div class="wrap">
  <div class="center">
    <p class="eyebrow">How we run your hosting</p>
    <h2 class="h-section" style="margin-bottom:26px">Built to be simple, safe and fair</h2>
    <div class="tabs" role="tablist" aria-label="Topics">
      <?php $tabs = ['speed' => 'Speed', 'security' => 'Security', 'support' => 'Support', 'billing' => 'Billing'];
      $i = 0; foreach ($tabs as $id => $label): ?>
        <button type="button" role="tab" id="tab-<?= $id ?>" aria-controls="panel-<?= $id ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i++ === 0 ? '0' : '-1' ?>"><?= $label ?></button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="panel split" style="margin-top:32px;padding:44px 48px;align-items:center">
    <div>
      <?php $lists = [
        'speed' => ['NVMe storage on every Shared and Cloud plan', 'LiteSpeed web server with built-in caching', 'Cloud plans with 2, 3 or 4 GB RAM for heavier sites', 'One-click WordPress from cPanel'],
        'security' => ['Free SSL on every site, renewed for you', 'Imunify360 firewall and malware scanning on shared plans', 'Every payment checked on our server before anything is set up', 'Our emails never contain links, so fake ones are easy to spot'],
        'support' => ['Live chat and tickets, any time', 'AI agents installed for you within 4 to 24 hours', 'Plain guides for DNS, email and WordPress', 'Honest advice on the smallest plan that fits'],
        'billing' => ['Monthly or yearly, same monthly rate', 'Renewal price printed on every plan card', 'GST invoice for business accounts', '7-day refund on Shared and Cloud hosting'],
      ];
      $i = 0; foreach ($lists as $id => $items): ?>
        <div class="tabpanel" role="tabpanel" id="panel-<?= $id ?>" aria-labelledby="tab-<?= $id ?>"<?= $i++ ? ' hidden' : '' ?>>
          <h3 style="font-size:30px;margin-bottom:18px"><?= $tabs[$id] ?></h3>
          <ul class="checklist"><?php foreach ($items as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="status-list">
      <div>Renewal price <span class="pill lime">Same</span></div>
      <div>Contract length <span class="pill">1 month</span></div>
      <div>SSL certificate <span class="pill">Free</span></div>
      <div>Agent setup time <span class="pill">4–24 hrs</span></div>
    </div>
  </div>
</div></section>

<!-- AI agents teaser -->
<section class="section"><div class="wrap"><div class="panel-forest">
  <p class="eyebrow eyebrow-dark">AI Agent Hosting</p>
  <h2 class="h-section" style="font-size:clamp(32px,4.4vw,54px);line-height:1.05;max-width:820px">Your AI agent, running on your own server. We install it.</h2>
  <p class="lead" style="max-width:700px;margin-bottom:40px">Choose n8n, Hermes Agent or OpenClaw. You get a private VPS with root access, the agent set up with HTTPS, and your data stays yours. You add your own AI provider API key.</p>
  <div class="grid grid-3">
    <?php foreach ([['n8n', 'Workflow automation', 'n8n-hosting.php', 'flow'], ['Hermes Agent', 'Open-source AI agent', 'hermes-hosting.php', 'robot'], ['OpenClaw', 'Personal AI agent for chat apps', 'openclaw-hosting.php', 'chat']] as [$n, $d, $h, $ic]): ?>
      <a href="<?= $h ?>" style="text-decoration:none;color:var(--ink);background:#fff;border-radius:22px;padding:26px;display:flex;flex-direction:column;gap:10px">
        <span class="icon-box"><?= icon($ic, '#0F1A16', 24) ?></span>
        <b style="font-family:var(--display);font-size:24px;font-weight:600"><?= e($n) ?></b>
        <span class="muted"><?= e($d) ?> · from ₹899/mo</span>
        <span style="font-weight:600;margin-top:6px">View plans →</span>
      </a>
    <?php endforeach; ?>
  </div>
  <p style="margin-top:22px;font-size:13px;color:#9FB8AD">n8n, Hermes Agent and OpenClaw are independent open projects; EnergyHost is not affiliated with them. You pay for the server and setup, not for the software.</p>
</div></div></section>

<!-- What people build (3) -->
<section class="section"><div class="wrap">
  <h2 class="h-section center" style="margin-bottom:28px">What people build on EnergyHost</h2>
  <div class="grid grid-3">
    <div class="card"><span class="icon-box"><?= icon('globe', '#0F1A16', 24) ?></span><h3>Business websites and blogs</h3><p>A shop, clinic or coaching centre online with a .in domain, business email and one-click WordPress.</p></div>
    <div class="card"><span class="icon-box"><?= icon('grid', '#0F1A16', 24) ?></span><h3>Client sites for agencies</h3><p>Up to 25 sites on Power, or unlimited sites on Cloud, each with its own free SSL.</p></div>
    <div class="card"><span class="icon-box"><?= icon('robot', '#0F1A16', 24) ?></span><h3>Automations and AI agents</h3><p>n8n workflows, Hermes or OpenClaw running 24/7 on your own VPS.</p></div>
  </div>
</div></section>

<!-- Payments -->
<section class="section"><div class="wrap"><div class="panel band" style="padding:36px 44px">
  <div>
    <h2 style="font-size:30px">Pay the way you already pay</h2>
    <p class="lead" style="margin-top:10px">UPI, cards and net banking in India. USDT for customers outside India. Business accounts get a GST invoice.</p>
  </div>
  <div style="display:flex;flex-wrap:wrap;gap:10px">
    <?php foreach (['UPI', 'Cards', 'Net banking', 'USDT · TRC20 / BEP20'] as $m): ?><span class="pill" style="background:var(--bg);color:var(--ink);padding:12px 20px"><?= $m ?></span><?php endforeach; ?>
  </div>
</div></div></section>

<?php
faq('Questions', [
  ['Will my price go up when I renew?', 'No. Every plan renews at the price shown on its card. GST is added at checkout.'],
  ['Can I get a refund?', 'Shared and Cloud hosting can be refunded within 7 days. Domains and VPS plans are not refundable.'],
  ['Do I get a free domain?', 'Turbo Cloud plans billed yearly or longer include a free .com or .in for the first year.'],
  ['Who pays for the AI model?', 'You do, directly to your AI provider. You add your own API key; we never add ours.'],
  ['How long does setup take?', 'Shared and Cloud hosting start right after payment. VPS and AI agent plans take a minimum of 4 and a maximum of 24 hours.'],
  ['Can I pay from outside India?', 'Yes, with USDT on TRC20 or BEP20. Service starts once the payment is confirmed on the network.'],
]);
page_foot();