<?php
require __DIR__ . '/includes/bootstrap.php';
$P = [
  'self' => 'openclaw-hosting.php', 'agent' => 'openclaw', 'active' => 'agents',
  'meta_title' => 'OpenClaw VPS Hosting — installed for you | EnergyHost',
  'meta_desc' => 'Run OpenClaw, the open-source personal AI agent, on your own VPS, installed by us. Bring your own model key. From ₹899/month, ready in 4–24 hours.',
  'hero' => [
    'eyebrow' => 'OpenClaw VPS · Installed for you',
    'title' => 'OpenClaw on its own server, so your agent never sleeps.',
    'lead' => 'We install OpenClaw on a private VPS, isolated from your personal computer. Connect your chat apps and model key, and your assistant keeps working 24/7.',
    'cta_label' => 'See OpenClaw plans', 'cta_href' => '#plans', 'sub' => 'From ₹899/mo + GST · Ready in 4–24 hours',
    'points' => ['OpenClaw installed', 'Isolated from your laptop', 'Bring your own model key', 'Same renewal price'],
    'img' => 'assets/img/cloud-man.webp', 'alt' => 'Smiling young professional standing beside his laptop', 'pos' => '62% center',
    'chips' => [['Assistant online', 'chat', 'left:0;top:80px', true], ['Isolated server', 'shield', 'left:0;bottom:70px'], ['Your API key', 'key', 'right:8px;top:330px']],
  ],
  'plans_eyebrow' => 'OpenClaw VPS Plans', 'plans_title' => 'Pick the power for your assistant', 'plans_lead' => 'Thunder or Titan suit heavier skills and browser automation.',
  'what' => ['eyebrow' => 'What is OpenClaw?', 'title' => 'A personal AI agent you talk to in chat apps', 'text' => 'OpenClaw is an MIT-licensed, open-source agent that reads messages from the chat apps you connect and takes actions with tools and skills. Running it on a separate VPS keeps it away from your personal files.',
    'facts' => [['Licence', 'MIT', true], ['Runs', '24/7 on your VPS', false], ['Model', 'Your own key', false], ['Setup time', '4–24 hrs', false]]],
  'features_eyebrow' => 'Included', 'features_title' => 'Safer by design',
  'features' => [
    ['shield', 'Isolated from your computer', 'The agent runs on its own server, so it never has access to the files on your laptop.'],
    ['robot', 'Installed from the official project', 'We install OpenClaw from its official repository with a pinned, tested version.'],
    ['key', 'Bring your own model', 'Use the model provider you prefer with your own API key.'],
  ],
  'steps_title' => 'From order to first message',
  'steps' => [
    ['Order and pay', 'Choose Volt, Thunder or Titan.'],
    ['We install OpenClaw', 'Within 4 to 24 hours we set up the VPS and OpenClaw and check it runs.'],
    ['Connect and chat', 'Add your model key, link your chat apps and send your first message.'],
  ],
  'resp' => [
    ['robot', 'We install it once', 'A working OpenClaw on your VPS, checked before we hand it over.'],
    ['shield', 'You choose the skills', 'Community skills run with the agent\'s permissions. Review each one before you enable it.'],
    ['terminal', 'You run it after that', 'Updates, settings and server care are yours, with full root access.'],
  ],
  'faq_title' => 'OpenClaw VPS questions',
  'faq' => [
    ['Is EnergyHost affiliated with OpenClaw?', 'No. OpenClaw is an independent open-source project; we provide the server and installation.'],
    ['Are community skills safe?', 'Treat them like any software you install: review the code first and enable only what you trust.'],
    ['Who pays for the AI model?', 'You do, directly to your model provider.'],
    ['How long does setup take?', 'A minimum of 4 and a maximum of 24 hours after payment.'],
    ['Is it refundable?', 'VPS plans, including OpenClaw VPS, are not refundable.'],
  ],
  'cta_title' => 'Your assistant, on its own server.',
];
require __DIR__ . '/includes/vps_page.php';
