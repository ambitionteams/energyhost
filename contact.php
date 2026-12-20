<?php
require __DIR__ . '/includes/bootstrap.php';
$sent = false; $err = null;
$subject = (string)($_GET['subject'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string)$_POST['name']); $email = trim((string)$_POST['email']); $msg = trim((string)$_POST['message']); $subject = trim((string)$_POST['subject']);
    if (!empty($_POST['website'])) { $sent = true; }                       // honeypot
    elseif (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($msg) < 5) { $err = 'Please fill in your name, a valid email and a message.'; }
    elseif (($_SESSION['last_contact'] ?? 0) > time() - 60) { $err = 'Please wait a minute before sending another message.'; }
    else {
        $_SESSION['last_contact'] = time();
        if ($pdo = db()) {
            try { $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (?,?,?,?,NOW())')->execute([$name, $email, mb_substr($subject, 0, 200), mb_substr($msg, 0, 5000)]); } catch (Throwable $t) { error_log($t->getMessage()); }
        }
        telegram_alert("✉️ Contact: " . $name . " <" . $email . ">\n" . $subject . "\n\n" . mb_substr($msg, 0, 1500));
        $sent = true;
    }
}
page_head('Contact EnergyHost', 'Talk to EnergyHost about hosting, domains and AI agent VPS.');
?>
<section class="section-tight"><div class="wrap split" style="gap:20px;margin-top:4px">
  <div class="panel-forest">
    <p class="eyebrow eyebrow-dark">Contact</p>
    <h1 style="font-size:clamp(34px,4.6vw,54px);line-height:1.05;margin:18px 0 14px">We are here to help.</h1>
    <p class="lead" style="color:var(--muted-dark)">Questions about a plan, a domain quote, an .ai domain or moving your site? Send us a message and we will reply by email.</p>
    <div class="stack" style="margin-top:28px">
      <div class="row-tile"><span class="ic"><?= icon('mail') ?></span><div><h3>Email</h3><p><a href="mailto:<?= e(cfg('company.email')) ?>" style="color:var(--lime)"><?= e(cfg('company.email')) ?></a></p></div></div>
      <div class="row-tile"><span class="ic"><?= icon('chat') ?></span><div><h3>Live chat</h3><p>The fastest way to get help. Open the chat at the bottom right of any page.</p></div></div>
    </div>
  </div>
  <div class="panel">
    <?php if ($sent): ?>
      <span class="status ok">Message sent</span>
      <h2 style="font-size:30px;margin:14px 0 8px">Thanks, we have your message.</h2>
      <p class="lead">We will reply to your email. Our emails never contain links.</p>
    <?php else: ?>
      <h2 style="font-size:30px;margin-bottom:18px">Send a message</h2>
      <?php if ($err): ?><div class="alert" style="margin-bottom:16px"><?= e($err) ?></div><?php endif; ?>
      <form method="post" class="form-grid" style="grid-template-columns:1fr">
        <?= csrf_field() ?>
        <div class="field"><label for="name">Name</label><input id="name" name="name" required autocomplete="name"></div>
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="email"></div>
        <div class="field"><label for="subject">Subject</label><input id="subject" name="subject" value="<?= e($subject) ?>"></div>
        <div class="field"><label for="message">Message</label><textarea id="message" name="message" rows="6" required></textarea></div>
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
        <button class="btn btn-lime" type="submit">Send message</button>
      </form>
    <?php endif; ?>
  </div>
</div></section>
<?php page_foot(); ?>