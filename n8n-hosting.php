<?php
require __DIR__ . '/includes/bootstrap.php';
$P = [
  'self' => 'n8n-hosting.php', 'agent' => 'n8n', 'active' => 'agents',
  'meta_title' => 'n8n VPS Hosting — installed for you, from ₹899/month | EnergyHost',
  'meta_desc' => 'Your own VPS with self-hosted n8n installed by us, with HTTPS and login. Volt ₹899, Thunder ₹1,099, Titan ₹1,399 per month. Ready in 4–24 hours.',
  'hero' => [
    'eyebrow' => 'n8n VPS · Installed for you',
    'title' => 'Your own n8n, on your own server. We set it up.',
    'lead' => 'Get a private VPS with self-hosted n8n installed, secured with HTTPS and ready to log in. Build unlimited workflows on hardware that is yours.',
    'cta_label' => 'See n8n plans', 'cta_href' => '#plans', 'sub' => 'From ₹899/mo + GST · Ready in 4–24 hours',
    'points' => ['n8n installed with Docker', 'HTTPS and login set up', 'Your data stays on your VPS', 'Same renewal price'],
    'img' => 'assets/img/agents-person.webp', 'alt' => 'Young man smiling and pointing at his laptop after an automation worked', 'pos' => '62% center',
    'chips' => [['Workflow ran', 'flow', 'left:0;top:80px', true], ['HTTPS active', 'lock', 'left:0;bottom:70px'], ['n8n ready', 'check', 'right:8px;top:320px']],
  ],
  'plans_eyebrow' => 'n8n VPS Plans', 'plans_title' => 'Pick the power for your workflows', 'plans_lead' => 'n8n recommends 2 vCPU and 4 GB RAM; every plan meets that.',
  'what' => ['eyebrow' => 'What is n8n?', 'title' => 'Workflow automation you can see', 'text' => 'n8n is a workflow automation tool with a visual editor. Connect apps, APIs and AI models, then let workflows run on schedules or triggers, all on your own server.',
    'facts' => [['Recommended', '2 vCPU · 4 GB', true], ['Disk after install', '~5–6 GB', false], ['Install method', 'Docker', false], ['Setup time', '4–24 hrs', false]]],
  'features_eyebrow' => 'Included', 'features_title' => 'Ready to automate on day one',
  'features' => [
    ['flow', 'n8n installed and running', 'We install n8n with Docker, set it to restart automatically and keep your data on a persistent volume.'],
    ['lock', 'HTTPS and secure login', 'Your n8n opens on your own domain or subdomain over HTTPS, with your owner account created at first login.'],
    ['key', 'Your keys, your data', 'Add your own API keys for OpenAI, Google, Slack or anything else. We never add ours and never read your workflows.'],
  ],
  'steps_title' => 'From order to first workflow',
  'steps' => [
    ['Order and pay', 'Choose Volt, Thunder or Titan. Tell us the domain or subdomain you want for n8n.'],
    ['We install n8n', 'Within 4 to 24 hours we set up the VPS, n8n, HTTPS and automatic restarts.'],
    ['Log in and build', 'Create your owner account, add your credentials and start your first workflow.'],
  ],
  'resp' => [
    ['flow', 'We install it once', 'A working n8n with HTTPS on your VPS, checked before we hand it over.'],
    ['terminal', 'You run it after that', 'Updates, workflows, credentials and server care are yours, with root access to do it.'],
    ['backup', 'Back up your workflows', 'Export workflows regularly and keep copies off the server; unmanaged VPS plans have no backups.'],
  ],
  'faq_title' => 'n8n VPS questions',
  'faq' => [
    ['Do you sell n8n?', 'No. n8n is independent software. You pay us for the server and the installation; EnergyHost is not affiliated with n8n.'],
    ['Who pays for AI or app usage inside workflows?', 'You do, directly to those providers, using your own API keys.'],
    ['Do you build workflows for me?', 'No. We install n8n and hand it over; building workflows is up to you.'],
    ['How long does setup take?', 'A minimum of 4 and a maximum of 24 hours after payment.'],
    ['Is it refundable?', 'VPS plans, including n8n VPS, are not refundable.'],
  ],
  'cta_title' => 'Automate everything. On your own server.',
];
require __DIR__ . '/includes/vps_page.php';
