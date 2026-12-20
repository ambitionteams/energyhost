<?php
require __DIR__ . '/includes/bootstrap.php';
page_head('Shared Hosting from ₹39/month — same price on renewal | EnergyHost', 'cPanel shared hosting in India with NVMe storage, LiteSpeed, free SSL and weekly backups. Spark ₹39, Boost ₹99, Power ₹199 per month. Renews at the same price.', 'shared');

hero([
  'eyebrow' => 'Shared Hosting · cPanel · NVMe',
  'title' => 'Websites from ₹39 a month. Same price next year.',
  'lead' => 'NVMe storage, cPanel and free SSL on every plan. Pay monthly or yearly; the monthly rate never changes.',
  'cta_label' => 'See plans', 'cta_href' => '#plans', 'sub' => 'From ₹39/mo + GST · 7-day refund',
  'points' => ['Free SSL on every site', 'Same renewal price', 'Instant setup after payment', 'Live chat help, 24×7'],
  'img' => 'assets/img/shared-woman.webp', 'alt' => 'Young woman smiling while building her website on a laptop in a cafe', 'pos' => '35% center', 'flip' => true,
  'chips' => [['WordPress installed', 'wp', 'right:0;top:64px'], ['SSL active', 'lock', 'right:0;top:200px'], ['New email: hello@yourname.in', 'mail', 'right:0;bottom:56px', true]],
]);
$left = spark_places_left();
?>

<section class="section" id="plans"><div class="wrap">
  <?php section_head('Shared Hosting Plans', 'Pick the plan that fits today'); ?>
  <?php render_plans('shared'); ?>
  <p class="fineprint center">Lifetime ₹39 applies to the first <?= number_format((int)cfg('spark_lifetime_cap', 1000)) ?> Spark customers while the plan renews without a break.<?php if ($left !== null): ?> <b><?= number_format($left) ?></b> places left.<?php endif; ?></p>
</div></section>

<?php
feature_cards('Features', 'Your hosting, fully charged', [
  ['lock', 'Free SSL certificates', 'Every domain and subdomain gets HTTPS automatically, and the certificate renews before it expires. Visitors see the padlock; Google sees a secure site.'],
  ['panel', 'The cPanel you already know', 'Manage files, databases, email, domains and backups from the most familiar control panel. Thousands of guides online already speak its language.'],
  ['wp', 'One-click WordPress', 'Install WordPress and other popular apps in a click. Pick a theme, add your pages and publish the same day.'],
]);
?>

