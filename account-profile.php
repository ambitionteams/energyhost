<?php
require __DIR__ . '/includes/bootstrap.php';
$c = require_login();
$errors = []; $ok = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = (string)($_POST['a'] ?? '');
    $f = fn($k) => trim((string)($_POST[$k] ?? ''));
    if ($a === 'details') {
        $name = $f('name'); $phone = clean_phone($f('phone'));
        if (mb_strlen($name) < 2) $errors[] = 'Please enter your full name.';
        if (!preg_match('/^\+?[0-9]{10,15}$/', $phone)) $errors[] = 'Please enter a valid mobile number.';
        $addr = ['address' => $f('address'), 'city' => $f('city'), 'pincode' => $f('pincode'), 'country' => $f('country') ?: 'India'];
        $state = $c['account_type'] === 'business' ? (gstin_decode((string)$c['gstin'])['state'] ?? $c['state']) : $f('state');
        if (!needs_address($c)) {
            if (mb_strlen($addr['address']) < 5 || $addr['city'] === '' || $state === '') $errors[] = 'Please keep your full billing address.';
            if ($state !== 'Outside India' && !preg_match('/^[1-9][0-9]{5}$/', $addr['pincode'])) $errors[] = 'Please enter a valid 6-digit PIN code.';
        }
        if (!$errors) {
            if (needs_address($c)) db()->prepare('UPDATE customers SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone, $c['id']]);
            else db()->prepare('UPDATE customers SET name = ?, phone = ?, address = ?, city = ?, state = ?, pincode = ?, country = ? WHERE id = ?')
                ->execute([$name, $phone, $addr['address'], $addr['city'], $state, $addr['pincode'], $addr['country'], $c['id']]);
            $ok = 'Your details are saved.'; customer_log((int)$c['id'], 'profile_updated');
        }
    } elseif ($a === 'password') {
        if (!password_verify((string)($_POST['current'] ?? ''), (string)$c['password_hash'])) $errors[] = 'Your current password is incorrect.';
        elseif (strlen((string)($_POST['password'] ?? '')) < 8) $errors[] = 'New password must be at least 8 characters.';
        elseif (($_POST['password'] ?? '') !== ($_POST['password2'] ?? '')) $errors[] = 'New passwords do not match.';
        else { db()->prepare('UPDATE customers SET password_hash = ? WHERE id = ?')->execute([password_hash((string)($_POST['password'] ?? ''), PASSWORD_DEFAULT), $c['id']]); session_regenerate_id(true); $ok = 'Your password is changed.'; customer_log((int)$c['id'], 'password_changed'); }
    } elseif ($a === 'gstin' && $c['account_type'] === 'business' && $c['gst_status'] === 'rejected') {
        $g = strtoupper(preg_replace('/\s+/', '', $f('gstin'))); $co = $f('company');
        [$valid, $why] = gstin_validate($g);
        if ($co === '') $errors[] = 'Please enter your business name.';
        if (!$valid) $errors[] = 'GSTIN: ' . $why;
        if (!$errors) {
            db()->prepare("UPDATE customers SET gstin = ?, company = ?, state = ?, gst_status = 'pending', gst_note = NULL, gst_legal_name = NULL WHERE id = ?")
                ->execute([$g, $co, gstin_decode($g)['state'] ?? $c['state'], $c['id']]);
            gst_queue_check((int)$c['id']);
            $ok = 'Thank you. We are verifying your new GSTIN.'; customer_log((int)$c['id'], 'gstin_resubmitted', $g);
        }
    }
    $c = current_customer(true);
}
page_head('Profile | EnergyHost', 'Your EnergyHost profile.');
?>
<section class="section-tight"><div class="wrap">
  <div class="acct-head"><div><p class="eyebrow">My account</p><h1 class="auth-h">Profile & password</h1></div><?= account_nav('account-profile.php') ?></div>
  <?php if ($ok): ?><div class="notice" role="status"><?= e($ok) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="alert" role="alert"><ul style="margin:0 0 0 18px"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="grid grid-2" style="margin-top:18px;align-items:start">
    <div class="panel" style="padding:28px">
      <h2 style="font-size:22px;margin-bottom:14px">Your details</h2>
      <form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="a" value="details">
        <div class="form-grid">
          <div class="field"><label for="name">Full name</label><input id="name" name="name" value="<?= e($c['name']) ?>" autocomplete="name"></div>
          <div class="field"><label for="phone">Mobile</label><input id="phone" name="phone" value="<?= e($c['phone']) ?>" autocomplete="tel"></div>
          <div class="field" style="grid-column:1/-1"><label>Email</label><input value="<?= e($c['email']) ?>" readonly><small><?= $c['email_verified_at'] ? 'Verified' : 'Not verified yet' ?> · contact us to change your email</small></div>
          <?php if (!needs_address($c)): ?>
          <div class="field" style="grid-column:1/-1"><label for="address">Address</label><input id="address" name="address" value="<?= e($c['address']) ?>" autocomplete="street-address"></div>
          <div class="field"><label for="city">City</label><input id="city" name="city" value="<?= e($c['city']) ?>"></div>
          <div class="field"><label for="state">State</label>
            <?php if ($c['account_type'] === 'business'): ?><input id="state" value="<?= e($c['state']) ?>" readonly>
            <?php else: ?><select id="state" name="state"><?php foreach (EH_INDIAN_STATES as $s): ?><option<?= $c['state'] === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?php endif; ?></div>
          <div class="field"><label for="pincode">PIN code</label><input id="pincode" name="pincode" value="<?= e($c['pincode']) ?>" inputmode="numeric"></div>
          <div class="field"><label for="country">Country</label><input id="country" name="country" value="<?= e($c['country']) ?>"></div>
          <?php endif; ?>
        </div>
        <button class="btn btn-dark" style="margin-top:18px" type="submit">Save details</button>
      </form>
    </div>
    <div class="stack">
      <?php if ($c['account_type'] === 'business'): ?>
      <div class="panel" style="padding:28px">
        <h2 style="font-size:22px;margin-bottom:14px">Business & GST</h2>
        <div class="dlist" style="border:1px solid var(--line)">
          <div class="drow"><span class="dn">Business</span><b><?= e($c['company']) ?></b></div>
          <div class="drow"><span class="dn">GSTIN</span><b><?= e($c['gstin']) ?></b></div>
          <div class="drow"><span class="dn">Status</span><b><span class="status <?= $c['gst_status'] === 'verified' ? 'ok' : ($c['gst_status'] === 'rejected' ? 'no' : 'unk') ?>"><?= e(gst_status_label($c['gst_status'])) ?></span></b></div>
        </div>
        <?php if ($c['gst_status'] === 'rejected'): ?>
        <form method="post" style="margin-top:16px" novalidate><?= csrf_field() ?><input type="hidden" name="a" value="gstin">
          <div class="form-grid">
            <div class="field"><label for="company">Business name</label><input id="company" name="company" value="<?= e($c['company']) ?>"></div>
            <div class="field"><label for="gstin">GSTIN</label><input id="gstin" name="gstin" maxlength="15" value="<?= e($c['gstin']) ?>" autocapitalize="characters"></div>
          </div>
          <button class="btn btn-dark" style="margin-top:14px" type="submit">Submit for verification</button>
        </form>
        <?php else: ?><p class="muted" style="margin-top:12px;font-size:14px">To change your GSTIN, please contact us.</p><?php endif; ?>
      </div>
      <?php endif; ?>
      <div class="panel" style="padding:28px">
        <h2 style="font-size:22px;margin-bottom:14px">Change password</h2>
        <form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="a" value="password">
          <div class="form-grid" style="grid-template-columns:1fr">
            <div class="field"><label for="current">Current password</label><input id="current" name="current" type="password" autocomplete="current-password"></div>
            <div class="field"><label for="np">New password</label><input id="np" name="password" type="password" minlength="8" autocomplete="new-password"></div>
            <div class="field"><label for="np2">Confirm new password</label><input id="np2" name="password2" type="password" minlength="8" autocomplete="new-password"></div>
          </div>
          <button class="btn btn-dark" style="margin-top:18px" type="submit">Change password</button>
        </form>
      </div>
    </div>
  </div>
</div></section>
<?php page_foot(); ?>