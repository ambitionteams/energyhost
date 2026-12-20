<?php
/** Billing address — asked right after payment; required before the customer can continue. */
require __DIR__ . '/includes/bootstrap.php';
$c = require_login();
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? null);
$business = $c['account_type'] === 'business';
$gstState = $business ? (gstin_decode((string)$c['gstin'])['state'] ?? null) : null;
$errors = []; $v = $c;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = fn($k) => trim((string)($_POST[$k] ?? ''));
    $v = ['address' => $f('address'), 'city' => $f('city'), 'state' => $gstState ?: $f('state'), 'pincode' => $f('pincode'), 'country' => $f('country') ?: 'India'];
    if (mb_strlen($v['address']) < 5) $errors[] = 'Please enter your street address.';
    if ($v['city'] === '') $errors[] = 'Please enter your city.';
    if ($v['state'] === '' || (!$gstState && !in_array($v['state'], EH_INDIAN_STATES, true))) $errors[] = 'Please choose your state.';
    if ($v['state'] !== 'Outside India' && !preg_match('/^[1-9][0-9]{5}$/', $v['pincode'])) $errors[] = 'Please enter a valid 6-digit PIN code.';
    if ($v['state'] === 'Outside India' && $v['pincode'] === '') $errors[] = 'Please enter your postal code.';
    if (!$errors) {
        db()->prepare('UPDATE customers SET address = ?, city = ?, state = ?, pincode = ?, country = ? WHERE id = ?')
            ->execute([mb_substr($v['address'], 0, 255), mb_substr($v['city'], 0, 100), $v['state'], mb_substr($v['pincode'], 0, 12), mb_substr($v['country'], 0, 80), $c['id']]);
        customer_log((int)$c['id'], 'billing_address_saved', $v['city'] . ', ' . $v['state']);
        header('Location: ' . $next); exit;
    }
}
page_head('Billing address | EnergyHost', 'Add your billing address.');
?>
<section class="section-tight"><div class="wrap auth-wrap" style="max-width:680px">
  <div class="panel" style="margin-top:24px">
    <p class="eyebrow">One last step</p>
    <h1 class="auth-h">Your billing address</h1>
    <p class="muted" style="margin-bottom:16px">This appears on your invoice<?= $business ? ' and must match your GST registration state' : '' ?>.</p>
    <?php if ($errors): ?><div class="alert" role="alert"><ul style="margin:0 0 0 18px"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="form-grid">
        <div class="field" style="grid-column:1/-1"><label for="address">Address</label><input id="address" name="address" required autocomplete="street-address" value="<?= e($v['address'] ?? '') ?>"></div>
        <div class="field"><label for="city">City</label><input id="city" name="city" required autocomplete="address-level2" value="<?= e($v['city'] ?? '') ?>"></div>
        <div class="field"><label for="state">State</label>
          <?php if ($gstState): ?><input id="state" value="<?= e($gstState) ?>" readonly><small>From your GSTIN</small>
          <?php else: ?><select id="state" name="state" required><option value="">Select</option><?php foreach (EH_INDIAN_STATES as $s): ?><option<?= ($v['state'] ?? '') === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select><?php endif; ?>
        </div>
        <div class="field"><label for="pincode">PIN code</label><input id="pincode" name="pincode" inputmode="numeric" autocomplete="postal-code" value="<?= e($v['pincode'] ?? '') ?>"></div>
        <div class="field"><label for="country">Country</label><input id="country" name="country" autocomplete="country-name" value="<?= e($v['country'] ?? 'India') ?>"></div>
      </div>
      <button class="btn btn-lime btn-block" style="margin-top:22px" type="submit">Save and continue</button>
    </form>
  </div>
</div></section>
<?php page_foot(); ?>