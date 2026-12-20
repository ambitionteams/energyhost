<?php
/** Email verification with a 6-digit code (no links). */
require __DIR__ . '/includes/bootstrap.php';
$c = require_login();
if ($c['email_verified_at']) { header('Location: account.php'); exit; }
$err = null; $info = null; $sent = !empty($_SESSION['verify_sent']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['a'] ?? '') === 'send') {
        $err = otp_send($c['email'], 'verify', (int)$c['id']);
        if (!$err) { $_SESSION['verify_sent'] = 1; $sent = true; $info = 'We have sent a 6-digit code to ' . $c['email'] . '.'; }
    } elseif (otp_check($c['email'], 'verify', (string)($_POST['code'] ?? ''))) {
        db()->prepare('UPDATE customers SET email_verified_at = NOW() WHERE id = ?')->execute([$c['id']]);
        unset($_SESSION['verify_sent']);
        customer_log((int)$c['id'], 'email_verified');
        $_SESSION['acct_flash'] = 'Thank you, your email is verified.';
        header('Location: account.php'); exit;
    } else { $err = 'That code is wrong or has expired. Please try again or send a new code.'; }
}
page_head('Verify your email | EnergyHost', 'Verify your email address.');
?>
<section class="section-tight"><div class="wrap auth-wrap">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Verify email</p>
    <h1 class="auth-h">Confirm <?= e($c['email']) ?></h1>
    <p class="muted" style="margin-bottom:16px">We will email you a 6-digit code. Our emails never contain links.</p>
    <?php if ($info): ?><div class="notice"><?= e($info) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert" role="alert"><?= e($err) ?></div><?php endif; ?>
    <?php if ($sent): ?>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="a" value="check">
      <div class="field"><label for="code">6-digit code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></div>
      <button class="btn btn-lime btn-block" style="margin-top:18px" type="submit">Verify</button>
    </form>
    <?php endif; ?>
    <form method="post" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="a" value="send"><button class="<?= $sent ? 'linkbtn' : 'btn btn-lime btn-block' ?>" type="submit"><?= $sent ? 'Send a new code' : 'Send code' ?></button></form>
  </div>
</div></section>
<?php page_foot(); ?>