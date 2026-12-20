<?php
require __DIR__ . '/includes/bootstrap.php';
page_head('AI Agent Hosting — n8n, Hermes and OpenClaw on your own VPS | EnergyHost', 'Your own VPS with n8n, Hermes Agent or OpenClaw installed for you, with HTTPS. Bring your own API key. From ₹899/month, ready in 4–24 hours.', 'agents');

hero([
  'eyebrow' => 'AI Agent Hosting · Installed for you',
  'title' => 'Your AI agent, running on your own server. We install it.',
  'lead' => 'Choose n8n, Hermes Agent or OpenClaw. You get a private VPS with root access, the agent set up with HTTPS, and your data stays yours. You add your own AI provider API key.',
  'cta_label' => 'Choose your agent', 'cta_href' => '#agents', 'sub' => 'From ₹899/mo + GST · Ready in 4–24 hours',
  'points' => ['Private VPS, not shared', 'Installed and tested for you', 'Bring your own API key', 'Same renewal price'],
  'img' => 'assets/img/agents-person.webp', 'alt' => 'Young man smiling and pointing at his laptop after an automation worked', 'pos' => '62% center',
  'chips' => [['n8n ready', 'flow', 'left:0;top:80px', true], ['Hermes online', 'robot', 'left:0;bottom:70px'], ['OpenClaw installed', 'chat', 'right:8px;top:330px']],
]);
?>

<section class="section" id="agents"><div class="wrap">
  <?php section_head('Pick your agent', 'Three agents. One simple price.', 'Every agent runs on the same Volt, Thunder and Titan plans, from ₹899/month.'); ?>
  <div class="grid grid-3">
    <?php foreach ([
      ['n8n', 'Workflow automation', 'Connect apps, APIs and AI models in a visual editor, then let workflows run on schedules or triggers.', 'n8n-hosting.php', 'flow', 'var(--mint)'],
      ['Hermes Agent', 'Open-source AI agent', 'An MIT-licensed agent from Nous Research that works with the model provider you choose.', 'hermes-hosting.php', 'robot', 'var(--lime)'],
      ['OpenClaw', 'Personal AI agent', 'An open-source assistant you talk to in your chat apps, isolated on its own server.', 'openclaw-hosting.php', 'chat', 'var(--lavender)'],
    ] as [$n, $k, $d, $h, $ic, $strip]): ?>
      <article class="plan">
        <div class="strip" style="background:<?= $strip ?>"></div>
        <div class="body">
          <span class="icon-box"><?= icon($ic, '#0F1A16', 24) ?></span>
          <h3 style="font-size:26px"><?= e($n) ?></h3>
          <p style="font-weight:600"><?= e($k) ?></p>
          <p class="desc" style="line-height:1.55"><?= e($d) ?></p>
          <p class="price" style="margin-top:auto"><b style="font-size:40px">₹899</b> <span>/month onwards</span></p>
          <a class="btn btn-ghost btn-block" href="<?= $h ?>#plans">See <?= e($n) ?> plans</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>

<?php
steps('How it works', 'From order to a working agent', [
  ['Pick agent and plan', 'Volt, Thunder or Titan. Same VPS specs for all three agents.'],
  ['We install it', 'Docker setup, HTTPS and login. Minimum 4 hours, maximum 24 hours after payment.'],
  ['Add your API key', 'Connect OpenAI, OpenRouter or any provider you use. Usage is billed by them, not us.'],
]);
dark_tiles('Why run agents on a VPS', 'Always on. Isolated. Yours.', 'A laptop sleeps, a shared host blocks long-running processes. A VPS keeps your agent working around the clock.', [
  ['clock', 'Runs 24/7', 'Your agent keeps working when your laptop is closed or offline.'],
  ['shield', 'Isolated from your computer', 'Agents act on their own server, not on your personal files.'],
  ['key', 'Root access', 'Full control to add tools, change settings or install more software.'],
  ['bolt', 'NVMe storage', 'Fast disks for databases, logs and workflow history.'],
  ['robot', 'Tested before hand-over', 'We check the agent starts and responds before we send your login.'],
  ['right', 'Same renewal price', 'Volt, Thunder and Titan renew at the price you signed up for.'],
]);
compare_table('Plans for every agent', ['volt', 'thunder', 'titan'], [
  'Price per month' => ['₹899', '₹1,099', '₹1,399'], 'vCore' => ['2', '3', '3'], 'RAM' => ['4 GB', '5 GB', '6 GB'],
  'NVMe storage' => ['80 GB', '100 GB', '120 GB'], 'Agent installed for you' => ['Yes', 'Yes', 'Yes'],
  'Setup time' => ['4–24 hours', '4–24 hours', '4–24 hours'], 'Refund' => ['No', 'No', 'No'],
], 1, 'Prices in INR, excluding 18% GST. n8n, Hermes Agent and OpenClaw are independent open projects; EnergyHost is not affiliated with them.');
faq('AI agent hosting questions', [
  ['Do you sell the agent software?', 'No. n8n, Hermes Agent and OpenClaw are independent projects. You pay us for the server and the installation.'],
  ['Who pays for the AI model?', 'You do, directly to your AI provider. You add your own API key; we never add ours.'],
  ['Can I switch agents later?', 'Yes. You have root access to install anything; contact us if you want a fresh install of another agent.'],
  ['How long does setup take?', 'A minimum of 4 and a maximum of 24 hours after payment.'],
  ['Are agent plans refundable?', 'No. Agent hosting runs on VPS plans, which are not refundable.'],
]);
page_foot(['title' => 'Put your AI agent to work today.', 'href' => '#agents', 'label' => 'Choose your agent']);
