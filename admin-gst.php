<?php
/** Founder-only GST approve/reject page, opened from the signed Telegram link. GET shows, POST acts (link previews cannot trigger it). */
require __DIR__ . '/includes/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
$cid = (int)($_REQUEST['c'] ?? 0); $exp = (int)($_REQUEST['e'] ?? 0); $sig = (string)($_REQUEST['s'] ?? '');
if (!$cid || !gst_admin_sig_ok($cid, $exp, $sig)) { http_response_code(403); exit('This link is invalid or has expired.'); }
$st = db()->prepare('SELECT * FROM customers WHERE id = ?'); $st->execute([$cid]); $c = $st->fetch();
if (!$c || $c['account_type'] !== 'business') { http_response_code(404); exit('Not found.'); }
$done = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = (string)($_POST['act'] ?? '');
    $note = trim((string)($_POST['note'] ?? ''));
    $legal = trim((string)($_POST['legal'] ?? '')) ?: null;
    if ($act === 'approve') { gst_set_status($cid, 'verified', 'Manual: approved' . ($note ? ' · ' . $note : ''), $legal); $done = 'Approved. The customer can now generate GST invoices.'; }
    elseif ($act === 'reject') { gst_set_status($cid, 'rejected', 'Manual: rejected' . ($note ? ' · ' . $note : ''), null); $done = 'Rejected. The customer will see a message to correct the GSTIN.'; }
    if ($done) {
        db()->prepare("UPDATE gst_checks SET status = 'done', updated_at = NOW() WHERE customer_id = ? AND status = 'queued'")->execute([$cid]);
        telegram_alert(($act === 'approve' ? '✅' : '❌') . ' GST ' . $act . 'd: ' . $c['company'] . ' · ' . $c['gstin']);
    }
    $st->execute([$cid]); $c = $st->fetch();
}
$d = gstin_decode((string)$c['gstin']);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>GST check · EnergyHost</title>
<style>body{font:16px/1.5 system-ui,sans-serif;margin:0;background:#F2F3EF;color:#0F1A16}main{max-width:560px;margin:24px auto;padding:0 16px}.card{background:#fff;border-radius:16px;padding:20px;margin-bottom:14px}dt{color:#5C6662;font-size:13px}dd{margin:0 0 10px;font-weight:600;word-break:break-word}button{font:inherit;font-weight:700;border:0;border-radius:999px;padding:12px 20px;cursor:pointer}.ok{background:#D5F26B}.no{background:#FCE7E1;color:#8A2E1A}input{font:inherit;width:100%;box-sizing:border-box;padding:10px;border:1px solid #ccc;border-radius:10px;margin:4px 0 12px}.msg{background:#E7F5D9;padding:12px;border-radius:12px;margin-bottom:14px}a{color:#0F1A16}</style></head><body><main>
<h1 style="font-size:24px">GST verification</h1>
<?php if ($done): ?><div class="msg"><?= e($done) ?></div><?php endif; ?>
<div class="card"><dl>
  <dt>Business name (typed by customer)</dt><dd><?= e($c['company']) ?></dd>
  <dt>GSTIN</dt><dd><?= e($c['gstin']) ?> · <?= e($d['state'] ?? '?') ?> · <?= e($d['entity_type'] ?? '?') ?></dd>
  <dt>Contact</dt><dd><?= e($c['name']) ?> · <?= e($c['phone']) ?> · <?= e($c['email']) ?></dd>
  <dt>Current status</dt><dd><?= e($c['gst_status']) ?><?= $c['gst_note'] ? ' — ' . e($c['gst_note']) : '' ?></dd>
  <?php if ($c['gst_legal_name']): ?><dt>Official legal name</dt><dd><?= e($c['gst_legal_name']) ?></dd><?php endif; ?>
</dl>
<p><a href="https://www.mastersindia.co/gst-number-search-by-name-and-pan/" target="_blank" rel="noopener">Open Masters India GST search →</a></p></div>
<form method="post" class="card">
  <input type="hidden" name="c" value="<?= $cid ?>"><input type="hidden" name="e" value="<?= $exp ?>"><input type="hidden" name="s" value="<?= e($sig) ?>">
  <label>Official legal name (optional, printed on invoice)<input name="legal" value="<?= e($c['gst_legal_name'] ?? '') ?>"></label>
  <label>Note (optional)<input name="note"></label>
  <button class="ok" name="act" value="approve">Approve — GSTIN is active and matches</button>
  <button class="no" name="act" value="reject" style="margin-top:10px">Reject</button>
</form></main></body></html>