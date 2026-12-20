<?php
require __DIR__ . '/includes/bootstrap.php';
$q = trim((string)($_GET['q'] ?? ''));
$parsed = $q !== '' ? parse_domain_query($q) : null;
page_head(($parsed ? $parsed[0] . '.' . $parsed[1] . ' — ' : '') . 'Domain search | EnergyHost', 'Check domain availability and prices.', 'domains');

$results = []; $exact = null; $suggest = [];
if ($parsed) {
    [$label, $tld] = $parsed;
    $exact = $label . '.' . $tld;
    $check = [$exact];
    foreach (EH_POPULAR_TLDS as $t) if ($t !== $tld) $check[] = $label . '.' . $t;
    foreach (domain_suggestions($label) as $s) $check[] = $s . '.' . $tld;
    $check = array_values(array_unique($check));
    // Only check names we can actually sell (plus the exact search).
    $checkable = array_filter($check, function ($d) use ($exact) {
        $t = substr($d, strpos($d, '.') + 1);
        return $d === $exact || domain_price_inr($t) !== null;
    });
    $status = domain_check_many($checkable);
    foreach ($checkable as $d) {
        $t = substr($d, strpos($d, '.') + 1);
        $results[$d] = ['tld' => $t, 'status' => $status[$d] ?? 'unknown', 'price' => domain_price_inr($t), 'renew' => domain_price_inr($t, 'renew'), 'manual' => eh_domain_registrar($t) === 'manual'];
    }
}
$inCart = array_column(array_filter(cart(), fn($i) => $i['type'] === 'domain'), 'key');

function domain_action_html(string $d, array $r, array $inCart, bool $big = false): string {
    if (in_array($d, $inCart, true)) return '<a class="btn btn-dark" href="cart.php">In cart ✓</a>';
    if ($r['manual']) return '<a class="btn btn-ghost" href="contact.php?subject=' . urlencode('.ai domain: ' . $d) . '">Request</a>';
    if ($r['status'] === 'taken') return '<a class="btn btn-ghost" href="domain-transfer.php?d=' . urlencode($d) . '">Own it? Transfer</a>';
    if ($r['status'] === 'premium') return '<a class="btn btn-ghost" href="contact.php?subject=' . urlencode('Premium domain: ' . $d) . '">Get a quote</a>';
    if ($r['status'] === 'unknown') return '<a class="btn btn-ghost" href="domain-search.php?q=' . urlencode($d) . '">Check again</a>';
    if ($r['price'] === null) return '<a class="btn btn-ghost" href="contact.php?subject=' . urlencode('Domain quote: ' . $d) . '">Get a quote</a>';
    return '<form method="post" action="cart.php" style="margin:0">' . csrf_field() . '<input type="hidden" name="action" value="add_domain"><input type="hidden" name="domain" value="' . e($d) . '"><input type="hidden" name="back" value="' . e($_SERVER['REQUEST_URI'] ?? '') . '"><button class="btn ' . ($big ? 'btn-lime' : 'btn-ghost') . '" type="submit">Add to cart</button></form>';
}
function status_html(array $r): string {
    if ($r['manual']) return '<span class="status unk">On request</span>';
    return ['available' => '<span class="status ok">Available</span>', 'taken' => '<span class="status no">Taken</span>', 'premium' => '<span class="status unk">Premium name</span>', 'unknown' => '<span class="status unk">Could not check</span>'][$r['status']] ?? '';
}
?>
<section class="section-tight"><div class="wrap"><div class="panel" style="padding:24px 28px">
  <form class="dsearch" action="domain-search.php" method="get" role="search">
    <label for="q" class="sr-only">Domain name</label>
    <input id="q" name="q" type="text" value="<?= e($q) ?>" placeholder="Search for your domain" required>
    <button class="btn btn-dark" type="submit">Search</button>
  </form>
</div></div></section>

<section class="section-tight"><div class="wrap">
<?php if ($q !== '' && !$parsed): ?>
  <div class="alert">That does not look like a valid domain name. Use letters, numbers and hyphens, for example <b>myshop.in</b>.</div>
