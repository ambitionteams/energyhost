<?php
require __DIR__ . '/includes/bootstrap.php';
page_head('Cloud Hosting with 2–4 GB RAM from ₹149/month | EnergyHost', 'cPanel cloud hosting with 2, 3 or 4 GB RAM, unlimited websites and email, daily backups and free SSL. Charge ₹149, Surge ₹249, Turbo ₹349 per month. Same price on renewal.', 'cloud');

hero([
  'eyebrow' => 'Cloud Hosting · More RAM · Unlimited sites',
  'title' => 'More power for busy sites. Still the same price on renewal.',
  'lead' => 'Give your WordPress site or online store its own 2, 3 or 4 GB of RAM, with unlimited websites and email accounts. Billed monthly, no lock-in.',
  'cta_label' => 'See cloud plans', 'cta_href' => '#plans', 'sub' => 'From ₹149/mo + GST · 7-day refund',
  'points' => ['2 to 4 GB RAM per account', 'Unlimited websites and email', 'Daily backups', 'Free .com or .in on Turbo yearly'],
  'img' => 'assets/img/cloud-man.webp', 'alt' => 'Smiling business owner standing beside his laptop in a bright office', 'pos' => '62% center',
  'chips' => [['4 GB RAM ready', 'bolt', 'left:0;top:80px', true], ['Daily backup done', 'backup', 'left:0;bottom:70px'], ['Store is live', 'check', 'right:8px;top:330px']],
]);
?>

<section class="section" id="plans"><div class="wrap">
  <?php section_head('Cloud Hosting Plans', 'Choose the RAM your site needs'); ?>
  <?php render_plans('cloud'); ?>
  <p class="fineprint center">*Unlimited storage, websites and email are subject to fair use. Free domain on Turbo applies to yearly or longer billing, for the first year.</p>
</div></section>

<?php
feature_cards('Why Cloud', 'Room to grow without moving house', [
  ['bolt', 'Guaranteed RAM for your account', 'Your plan comes with its own 2, 3 or 4 GB of memory, so traffic spikes and busy checkouts have room to breathe.'],
  ['grid', 'Unlimited websites', 'Host every project and client site under one plan, each with its own free SSL certificate.'],
  ['mail', 'Unlimited email accounts', 'Give every team member, department and project its own address on your domain.'],
]);
dark_tiles('Built in', 'Everything a busy site needs, already switched on', 'Cloud plans run on cPanel with resource isolation and automatic daily backups.', [
  ['panel', 'cPanel control panel', 'Files, databases, email, DNS and one-click apps in the panel you already know.'],
  ['backup', 'Daily backups', 'Automatic daily copies of your account, so a bad update is never the end of the story.'],
  ['grid', 'Resource isolation', 'CloudLinux limits keep each account in its own lane, so neighbours cannot slow you down.'],
  ['bolt', 'NVMe storage', 'Fast disks for quicker database queries and page loads.'],
  ['lock', 'Free SSL', 'HTTPS on every domain and subdomain, renewed for you.'],
  ['code', 'Developer tools', 'PHP version selector, MySQL, cron jobs, Git and FTP on every plan.'],
]);
?>

<section class="section"><div class="wrap"><div class="panel">
  <h2 class="h-section" style="margin-top:0">Shared or Cloud?</h2>
  <p class="lead" style="margin-bottom:30px">Both use cPanel and both renew at the same price. The difference is how much room your site gets.</p>
  <div class="grid grid-2">
    <div style="border:1px solid var(--line);border-top:6px solid var(--mint);border-radius:22px;padding:26px">
      <h3 style="font-size:22px">Stay on Shared if…</h3>
      <ul style="margin:14px 0 0;padding-left:18px;color:#3D4642;line-height:1.8"><li>you run a blog, portfolio or small business site</li><li>you have a few hundred visitors a day</li><li>you want the lowest price</li></ul>
      <a class="btn btn-ghost" style="margin-top:18px" href="shared-hosting.php">See Shared plans</a>
    </div>
    <div style="border:1px solid var(--line);border-top:6px solid var(--lime);border-radius:22px;padding:26px">
      <h3 style="font-size:22px">Move to Cloud if…</h3>
      <ul style="margin:14px 0 0;padding-left:18px;color:#3D4642;line-height:1.8"><li>you run WooCommerce or another store</li><li>your site slows down at busy times</li><li>you host many client sites</li></ul>
      <a class="btn btn-lime" style="margin-top:18px" href="#plans">See Cloud plans</a>
    </div>
  </div>
</div></div></section>

<?php
steps('Simple from the first click', 'Live on Cloud in three steps', [
  ['Choose Charge, Surge or Turbo', 'Pick monthly or yearly. Turbo on yearly billing adds a free .com or .in for a year.'],
  ['Pay by UPI, card or net banking', 'Your cPanel account is created as soon as the payment is confirmed.'],
  ['Point your domain and go', 'Install WordPress in a click or move your existing site with our step-by-step help.'],
]);
compare_table('Compare cloud plans', ['charge', 'surge', 'turbo'], [
  'Price per month' => ['₹149', '₹249', '₹349'], 'Renewal per month' => ['₹149', '₹249', '₹349'],
  'RAM' => ['2 GB', '3 GB', '4 GB'], 'Websites' => ['Unlimited', 'Unlimited', 'Unlimited'],
  'NVMe storage' => ['Unlimited*', 'Unlimited*', 'Unlimited*'], 'Email accounts' => ['Unlimited', 'Unlimited', 'Unlimited'],
  'Backups' => ['Daily', 'Daily', 'Daily'], 'Free SSL' => ['Yes', 'Yes', 'Yes'],
  'Free domain (yearly billing)' => ['No', 'No', '.com or .in, 1st year'], 'Refund window' => ['7 days', '7 days', '7 days'],
], 1, '*Subject to fair use. Prices in INR, excluding 18% GST.');
faq('Cloud hosting questions', [
  ['What does "cloud hosting" mean here?', 'Your account runs in cPanel with its own guaranteed share of RAM (2, 3 or 4 GB), more room than shared hosting, and daily backups.'],
  ['Will the price go up on renewal?', 'No. Charge, Surge and Turbo renew at the same monthly price.'],
  ['How do I get the free domain on Turbo?', 'Choose Turbo with yearly billing, then add a .com or .in at checkout. The first year of that domain is free.'],
  ['Can I move from Shared to Cloud later?', 'Yes. Contact us and we will guide you through the move.'],
  ['Is there a refund?', 'Yes, Cloud hosting can be refunded within 7 days of purchase.'],
]);
page_foot(['title' => 'More RAM. Same renewal.', 'href' => '#plans', 'label' => 'Choose a cloud plan']);
