<?php
/** Single source of truth for every hosting plan (founder-approved prices, INR/month, excl. GST). */

const EH_PLANS = [
    // ---------------- Shared hosting ----------------
    'spark' => ['group' => 'shared', 'name' => 'Spark', 'price' => 39, 'strip' => 'var(--mint)', 'featured' => false,
        'badge' => '₹39 for life · first 1,000', 'desc' => 'For one personal site, portfolio or blog.',
        'features' => ['<b>1</b> website', '<b>10 GB</b> NVMe storage', '<b>5</b> email accounts', '<b>5</b> MySQL databases', 'Unmetered bandwidth', 'Free SSL · Weekly backups'],
        'setup' => 'Instant after payment'],
    'boost' => ['group' => 'shared', 'name' => 'Boost', 'price' => 99, 'strip' => 'var(--lime)', 'featured' => true,
        'badge' => 'Most chosen', 'desc' => 'For small businesses and freelancers with a few sites.',
        'features' => ['<b>5</b> websites', '<b>30 GB</b> NVMe storage', '<b>25</b> email accounts', '<b>25</b> MySQL databases', 'Unmetered bandwidth', 'Free SSL · Weekly backups'],
        'setup' => 'Instant after payment'],
    'power' => ['group' => 'shared', 'name' => 'Power', 'price' => 199, 'strip' => 'var(--lavender)', 'featured' => false,
        'badge' => '', 'desc' => 'For agencies and anyone running many sites.',
        'features' => ['<b>25</b> websites', '<b>60 GB</b> NVMe storage', '<b>Unlimited</b> email accounts', '<b>Unlimited</b> MySQL databases', 'Unmetered bandwidth', 'Free SSL · Weekly backups'],
        'setup' => 'Instant after payment'],

    // ---------------- Cloud hosting ----------------
    'charge' => ['group' => 'cloud', 'name' => 'Charge', 'price' => 149, 'strip' => 'var(--mint)', 'featured' => false,
        'badge' => '', 'desc' => 'For a growing business site or a small store.',
        'features' => ['<b>2 GB</b> RAM', '<b>Unlimited</b> websites', '<b>Unlimited</b> NVMe storage*', '<b>Unlimited</b> email accounts', 'Daily backups', 'Free SSL'],
        'setup' => 'Instant after payment'],
    'surge' => ['group' => 'cloud', 'name' => 'Surge', 'price' => 249, 'strip' => 'var(--lime)', 'featured' => true,
        'badge' => 'Best value', 'desc' => 'For busy WordPress sites and online stores.',
        'features' => ['<b>3 GB</b> RAM', '<b>Unlimited</b> websites', '<b>Unlimited</b> NVMe storage*', '<b>Unlimited</b> email accounts', 'Daily backups', 'Free SSL'],
        'setup' => 'Instant after payment'],
    'turbo' => ['group' => 'cloud', 'name' => 'Turbo', 'price' => 349, 'strip' => 'var(--lavender)', 'featured' => false,
        'badge' => 'Free domain on yearly', 'desc' => 'For high-traffic sites and agencies.',
        'features' => ['<b>4 GB</b> RAM', '<b>Unlimited</b> websites', '<b>Unlimited</b> NVMe storage*', '<b>Unlimited</b> email accounts', 'Daily backups', 'Free .com or .in for 1 year on yearly billing'],
        'setup' => 'Instant after payment'],

    // ---------------- VPS (also used for n8n / Hermes / OpenClaw) ----------------
    'volt' => ['group' => 'vps', 'name' => 'Volt', 'price' => 899, 'strip' => 'var(--mint)', 'featured' => false,
        'badge' => '', 'desc' => 'Enough for one agent or a small app.',
        'features' => ['<b>2</b> vCore', '<b>4 GB</b> RAM', '<b>80 GB</b> NVMe', 'Full root access', 'Ubuntu'],
        'setup' => 'Ready in 4 to 24 hours'],
    'thunder' => ['group' => 'vps', 'name' => 'Thunder', 'price' => 1099, 'strip' => 'var(--lime)', 'featured' => true,
        'badge' => 'Most chosen', 'desc' => 'Room for heavier workflows and browser automation.',
        'features' => ['<b>3</b> vCore', '<b>5 GB</b> RAM', '<b>100 GB</b> NVMe', 'Full root access', 'Ubuntu'],
        'setup' => 'Ready in 4 to 24 hours'],
    'titan' => ['group' => 'vps', 'name' => 'Titan', 'price' => 1399, 'strip' => 'var(--lavender)', 'featured' => false,
        'badge' => '', 'desc' => 'For agencies running several stacks.',
        'features' => ['<b>3</b> vCore', '<b>6 GB</b> RAM', '<b>120 GB</b> NVMe', 'Full root access', 'Ubuntu'],
        'setup' => 'Ready in 4 to 24 hours'],
];

const EH_AGENTS = [
    'vps'      => ['label' => 'VPS (no agent)', 'product' => 'VPS Hosting'],
    'n8n'      => ['label' => 'n8n', 'product' => 'n8n VPS'],
    'hermes'   => ['label' => 'Hermes Agent', 'product' => 'Hermes Agent VPS'],
    'openclaw' => ['label' => 'OpenClaw', 'product' => 'OpenClaw VPS'],
];

function plan(string $key): ?array { return EH_PLANS[$key] ?? null; }
function plans_in(string $group): array { return array_filter(EH_PLANS, fn($p) => $p['group'] === $group); }

/** Renders a billing toggle + plan cards. $agent adds ?agent= to order links for VPS-based pages. */
function render_plans(string $group, string $agent = ''): void {
    ?>
    <div class="center">
      <div class="billing-toggle" role="group" aria-label="Billing period" data-billing>
        <button type="button" data-cycle="monthly" aria-pressed="true">Monthly</button>
        <button type="button" data-cycle="yearly" aria-pressed="false">Yearly</button>
      </div>
    </div>
    <div class="plans">
    <?php foreach (plans_in($group) as $key => $p):
        $f = $p['featured']; $chk = $f ? 'var(--lime)' : '#2E7D5B';
        $qs = 'add=' . urlencode($key) . ($agent ? '&agent=' . urlencode($agent) : '');
    ?>
      <article class="plan<?= $f ? ' featured' : '' ?>">
        <div class="strip" style="background:<?= $p['strip'] ?>"></div>
        <div class="body">
          <div class="top">
            <h3><?= e($p['name']) ?></h3>
            <?php if ($p['badge']): ?><span class="badge"><?= e($p['badge']) ?></span><?php endif; ?>
          </div>
          <p class="desc"><?= e($p['desc']) ?></p>
          <div class="price">
            <p><b><?= inr($p['price']) ?></b> <span>/month</span></p>
            <p class="billed" data-monthly="Billed <?= e(inr($p['price'])) ?> monthly" data-yearly="Billed <?= e(inr($p['price'] * 12)) ?> yearly">Billed <?= inr($p['price']) ?> monthly</p>
            <p class="billed">+ GST · Renews at <?= inr($p['price']) ?>/mo · <?= e($p['setup']) ?></p>
          </div>
          <a class="btn <?= $f ? 'btn-lime' : 'btn-ghost' ?> btn-block" data-order href="cart.php?<?= $qs ?>&cycle=monthly">Choose <?= e($p['name']) ?></a>
          <ul>
            <?php foreach ($p['features'] as $feat): ?>
              <li><?= icon('check', $chk, 18) ?><span><?= $feat ?></span></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
    <?php
}
