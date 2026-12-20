<?php
/**
 * Shared template for VPS-based pages: vps-hosting, n8n, hermes, openclaw.
 * Expects $P (array) defined by the calling page.
 */
page_head($P['meta_title'], $P['meta_desc'], $P['active']);
hero($P['hero']);
?>
<section class="section" id="plans"><div class="wrap">
  <?php section_head($P['plans_eyebrow'], $P['plans_title'], $P['plans_lead']); ?>
  <?php render_plans('vps', $P['agent']); ?>
  <p class="fineprint center">Unmanaged VPS: you get root access and manage the server yourself. <?= $P['agent'] !== 'vps' ? 'We install ' . e(EH_AGENTS[$P['agent']]['label']) . ' once, with HTTPS and login. ' : '' ?>Setup takes a minimum of 4 and a maximum of 24 hours after payment. VPS plans are not refundable.</p>
</div></section>

<?php if (!empty($P['what'])): ?>
<section class="section"><div class="wrap"><div class="panel split" style="align-items:center">
  <div>
    <p class="eyebrow"><?= e($P['what']['eyebrow']) ?></p>
    <h2 class="h-section"><?= e($P['what']['title']) ?></h2>
    <p class="lead"><?= e($P['what']['text']) ?></p>
  </div>
  <div class="status-list">
    <?php foreach ($P['what']['facts'] as [$k, $v, $lime]): ?><div><?= e($k) ?> <span class="pill<?= $lime ? ' lime' : '' ?>"><?= e($v) ?></span></div><?php endforeach; ?>
  </div>
</div></div></section>
<?php endif; ?>

<?php
feature_cards($P['features_eyebrow'], $P['features_title'], $P['features']);
steps('How it works', $P['steps_title'], $P['steps']);
dark_tiles('Responsibilities, in plain words', 'What we do, and what stays with you', 'Clear lines keep your server safe and your bill predictable.', $P['resp']);
?>

<section class="section"><div class="wrap"><div class="panel">
  <h2 class="h-section" style="margin-top:0">Other agents on the same plans</h2>
  <p class="lead" style="margin-bottom:24px">Volt, Thunder and Titan run every agent we install. Pick the one that fits your work.</p>
  <div class="grid grid-3">
    <?php foreach ([['n8n', 'Workflow automation with a visual editor.', 'n8n-hosting.php', 'flow'], ['Hermes Agent', 'Open-source AI agent from Nous Research.', 'hermes-hosting.php', 'robot'], ['OpenClaw', 'Personal AI agent you talk to in chat apps.', 'openclaw-hosting.php', 'chat']] as [$n, $d, $h, $ic]):
      if ($h === ($P['self'] ?? '')) continue; ?>
      <a href="<?= $h ?>" style="text-decoration:none;color:var(--ink);border:1px solid var(--line);border-radius:22px;padding:24px;display:flex;flex-direction:column;gap:8px">
        <span class="icon-box"><?= icon($ic, '#0F1A16', 24) ?></span><b style="font-family:var(--display);font-size:22px;font-weight:600"><?= e($n) ?></b><span class="muted"><?= e($d) ?></span><span style="font-weight:600">View plans →</span>
      </a>
    <?php endforeach; ?>
    <?php if (($P['self'] ?? '') !== 'vps-hosting.php'): ?>
      <a href="vps-hosting.php" style="text-decoration:none;color:var(--ink);border:1px solid var(--line);border-radius:22px;padding:24px;display:flex;flex-direction:column;gap:8px">
        <span class="icon-box"><?= icon('server', '#0F1A16', 24) ?></span><b style="font-family:var(--display);font-size:22px;font-weight:600">Plain VPS</b><span class="muted">Just the server and root access. Install anything.</span><span style="font-weight:600">View plans →</span>
      </a>
    <?php endif; ?>
  </div>
</div></div></section>

<?php
compare_table('Compare VPS plans', ['volt', 'thunder', 'titan'], [
  'Price per month' => ['₹899', '₹1,099', '₹1,399'], 'Renewal per month' => ['₹899', '₹1,099', '₹1,399'],
  'vCore' => ['2', '3', '3'], 'RAM' => ['4 GB', '5 GB', '6 GB'], 'NVMe storage' => ['80 GB', '100 GB', '120 GB'],
  'Root access' => ['Yes', 'Yes', 'Yes'], 'Operating system' => ['Ubuntu', 'Ubuntu', 'Ubuntu'],
  'Setup time' => ['4–24 hours', '4–24 hours', '4–24 hours'], 'Refund' => ['No', 'No', 'No'],
], 1, 'Prices in INR, excluding 18% GST.');
faq($P['faq_title'], $P['faq']);
page_foot(['title' => $P['cta_title'], 'href' => '#plans', 'label' => 'Choose a plan']);
