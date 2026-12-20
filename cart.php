<?php
require __DIR__ . '/includes/bootstrap.php';

// ---- Actions -------------------------------------------------------------
if (isset($_GET['add'])) {                       // hosting from plan cards (GET link, no side effects beyond session cart)
    cart_add_hosting((string)$_GET['add'], (string)($_GET['cycle'] ?? 'monthly'), (string)($_GET['agent'] ?? ''));
    header('Location: cart.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = (string)($_POST['action'] ?? '');
    $ok = true;
    if ($a === 'add_domain') {
        $ok = cart_add_domain((string)($_POST['domain'] ?? ''), (string)($_POST['mode'] ?? 'register'));
        if (!$ok) $_SESSION['flash'] = 'Sorry, we cannot add that domain online. Please contact us for a quote.';
        $back = (string)($_POST['back'] ?? '');
        if ($ok && $back !== '' && str_starts_with($back, '/') && !str_starts_with($back, '//')) { header('Location: ' . $back); exit; }
    } elseif ($a === 'update') {
        cart_update((string)$_POST['id'], array_intersect_key($_POST, array_flip(['cycle', 'years', 'domain_mode', 'domain'])));
    } elseif ($a === 'remove') {
        cart_remove((string)$_POST['id']);
    }
    header('Location: cart.php'); exit;
}

page_head('Your cart | EnergyHost', 'Review your EnergyHost order.');
$items = cart(); $t = cart_totals();
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?>
<section class="section-tight"><div class="wrap">
  <h1 style="font-size:clamp(32px,4vw,46px);margin:24px 0 20px">Your cart</h1>
  <?php if ($flash): ?><div class="alert" style="margin-bottom:16px"><?= e($flash) ?></div><?php endif; ?>
  <?php if (!$items): ?>
    <div class="panel center" style="padding:56px 24px">
      <h2>Your cart is empty</h2>
      <p class="lead" style="margin:10px 0 24px">Pick a hosting plan or search for a domain to get started.</p>
      <div class="hero-ctas" style="justify-content:center"><a class="btn btn-lime" href="shared-hosting.php#plans">Hosting from ₹39</a><a class="btn btn-outline" href="domains.php">Search domains</a></div>
    </div>
  <?php else: ?>
  <div class="cart-layout">
    <div class="cart-items">
      <?php foreach ($items as $it): $l = cart_line($it); ?>
        <div class="cart-item">
          <div class="info"><b><?= e($l['title']) ?></b><small><?= e($l['note']) ?></small>
            <?php if (!$l['refundable']): ?><small style="color:#8A2E1A">Not refundable</small><?php endif; ?>
          </div>
          <form method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= e($it['id']) ?>">
            <?php if ($it['type'] === 'hosting'): ?>
              <label class="sr-only" for="c<?= e($it['id']) ?>">Billing</label>
              <select id="c<?= e($it['id']) ?>" name="cycle" data-autosubmit><option value="monthly"<?= $it['cycle'] === 'monthly' ? ' selected' : '' ?>>Monthly</option><option value="yearly"<?= $it['cycle'] === 'yearly' ? ' selected' : '' ?>>Yearly</option></select>
            <?php else: ?>
              <label class="sr-only" for="y<?= e($it['id']) ?>">Years</label>
              <select id="y<?= e($it['id']) ?>" name="years" data-autosubmit><?php for ($y = 1; $y <= 5; $y++): ?><option value="<?= $y ?>"<?= (int)$it['years'] === $y ? ' selected' : '' ?>><?= $y ?> year<?= $y > 1 ? 's' : '' ?></option><?php endfor; ?></select>
            <?php endif; ?>
            <noscript><button class="btn btn-ghost" type="submit">Update</button></noscript>
          </form>
          <span class="amt"><?= inr($l['amount']) ?></span>
          <form method="post" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= e($it['id']) ?>"><button class="link-btn" type="submit">Remove</button></form>

          <?php if ($it['type'] === 'hosting' && plan($it['key'])['group'] !== 'vps'): ?>
          <form method="post" style="flex-basis:100%;display:flex;flex-wrap:wrap;gap:10px;align-items:center;border-top:1px solid var(--line);padding-top:14px;margin:0">
            <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= e($it['id']) ?>"><input type="hidden" name="domain_mode" value="own">
            <label for="d<?= e($it['id']) ?>" style="font-size:14px;font-weight:600">Domain for this plan</label>
            <input id="d<?= e($it['id']) ?>" name="domain" value="<?= e($it['domain']) ?>" placeholder="yourdomain.com" style="flex:1 1 220px;min-height:44px;border:1px solid var(--line-2);border-radius:12px;padding:0 12px">
            <button class="btn btn-ghost" type="submit" style="min-height:44px;padding:8px 18px">Save</button>
            <a href="domains.php" style="font-size:14px">Need a new domain?</a>
          </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <a href="domains.php" style="font-weight:600">+ Add a domain</a>
    </div>
    <aside class="cart-summary">
      <h2 style="font-size:24px;margin-bottom:14px">Order summary</h2>
      <div class="sum-row"><span>Subtotal</span><b><?= inr($t['subtotal']) ?></b></div>
      <?php if ($t['discount'] > 0): ?><div class="sum-row"><span>Free domain (Turbo yearly)</span><b>−<?= inr($t['discount']) ?></b></div><?php endif; ?>
      <div class="sum-row"><span>GST / fees</span><span class="muted">calculated at checkout</span></div>
      <div class="sum-row total"><span>Total before tax</span><span><?= inr($t['subtotal'] - $t['discount']) ?></span></div>
      <a class="btn btn-lime btn-block" style="margin-top:18px" href="checkout.php">Continue to checkout</a>
      <p class="fineprint">Renewal prices are the same as today's monthly or yearly rates. Shared and Cloud hosting: 7-day refund. Domains and VPS: not refundable.</p>
    </aside>
  </div>
  <?php endif; ?>
</div></section>
<?php page_foot(['title' => 'Questions before you pay? Ask us in live chat.', 'href' => 'contact.php', 'label' => 'Contact us']); ?>