<?php
/** Password reset with an emailed 6-digit code (no links in emails). */
require __DIR__ . '/includes/bootstrap.php';
$step = isset($_SESSION['reset_email']) ? 2 : 1; $err = null; $info = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = (string)($_POST['a'] ?? '');
    if ($a === 'restart') { unset($_SESSION['reset_email']); $step = 1; }
    elseif ($a === 'send') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email address.';
        else {
            $st = db() ? db()->prepare('SELECT id FROM customers WHERE email = ?') : null;
            $id = null; if ($st) { $st->execute([$email]); $id = $st->fetchColumn() ?: null; }
            if ($id) $err = otp_send($email, 'reset', (int)$id);
            if (!$err) { $_SESSION['reset_email'] = $email; $step = 2; $info = 'If an account exists for this email, we have sent a 6-digit code to it.'; }
        }
    } elseif ($a === 'reset' && $step === 2) {
        $email = $_SESSION['reset_email']; $p1 = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['password2'] ?? '');
        if (strlen($p1) < 8) $err = 'Password must be at least 8 characters.';
        elseif ($p1 !== $p2) $err = 'Passwords do not match.';
        elseif (!otp_check($email, 'reset', (string)($_POST['code'] ?? ''))) $err = 'That code is wrong or has expired. Please check the latest email or ask for a new code.';
        else {
            db()->prepare('UPDATE customers SET password_hash = ?, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE email = ?')->execute([password_hash($p1, PASSWORD_DEFAULT), $email]);
            db()->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
            unset($_SESSION['reset_email']);
            $rid = db()->prepare('SELECT id FROM customers WHERE email = ?'); $rid->execute([$email]); customer_log((int)$rid->fetchColumn(), 'password_reset', 'by email code');
            header('Location: login.php?reset=1'); exit;
        }
    }
}
page_head('Reset password | EnergyHost', 'Reset your EnergyHost password.');
?>
<section class="section-tight"><div class="wrap auth-wrap">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Reset password</p>
    <h1 class="auth-h"><?= $step === 1 ? 'We will email you a code.' : 'Enter the code and a new password.' ?></h1>
    <?php if ($info): ?><div class="notice"><?= e($info) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert" role="alert"><?= e($err) ?></div><?php endif; ?>
    <?php if ($step === 1): ?>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="a" value="send">
      <div class="field"><label for="email">Email on your account</label><input id="email" name="email" type="email" required autocomplete="email"></div>
      <button class="btn btn-lime btn-block" style="margin-top:20px" type="submit">Send code</button>
    </form>
    <?php else: ?>
    <p class="muted" style="margin-bottom:14px">Code sent to <b><?= e($_SESSION['reset_email']) ?></b>. It expires in 10 minutes. Our emails never contain links.</p>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="a" value="reset">
      <div class="form-grid" style="grid-template-columns:1fr">
        <div class="field"><label for="code">6-digit code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required></div>
        <div class="field"><label for="password">New password</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
        <div class="field"><label for="password2">Confirm new password</label><input id="password2" name="password2" type="password" minlength="8" autocomplete="new-password" required></div>
      </div>
      <button class="btn btn-lime btn-block" style="margin-top:20px" type="submit">Change password</button>
    </form>
    <form method="post" style="margin-top:12px;text-align:center"><?= csrf_field() ?><input type="hidden" name="a" value="restart"><button class="linkbtn" type="submit">Use a different email or send a new code</button></form>
    <?php endif; ?>
  </div>
</div></section>
<?php page_foot(); ?>