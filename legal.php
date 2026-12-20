<?php
require __DIR__ . '/includes/bootstrap.php';
$mail = cfg('company.email');
$docs = [
  'refund' => ['Refund Policy', [
    ['Hosting', 'Shared Hosting (Spark, Boost, Power) and Cloud Hosting (Charge, Surge, Turbo) can be refunded if you ask within 7 days of the first purchase. Renewals are not refundable.'],
    ['Not refundable', 'Domain registrations, renewals and transfers, VPS plans (Volt, Thunder, Titan) and AI agent VPS plans (n8n, Hermes Agent, OpenClaw) are not refundable once the order is placed.'],
    ['Free domain', 'If a Turbo yearly plan with a free domain is refunded, the standard first-year price of that domain is deducted from the refund.'],
    ['How to ask', 'Email ' . $mail . ' from the address on your account with your order number. Approved refunds go back to the original payment method within 7 to 10 working days.'],
  ]],
  'terms' => ['Terms of Service', [
    ['Who we are', 'EnergyHost provides web hosting, cloud hosting, VPS and domain services. By creating an account or ordering a service you agree to these terms.'],
    ['Pricing and renewal', 'Prices are in INR and exclude GST unless stated. Plans renew at the price shown on the plan card. The Spark lifetime price applies to the first 1,000 Spark customers while the plan renews without a break.'],
    ['Billing', 'Services are billed in advance, monthly or yearly. If a renewal is not paid, the service may be suspended and later terminated, and its data deleted.'],
    ['Fair use', 'Unlimited and unmetered features are subject to fair use so that one account does not degrade service for others.'],
    ['Unmanaged VPS', 'VPS and AI agent plans are unmanaged. We install the selected agent once; you are responsible for the operating system, software, updates, security and backups after hand-over.'],
    ['Third-party software', 'n8n, Hermes Agent, OpenClaw and other software are independent projects with their own licences. We do not sell these licences, and you must follow their terms.'],
    ['Your keys and data', 'You provide your own API keys for AI providers and pay those providers directly. You own your data.'],
    ['Acceptable use', 'You must follow our Acceptable Use Policy. We may suspend services used for abuse, illegal content or attacks.'],
    ['Liability', 'Services are provided on a reasonable-efforts basis. Keep your own backups. Our total liability is limited to the fees paid for the affected service in the previous three months.'],
  ]],
  'privacy' => ['Privacy Policy', [
    ['What we collect', 'Your name, email, phone number, billing address, business details and GSTIN (for business accounts), order history and payment references. Passwords are stored only as secure hashes. For security, we keep a log of account activity (such as logins and orders) with the IP address and browser used. We do not store card or UPI details; payments are processed by Razorpay.'],
    ['Why', 'To provide and bill your services, register domains in your name, meet tax and legal obligations (including record-keeping for VPS customers), prevent fraud and answer support requests.'],
    ['Sharing', 'With domain registrars and registries (for domain registration), payment processors, and authorities when required by law. For business accounts, the GSTIN is checked against public GST records. We do not sell your data.'],
    ['Retention', 'We keep account and billing records for as long as the law requires, then delete or anonymise them.'],
    ['Your rights', 'You can ask to access, correct or delete your personal data by emailing ' . $mail . '.'],
    ['Emails from us', 'Our emails never contain links. Verification and password reset use 6-digit codes only. If an email asks you to click a link, it is not from us.'],
  ]],
  'aup' => ['Acceptable Use Policy', [
    ['Not allowed', 'Spam or bulk unsolicited email, phishing, malware, hacking or scanning other systems, DDoS tools, illegal content, content that infringes copyright, and anything that violates Indian law.'],
    ['Mining and abuse', 'Cryptocurrency mining and workloads that harm the network or other customers are not allowed on shared or cloud plans.'],
    ['AI agents', 'Agents you run are your responsibility. Do not use them to send spam, scrape sites against their terms or act on systems without permission.'],
    ['Enforcement', 'We may suspend a service immediately to stop abuse, and will tell you why.'],
  ]],
];
$p = (string)($_GET['p'] ?? 'terms'); if (!isset($docs[$p])) $p = 'terms';
[$title, $sections] = $docs[$p];
page_head($title . ' | EnergyHost', $title . ' for EnergyHost services.');
?>
<section class="section-tight"><div class="wrap" style="max-width:860px">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Legal</p>
    <h1 style="font-size:clamp(32px,4vw,46px);margin:16px 0 6px"><?= e($title) ?></h1>
    <p class="muted">Last updated <?= date('j F Y') ?> · Draft pending legal review</p>
    <?php foreach ($sections as [$h, $txt]): ?><h2 style="font-size:21px;margin:28px 0 8px;letter-spacing:-.01em"><?= e($h) ?></h2><p style="line-height:1.7;color:#3D4642"><?= e($txt) ?></p><?php endforeach; ?>
    <p style="margin-top:28px" class="muted">Questions: <?= e($mail) ?></p>
  </div>
</div></section>
<?php page_foot(); ?>