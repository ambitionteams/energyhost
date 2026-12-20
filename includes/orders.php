<?php
/** Orders, Razorpay and USDT helpers. Order state machine: pending → paid | awaiting_verification → paid | failed. */

const EH_INDIAN_STATES = ['Andaman and Nicobar Islands','Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chandigarh','Chhattisgarh','Dadra and Nagar Haveli and Daman and Diu','Delhi','Goa','Gujarat','Haryana','Himachal Pradesh','Jammu and Kashmir','Jharkhand','Karnataka','Kerala','Ladakh','Lakshadweep','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Puducherry','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Outside India'];

function new_order_no(): string { return 'EH' . date('ymd') . strtoupper(bin2hex(random_bytes(3))); }

/** Creates order + items from the current cart for a logged-in customer. Returns order_no. */
function create_order_from_cart(array $c, string $method): string {
    $pdo = db(); if (!$pdo) throw new RuntimeException('Database unavailable');
    $t = cart_totals($c['account_type'] === 'business', $method);
    $pdo->beginTransaction();
    try {
        $no = new_order_no();
        $st = $pdo->prepare('INSERT INTO orders (order_no, customer_id, status, payment_method, subtotal, discount, tax, total, tax_label, currency, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())');
        $st->execute([$no, $c['id'], 'pending', $method, $t['subtotal'], $t['discount'], $t['tax'], $t['total'], $t['tax_label'], 'INR']);
        $oid = (int)$pdo->lastInsertId();
        $st = $pdo->prepare('INSERT INTO order_items (order_id, item_type, product_key, description, cycle, years, domain, agent, amount, meta) VALUES (?,?,?,?,?,?,?,?,?,?)');
        foreach (cart() as $it) {
            $l = cart_line($it);
            $st->execute([$oid, $it['type'], $it['type'] === 'hosting' ? $it['key'] : $it['tld'], $l['title'], $it['cycle'] ?? null, $it['years'] ?? null,
                $it['type'] === 'domain' ? $it['key'] : ($it['domain'] ?: null), $it['agent'] ?? null, $l['amount'], json_encode(['action' => $it['action'] ?? null, 'note' => $l['note']])]);
        }
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return $no;
}

function load_order(string $no): ?array {
    $pdo = db(); if (!$pdo) return null;
    $st = $pdo->prepare('SELECT o.*, c.name, c.email, c.phone, c.account_type, c.gstin, c.company FROM orders o JOIN customers c ON c.id = o.customer_id WHERE o.order_no = ?');
    $st->execute([$no]); $o = $st->fetch(); if (!$o) return null;
    $st = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?'); $st->execute([$o['id']]); $o['items'] = $st->fetchAll();
    return $o;
}
/** An order belongs to the logged-in customer. */
function owns_order(?array $o): bool {
    $c = current_customer();
    return $o && $c && (int)$o['customer_id'] === (int)$c['id'];
}

// ---- Razorpay -------------------------------------------------------------
function razorpay_request(string $method, string $path, array $body = []): array {
    $ch = curl_init('https://api.razorpay.com/v1' . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_USERPWD => cfg('razorpay.key_id') . ':' . cfg('razorpay.key_secret'),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $body ? json_encode($body) : null]);
    $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $json = json_decode((string)$res, true) ?: [];
    if ($code < 200 || $code >= 300) throw new RuntimeException('Razorpay error ' . $code . ': ' . ($json['error']['description'] ?? 'unknown'));
    return $json;
}

/** Creates (once) the Razorpay order for our order and stores its id. Amount always from DB. */
function razorpay_order_for(array $o): string {
    if (!empty($o['gateway_order_id'])) return $o['gateway_order_id'];
    $rz = razorpay_request('POST', '/orders', ['amount' => (int)round($o['total'] * 100), 'currency' => 'INR', 'receipt' => $o['order_no'], 'notes' => ['order_no' => $o['order_no']]]);
    db()->prepare('UPDATE orders SET gateway_order_id = ? WHERE id = ? AND gateway_order_id IS NULL')->execute([$rz['id'], $o['id']]);
    return $rz['id'];
}

function razorpay_signature_ok(string $rzOrderId, string $paymentId, string $signature): bool {
    $expected = hash_hmac('sha256', $rzOrderId . '|' . $paymentId, (string)cfg('razorpay.key_secret'));
    return hash_equals($expected, $signature);
}

/** Idempotent: only a pending/awaiting order moves to paid; repeated calls do nothing. Returns true if this call marked it paid. */
function mark_paid(array $o, string $paymentRef): bool {
    $st = db()->prepare("UPDATE orders SET status = 'paid', payment_ref = ?, paid_at = NOW() WHERE id = ? AND status IN ('pending','awaiting_verification')");
    $st->execute([$paymentRef, $o['id']]);
    if ($st->rowCount() !== 1) return false;
    customer_log((int)$o['customer_id'], 'payment_received', $o['order_no'] . ' · ' . $o['payment_method'] . ' · Rs ' . number_format((float)$o['total'], 2));
    $lines = array_map(fn($i) => '• ' . $i['description'] . ($i['domain'] ? ' (' . $i['domain'] . ')' : ''), $o['items']);
    telegram_alert("✅ PAID " . $o['order_no'] . "\n" . $o['name'] . " · " . $o['phone'] . ($o['account_type'] === 'business' ? "\nBusiness: " . $o['company'] . " (" . $o['gstin'] . ")" : '') . "\nTotal: ₹" . number_format((float)$o['total'], 2) . " via " . $o['payment_method'] . "\n" . implode("\n", $lines) . "\n→ Provision now (hosting instant, VPS 4–24h).");
    send_order_email($o);
    return true;
}

/** Plain-text email with no links, domains written as name[.]com (founder rule). */
function send_order_email(array $o): void {
    $safe = fn($s) => str_replace('.', '[.]', (string)$s);
    $lines = array_map(fn($i) => '- ' . $i['description'] . ($i['domain'] ? ' (' . $safe($i['domain']) . ')' : ''), $o['items']);
    send_mail($o['email'], 'Order ' . $o['order_no'] . ' received', "Hello " . $o['name'] . ",\n\nWe have received your order " . $o['order_no'] . ". Following items are processed:\n\n" . implode("\n", $lines)
        . "\n\nTotal paid: Rs " . number_format((float)$o['total'], 2) . "\n\nHosting is set up right after payment. VPS and AI agent plans take 4 to 24 hours.\nYou can download your invoice from your account whenever you need it.");
}