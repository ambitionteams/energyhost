<?php
require __DIR__ . '/includes/bootstrap.php';
$P = [
  'self' => 'hermes-hosting.php', 'agent' => 'hermes', 'active' => 'agents',
  'meta_title' => 'Hermes Agent VPS Hosting — installed for you | EnergyHost',
  'meta_desc' => 'Run Hermes Agent by Nous Research on your own VPS, installed by us. Bring your own model API key. From ₹899/month, ready in 4–24 hours.',
  'hero' => [
    'eyebrow' => 'Hermes Agent VPS · Installed for you',
    'title' => 'Hermes Agent, always on, on a server that is yours.',
    'lead' => 'We install the open-source Hermes Agent on a private VPS and connect it to the model provider you choose. You keep the keys, the data and the control.',
    'cta_label' => 'See Hermes plans', 'cta_href' => '#plans', 'sub' => 'From ₹899/mo + GST · Ready in 4–24 hours',
    'points' => ['Hermes Agent installed', 'Use OpenRouter or any compatible API', 'No GPU needed', 'Same renewal price'],
    'img' => 'assets/img/vps-woman.webp', 'alt' => 'Young developer with glasses smiling at her laptop', 'pos' => '30% center', 'flip' => true,
    'chips' => [['Agent online', 'robot', 'right:0;top:70px', true], ['Your API key', 'key', 'right:0;top:210px'], ['Running 24/7', 'clock', 'right:0;bottom:60px']],
  ],
  'plans_eyebrow' => 'Hermes Agent VPS Plans', 'plans_title' => 'Pick the room your agent needs', 'plans_lead' => 'Hermes Agent needs about 1 GB RAM at minimum and 2–4 GB recommended; every plan covers that.',
  'what' => ['eyebrow' => 'What is Hermes Agent?', 'title' => 'An open-source AI agent from Nous Research', 'text' => 'Hermes Agent is an MIT-licensed AI agent that runs on Linux and talks to the model provider you choose. Running it on your own VPS keeps it online around the clock.',
    'facts' => [['Licence', 'MIT', true], ['RAM', '2–4 GB recommended', false], ['GPU', 'Not needed', false], ['Setup time', '4–24 hrs', false]]],
  'features_eyebrow' => 'Included', 'features_title' => 'Your agent, ready to work',
  'features' => [
    ['robot', 'Installed from the official project', 'We install Hermes Agent from its official repository and confirm it starts and responds.'],
    ['key', 'Bring your own model', 'Connect OpenRouter, Nous Portal or any OpenAI-compatible endpoint with your own key.'],
    ['clock', 'Always on', 'Your agent keeps running on the VPS when your laptop is closed.'],
  ],
  'steps_title' => 'From order to first task',
  'steps' => [
    ['Order and pay', 'Choose Volt, Thunder or Titan.'],
    ['We install Hermes', 'Within 4 to 24 hours we set up the VPS and Hermes Agent and check it runs.'],
    ['Add your key and go', 'Log in, add your model provider key and give your agent its first task.'],
  ],
  'resp' => [
    ['robot', 'We install it once', 'A working Hermes Agent on your VPS, checked before we hand it over.'],
    ['key', 'Your keys stay yours', 'Model usage is billed by your provider. We never add our keys or see your conversations.'],
    ['terminal', 'You run it after that', 'Updates, settings and server care are yours, with full root access.'],
  ],
  'faq_title' => 'Hermes Agent VPS questions',
  'faq' => [
    ['Is EnergyHost part of Nous Research?', 'No. Hermes Agent is an independent open-source project; we provide the server and installation.'],
    ['Do I need a GPU?', 'No. Hermes Agent uses a hosted model through your API key, so a regular VPS is enough.'],
    ['Who pays for the AI model?', 'You do, directly to your model provider.'],
    ['How long does setup take?', 'A minimum of 4 and a maximum of 24 hours after payment.'],
    ['Is it refundable?', 'VPS plans, including Hermes Agent VPS, are not refundable.'],
  ],
  'cta_title' => 'Your agent. Your server. Always on.',
];
require __DIR__ . '/includes/vps_page.php';
