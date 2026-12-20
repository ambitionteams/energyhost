<?php
/** n8n pulls queued GST checks. Signed GET: X-EH-Time + X-EH-Sign = HMAC-SHA256(n8n.secret, time . "\n"). Only GSTINs leave the server. */
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
if (!n8n_request_ok('')) { http_response_code(401); echo json_encode(['error' => 'unauthorized']); exit; }
$rows = db()->query("SELECT id, gstin FROM gst_checks WHERE status = 'queued' ORDER BY id LIMIT 5")->fetchAll();
echo json_encode(['checks' => array_map(fn($r) => ['id' => (int)$r['id'], 'gstin' => $r['gstin']], $rows)]);