<?php elseif ($parsed): $r = $results[$exact]; ?>
  <div class="result-layout">
    <div class="result-main">
      <div class="exact <?= $r['status'] === 'available' ? 'ok' : ($r['status'] === 'taken' ? 'no' : '') ?>">
        <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between">
          <div>
            <?= status_html($r) ?>
            <p class="name" style="margin-top:10px"><?= e($exact) ?></p>
            <?php if ($r['status'] === 'taken'): ?><p class="muted" style="margin-top:6px">This name is already registered. Try one of the options below.</p><?php endif; ?>
          </div>
          <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap">
            <?php if ($r['price'] !== null && $r['status'] === 'available'): ?>
              <div style="text-align:right"><b style="font-size:28px;font-family:var(--display)"><?= inr($r['price']) ?></b><span class="muted">/yr</span><br><small class="muted">Renews at <?= inr((float)$r['renew']) ?>/yr</small></div>
            <?php endif; ?>
            <?= domain_action_html($exact, $r, $inCart, true) ?>
          </div>
        </div>
      </div>

      <h2 style="font-size:22px;margin-top:12px">More extensions for “<?= e($parsed[0]) ?>”</h2>
      <div class="dlist">
        <?php foreach ($results as $d => $rr): if ($d === $exact || strpos($d, $parsed[0] . '.') !== 0) continue; ?>
          <div class="drow">
            <span class="dn"><?= e($d) ?></span>
            <?= status_html($rr) ?>
            <span class="pr"><?php if ($rr['price'] !== null && $rr['status'] === 'available'): ?><b><?= inr($rr['price']) ?></b>/yr<small>Renews <?= inr((float)$rr['renew']) ?></small><?php endif; ?></span>
            <?= domain_action_html($d, $rr, $inCart) ?>
          </div>
        <?php endforeach; ?>
      </div>

      <h2 style="font-size:22px;margin-top:12px">Suggested for you</h2>
      <div class="dlist">
        <?php foreach ($results as $d => $rr): if (strpos($d, $parsed[0] . '.') === 0) continue; ?>
          <div class="drow">
            <span class="dn"><?= e($d) ?></span>
            <?= status_html($rr) ?>
            <span class="pr"><?php if ($rr['price'] !== null && $rr['status'] === 'available'): ?><b><?= inr($rr['price']) ?></b>/yr<small>Renews <?= inr((float)$rr['renew']) ?></small><?php endif; ?></span>
            <?= domain_action_html($d, $rr, $inCart) ?>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="fineprint">Availability is checked live and confirmed with the registry at registration. Prices are per year, excluding GST.</p>
    </div>

    <aside class="result-side">
      <div class="mini-cart">
        <h3>Your cart</h3>
        <?php $items = cart(); if (!$items): ?>
          <p class="muted" style="margin:12px 0">No items yet. Add a domain to get started.</p>
        <?php else: ?>
          <ul><?php foreach ($items as $it): $l = cart_line($it); ?><li><span><?= e($l['title']) ?></span><b><?= inr($l['amount']) ?></b></li><?php endforeach; ?></ul>
          <a class="btn btn-lime btn-block" href="cart.php">Checkout</a>
        <?php endif; ?>
      </div>
      <div class="mini-cart" style="margin-top:14px;background:var(--forest);color:var(--bg)">
        <h3>Need a website too?</h3>
        <p style="color:var(--muted-dark);margin:8px 0 14px;font-size:14px">Shared hosting from ₹39/month, renews at the same price.</p>
        <a class="btn btn-lime btn-block" href="shared-hosting.php#plans">Add hosting</a>
      </div>
    </aside>
  </div>
<?php else: ?>
  <div class="panel center" style="padding:48px"><h2>Search for a domain</h2><p class="lead" style="margin-top:10px">Type a name above to check availability and prices.</p></div>
<?php endif; ?>
</div></section>
<?php page_foot(['title' => 'Name found? Put a website on it.', 'href' => 'shared-hosting.php#plans', 'label' => 'Hosting from ₹39']); ?>