<section class="section"><div class="wrap"><div class="panel">
  <h2 class="h-section" style="margin-top:0">Which plan is right for you?</h2>
  <p class="lead" style="margin-bottom:30px">Start small. You can upgrade from your client area in a minute, without moving your site.</p>
  <div class="grid grid-3">
    <?php foreach ([['Spark', 'var(--mint)', ['you need one website', 'it is a blog, portfolio or resume site', 'you are just starting out']],
                    ['Boost', 'var(--lime)', ['you run a small business site', 'you want separate email for a team', 'you have up to five sites']],
                    ['Power', 'var(--lavender)', ['you build sites for clients', 'you manage many projects', 'you need unlimited email and databases']]] as [$n, $c, $why]): ?>
      <div style="border:1px solid var(--line);border-top:6px solid <?= $c ?>;border-radius:22px;padding:26px">
        <h3 style="font-size:22px">Choose <?= $n ?> if…</h3>
        <ul style="margin:14px 0 0;padding-left:18px;color:#3D4642;line-height:1.8"><?php foreach ($why as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endforeach; ?>
  </div>
</div></div></section>

<?php
dark_tiles('Performance and security', 'Fast pages. Safe accounts. Nothing to configure.', 'The technology below runs on every shared plan, so a ₹39 site gets the same protection as a ₹199 one.', [
  ['bolt', 'NVMe SSD storage', 'Faster than ordinary SSDs, so pages, images and databases load quicker.'],
  ['pulse', 'LiteSpeed web server', 'A high-performance server with built-in caching that suits WordPress well.'],
  ['grid', 'CloudLinux isolation', 'Each account gets its own share of CPU and memory, so a busy neighbour cannot slow your site.'],
  ['shield', 'Imunify360 protection', 'Firewall and malware scanning that watch for attacks and infected files around the clock.'],
  ['code', 'Choose your PHP version', 'Switch between current PHP versions per site, so older and newer apps both run.'],
  ['backup', 'Weekly backups', 'An automatic copy of your files and databases every week, restorable on request.'],
]);
?>

<section class="section"><div class="wrap grid grid-2" style="gap:18px">
  <div class="panel" style="padding:40px">
    <p class="eyebrow">Email included</p>
    <h2 style="font-size:32px;margin:16px 0 12px">Professional email on your own domain</h2>
    <p class="lead" style="margin-bottom:22px">Swap a free address for name@yourbusiness.in. Customers trust it, and it costs nothing extra.</p>
    <ul class="checklist"><li>Webmail in any browser</li><li>Works with Gmail, Outlook and phone mail apps (IMAP, SMTP)</li><li>Spam filtering</li><li>Forwarders and auto-responders</li></ul>
  </div>
  <div class="panel" style="padding:40px">
    <p class="eyebrow">Developer friendly</p>
    <h2 style="font-size:32px;margin:16px 0 12px">Everything a developer reaches for</h2>
    <p class="lead" style="margin-bottom:22px">Simple enough for a first website, open enough for real projects.</p>
    <div class="grid" style="grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">
      <?php foreach (['MySQL + phpMyAdmin', 'PHP version selector', 'Git version control', 'Cron jobs', 'FTP accounts', 'File Manager', 'DNS zone editor', 'Subdomains + redirects'] as $t): ?>
        <span style="background:var(--bg);border-radius:14px;padding:14px 16px;font-weight:600"><?= e($t) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>

<?php
steps('Simple from the first click', 'Your site live in three steps', [
  ['Choose a plan and domain', 'Use a domain you own, register a new one or transfer it to us.'],
  ['Pay by UPI, card or net banking', 'Your cPanel account is created as soon as the payment is confirmed.'],
  ['Install WordPress or upload', 'One click for WordPress, or upload your own files. SSL switches on by itself.'],
]);
forest_band('Already hosted somewhere else?', 'Tired of renewal shocks? Move to EnergyHost.', 'Tell us where your site is today and we will guide you through moving files, databases and email, step by step.', 'Talk to us', 'contact.php');
compare_table('Compare every detail', ['spark', 'boost', 'power'], [
  'Price per month' => ['₹39', '₹99', '₹199'], 'Renewal per month' => ['₹39', '₹99', '₹199'],
  'Websites' => ['1', '5', '25'], 'NVMe storage' => ['10 GB', '30 GB', '60 GB'],
  'Email accounts' => ['5', '25', 'Unlimited'], 'MySQL databases' => ['5', '25', 'Unlimited'],
  'Subdomains' => ['5', 'Unlimited', 'Unlimited'], 'Bandwidth' => ['Unmetered', 'Unmetered', 'Unmetered'],
  'Free SSL' => ['Yes', 'Yes', 'Yes'], 'Weekly backups' => ['Yes', 'Yes', 'Yes'],
  'LiteSpeed + CloudLinux' => ['Yes', 'Yes', 'Yes'], 'Imunify360' => ['Yes', 'Yes', 'Yes'],
  'PHP version selector' => ['Yes', 'Yes', 'Yes'], 'Git, cron jobs, FTP' => ['Yes', 'Yes', 'Yes'],
  'Free domain' => ['No', 'No', 'No'], 'Refund window' => ['7 days', '7 days', '7 days'],
], 1, 'Prices in INR, excluding 18% GST. Unmetered bandwidth is subject to fair use.');
faq('Shared hosting questions', [
  ['What is shared hosting?', 'Your website lives on a powerful server alongside other sites, each in its own isolated account. It is the simplest and most affordable way to get a site online.'],
  ['Is ₹39 really the renewal price?', 'Yes. For our first 1,000 Spark customers it stays ₹39 for life, as long as the plan renews without a break.'],
  ['Which plan should I buy?', 'One site: Spark. A business with a team or up to five sites: Boost. Client work or many projects: Power. You can upgrade later.'],
  ['How do I get started after I pay?', 'Your cPanel login details are sent once the payment is confirmed. Point your domain to us, then install WordPress or upload your files.'],
  ['Can I upgrade from Spark to Boost later?', 'Yes. Your files and email stay where they are.'],
  ['Does the yearly plan cost less?', 'No. The monthly rate is the same; yearly simply bills twelve months at once.'],
  ['What is the difference between Shared and Cloud hosting?', 'Cloud plans give your account a larger share of RAM (2 to 4 GB) and unlimited websites, for busier sites and online stores.'],
  ['Do you provide a domain name?', 'Shared plans do not include a free domain, but you can register one with us. Its renewal price is shown before you pay.'],
  ['Do I get a GST invoice?', 'Business accounts with a GSTIN get a GST invoice for every order.'],
]);
page_foot(['title' => 'Start at ₹39. Stay at ₹39.', 'href' => '#plans', 'label' => 'Choose a plan']);