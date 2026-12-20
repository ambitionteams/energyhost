<?php
require __DIR__ . '/includes/bootstrap.php';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
if (current_customer()) { header('Location: ' . $next); exit; }
$err = null; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim((string)($_POST['email'] ?? ''));
    $err = auth_login($email, (string)($_POST['password'] ?? ''));
    if (!$err) { header('Location: ' . $next); exit; }
}
page_head('Log in | EnergyHost', 'Log in to your EnergyHost account.');
?>
<section class="section-tight"><div class="wrap auth-wrap">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Log in</p>
    <h1 class="auth-h">Welcome back.</h1>
    <?php if (!empty($_GET['reset'])): ?><div class="notice">Your password has been changed. Please log in.</div><?php endif; ?>
    <?php if ($err): ?><div class="alert" role="alert"><?= e($err) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="form-grid" style="grid-template-columns:1fr">
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="email" value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
      </div>
      <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Log in</button>
      <p class="muted" style="margin-top:14px;font-size:14px;text-align:center"><a href="forgot.php">Forgot password?</a> · New here? <a href="signup.php?next=<?= e(urlencode($next)) ?>">Create an account</a></p>
    </form>
  </div>
</div></section>
<?php page_foot(); ?>