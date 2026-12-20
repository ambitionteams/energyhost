<?php
require __DIR__ . '/includes/bootstrap.php';
$P = [
  'self' => 'vps-hosting.php', 'agent' => 'vps', 'active' => '',
  'meta_title' => 'VPS Hosting with root access from ₹899/month | EnergyHost',
  'meta_desc' => 'Unmanaged Ubuntu VPS with full root access and NVMe storage. Volt ₹899, Thunder ₹1,099, Titan ₹1,399 per month. Same price on renewal.',
  'hero' => [
    'eyebrow' => 'VPS Hosting · Root access · Ubuntu',
    'title' => 'Your own server. Full control. Same price every month.',
    'lead' => 'An unmanaged VPS with root access, NVMe storage and Ubuntu, ready for your apps, bots and side projects. Billed monthly with no lock-in.',
    'cta_label' => 'See VPS plans', 'cta_href' => '#plans', 'sub' => 'From ₹899/mo + GST · Ready in 4–24 hours',
    'points' => ['Full root access', 'NVMe storage', 'Ubuntu ready to go', 'Same renewal price'],
    'img' => 'assets/img/vps-woman.webp', 'alt' => 'Young developer with glasses working on a laptop in her room', 'pos' => '30% center', 'flip' => true,
    'chips' => [['Root access granted', 'key', 'right:0;top:70px', true], ['Ubuntu installed', 'terminal', 'right:0;top:210px'], ['Server online', 'server', 'right:0;bottom:60px']],
  ],
  'plans_eyebrow' => 'VPS Plans', 'plans_title' => 'Pick your server size', 'plans_lead' => 'All plans include full root access and Ubuntu.',
  'what' => null,
  'features_eyebrow' => 'Features', 'features_title' => 'A clean server, ready for anything',
  'features' => [
    ['key', 'Full root access', 'Install any stack you like: Docker, Node.js, Python, databases, game servers or your own tools.'],
    ['bolt', 'NVMe storage', 'Fast disks for databases, containers and build pipelines.'],
    ['robot', 'Agent install on request', 'Prefer n8n, Hermes Agent or OpenClaw ready to use? Choose that page and we install it for you.'],
  ],
  'steps_title' => 'Your server in three steps',
  'steps' => [
    ['Choose Volt, Thunder or Titan', 'Pick monthly or yearly billing. The monthly rate is the same either way.'],
    ['Pay and get a setup ticket', 'We prepare your VPS with Ubuntu within 4 to 24 hours of payment.'],
    ['Log in as root', 'Your login details arrive in your client area. The server is yours to configure.'],
  ],
  'resp' => [
    ['server', 'We look after the hardware', 'The physical server, network and virtualisation layer that your VPS runs on.'],
    ['terminal', 'You run the server', 'Operating system updates, firewall rules, software and your own data are in your hands.'],
    ['backup', 'Keep your own backups', 'Unmanaged VPS plans do not include backups. Copy important data off the server regularly.'],
  ],
  'faq_title' => 'VPS questions',
  'faq' => [
    ['Is this VPS managed?', 'No. It is unmanaged: you get root access and manage the operating system and software yourself.'],
    ['How long does setup take?', 'A minimum of 4 and a maximum of 24 hours after payment.'],
    ['Which operating system do I get?', 'Ubuntu.'],
    ['Can I get a refund?', 'VPS plans are not refundable, so please check the plan size before you order.'],
    ['Will the price go up on renewal?', 'No. Volt, Thunder and Titan renew at the same monthly price.'],
  ],
  'cta_title' => 'Your server. Your rules.',
];
require __DIR__ . '/includes/vps_page.php';
