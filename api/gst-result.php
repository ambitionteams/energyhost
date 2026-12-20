<?php
/**
 * n8n posts one lookup result. Signed POST, raw JSON body:
 * {"id":12,"gstin":"10AAGCJ9699B1ZH","found":true,"status":"Active","legal_name":"...","trade_name":"...","address":"..."}
 * Headers: X-EH-Time (unix) and X-EH-Sign = HMAC-SHA256(n8n.secret, time . "\n" . body).
 */
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$body = (string)file_get_contents('php://input');
if (strlen($body) > 20000 || !n8n_request_ok($body)) { http_response_code(401); echo json_encode(['error' => 'unauthorized']); exit; }
$r = json_decode($body, true);
if (!is_array($r) || empty($r['id'])) { http_response_code(400); echo json_encode(['error' => 'bad_request']); exit; }
echo json_encode(['result' => gst_apply_result((int)$r['id'], $r)]);