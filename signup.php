<?php
require __DIR__ . '/includes/bootstrap.php';
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
if (current_customer()) { header('Location: ' . $next); exit; }
$errors = []; $v = ['account_type' => 'personal'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = array_intersect_key($_POST, array_flip(['account_type', 'name', 'email', 'phone', 'company', 'gstin']));
    if (!empty($_POST['website'])) { http_response_code(400); exit; }          // honeypot
    [$id, $errors] = auth_register($_POST);
    if ($id) { header('Location: ' . $next); exit; }
}
$biz = ($v['account_type'] ?? '') === 'business';
page_head('Create your account | EnergyHost', 'Create your EnergyHost account in one step.');
?>
<section class="section-tight"><div class="wrap auth-wrap">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">Create account</p>
    <h1 class="auth-h">One step, then you are in.</h1>
    <?php if ($errors): ?><div class="alert" role="alert"><ul style="margin:0 0 0 18px"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="radio-cards" style="margin-bottom:18px">
        <label><input type="radio" name="account_type" value="personal"<?= $biz ? '' : ' checked' ?>><span><b>Individual</b><br><small class="muted">For yourself</small></span></label>
        <label><input type="radio" name="account_type" value="business"<?= $biz ? ' checked' : '' ?>><span><b>Business</b><br><small class="muted">GST invoice · valid GSTIN needed</small></span></label>
      </div>
      <div class="form-grid">
        <div class="field" style="grid-column:1/-1"><label for="name">Full name</label><input id="name" name="name" required autocomplete="name" value="<?= e($v['name'] ?? '') ?>"></div>
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="email" value="<?= e($v['email'] ?? '') ?>"></div>
        <div class="field"><label for="phone">Mobile number</label><input id="phone" name="phone" type="tel" required autocomplete="tel" inputmode="tel" value="<?= e($v['phone'] ?? '') ?>"></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"><small>At least 8 characters</small></div>
        <div class="field"><label for="password2">Confirm password</label><input id="password2" name="password2" type="password" required minlength="8" autocomplete="new-password"></div>
      </div>
      <div id="biz-fields" class="form-grid" style="margin-top:16px"<?= $biz ? '' : ' hidden' ?>>
        <div class="field"><label for="company">Business name</label><input id="company" name="company" autocomplete="organization" value="<?= e($v['company'] ?? '') ?>"><small>As on your GST certificate</small></div>
        <div class="field"><label for="gstin">GSTIN</label><input id="gstin" name="gstin" maxlength="15" autocapitalize="characters" spellcheck="false" value="<?= e($v['gstin'] ?? '') ?>"><small>15 characters, e.g. 08ABCDE1234F1Z5</small></div>
      </div>
      <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Create account</button>
      <p class="muted" style="margin-top:14px;font-size:14px;text-align:center">Already have an account? <a href="login.php?next=<?= e(urlencode($next)) ?>">Log in</a></p>
    </form>
  </div>
</div></section>
<?php page_foot(); ?>