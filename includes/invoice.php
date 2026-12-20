<?php
/**
 * Invoices — created ONLY when the customer clicks "Generate Invoice" (founder rule: never automatic, never emailed).
 * Business  → TAX INVOICE under JIXTECH PRIVATE LIMITED (GSTIN shown), series EHB/<FY>/0001.
 * Individual → INVOICE under EnergyHost (Jaipur address), series EHI/<FY>/0001.
 * The invoice is frozen as a JSON snapshot on first generation; later clicks re-print the same invoice.
 */
require_once __DIR__ . '/pdf.php';

const EH_INVOICE_HEADER_BUSINESS = ['JIXTECH PRIVATE LIMITED', 'GST : 10AAGCJ9699B1ZH', 'EnergyHost', 'Pahari, Ramkrishna Nagar, Patna, Bihar 800007'];
const EH_INVOICE_HEADER_PERSONAL = ['EnergyHost', 'Shri Ram nagar B, Shyam Nagar, Jaipur, Rajasthan, India - 302012'];
const EH_SUPPLIER_STATE_CODE = '10';   // Bihar (JIXTECH GSTIN)

function fy_label(string $date): string {
    $t = strtotime($date); $y = (int)date('Y', $t); $m = (int)date('n', $t);
    $start = $m >= 4 ? $y : $y - 1;
    return sprintf('%02d-%02d', $start % 100, ($start + 1) % 100);
}

function amount_in_words(float $amt): string {
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $two = function (int $n) use ($ones, $tens) { return $n < 20 ? $ones[$n] : trim($tens[intdiv($n, 10)] . ' ' . $ones[$n % 10]); };
    $three = function (int $n) use ($two, $ones) { $h = intdiv($n, 100); $r = $n % 100; return trim(($h ? $ones[$h] . ' Hundred' : '') . ($r ? ' ' . $two($r) : '')); };
    $rs = (int)floor($amt); $ps = (int)round(($amt - $rs) * 100);
    if ($ps === 100) { $rs++; $ps = 0; }
    $parts = []; $n = $rs;
    foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand']] as [$div, $name]) { $q = intdiv($n, $div); if ($q) { $parts[] = ($q > 99 ? $three($q) : $two($q)) . ' ' . $name; } $n %= $div; }
    if ($n) $parts[] = $three($n);
    $w = 'Rupees ' . ($parts ? implode(' ', $parts) : 'Zero');
    if ($ps) $w .= ' and ' . $two($ps) . ' Paise';
    return $w . ' Only';
}

function load_invoice(int $orderId): ?array {
    $st = db()->prepare('SELECT * FROM invoices WHERE order_id = ?'); $st->execute([$orderId]);
    $r = $st->fetch(); if (!$r) return null;
    $r['data'] = json_decode($r['snapshot'], true) ?: [];
    return $r;
}

/** Returns [invoice|null, error|null]. Creates the invoice on first call. */
function invoice_for_order(array $o, array $c): array {
    if ($o['status'] !== 'paid') return [null, 'An invoice is available once the payment is confirmed.'];
    if (needs_address($c)) return [null, 'Please add your billing address first.'];
    if ($existing = load_invoice((int)$o['id'])) return [$existing, null];
    $business = $c['account_type'] === 'business';
    if ($business && $c['gst_status'] !== 'verified') return [null, 'Your GST invoice will be available as soon as your GSTIN is verified. We usually verify within one business day.'];

    $series = $business ? 'B' : 'I';
    $date = $o['paid_at'] ?: date('Y-m-d H:i:s');
    $fy = fy_label($date);
    $taxable = round((float)$o['subtotal'] - (float)$o['discount'], 2);
    $tax = (float)$o['tax'];
    $split = [];
    if ($tax <= 0) {
        $split = [];
    } elseif ($business) {
        $intra = substr((string)$c['gstin'], 0, 2) === EH_SUPPLIER_STATE_CODE;
        $split = $intra ? [['CGST @ 9%', round($tax / 2, 2)], ['SGST @ 9%', round($tax - round($tax / 2, 2), 2)]] : [['IGST @ 18%', $tax]];
    } else {
        $split = [[(string)$o['tax_label'], $tax]];
    }
    $items = [];
    foreach ($o['items'] as $i) {
        $items[] = ['desc' => $i['description'] . ($i['domain'] ? ' - ' . $i['domain'] : '') . ($i['cycle'] ? ' (' . $i['cycle'] . ')' : ($i['years'] ? ' (' . $i['years'] . ' yr)' : '')),
                    'sac' => $i['item_type'] === 'domain' ? (string)cfg('sac_domain', '998315') : (string)cfg('sac_hosting', '998315'),
                    'amount' => (float)$i['amount']];
    }
    $pos = $business ? (gstin_decode($c['gstin'])['state'] ?? $c['state']) . ' (' . substr($c['gstin'], 0, 2) . ')' : (string)$c['state'];
    $snap = [
        'type' => $business ? 'business' : 'personal',
        'date' => date('d M Y', strtotime($date)),
        'order_no' => $o['order_no'],
        'payment' => (['usdt' => 'USDT', 'manual' => 'UPI QR'][$o['payment_method']] ?? 'Razorpay') . ($o['payment_ref'] ? ' · ' . preg_replace('/^[a-z0-9]+:/', '', $o['payment_ref']) : ''),
        'bill_to' => array_values(array_filter([
            $business ? ($c['gst_legal_name'] ?: $c['company']) : $c['name'],
            $business ? 'GSTIN: ' . $c['gstin'] : null,
            $business ? 'Attn: ' . $c['name'] : null,
            $c['address'], trim($c['city'] . ', ' . $c['state'] . ' ' . $c['pincode'], ', '), $c['country'],
            $c['email'] . ' · ' . $c['phone'],
        ])),
        'place_of_supply' => $pos,
        'items' => $items,
        'subtotal' => (float)$o['subtotal'], 'discount' => (float)$o['discount'], 'taxable' => $taxable,
        'tax_lines' => $split, 'total' => (float)$o['total'],
        'words' => amount_in_words((float)$o['total']),
    ];

    $pdo = db();
    for ($try = 0; $try < 3; $try++) {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT COALESCE(MAX(seq),0) FROM invoices WHERE series = ? AND fy = ? FOR UPDATE'); $st->execute([$series, $fy]);
            $seq = (int)$st->fetchColumn() + 1;
            $no = 'EH' . $series . '/' . $fy . '/' . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
            $snap['invoice_no'] = $no;
            $pdo->prepare('INSERT INTO invoices (invoice_no, series, fy, seq, order_id, customer_id, snapshot, created_at) VALUES (?,?,?,?,?,?,?,NOW())')
                ->execute([$no, $series, $fy, $seq, $o['id'], $c['id'], json_encode($snap, JSON_UNESCAPED_UNICODE)]);
            $pdo->commit();
            return [load_invoice((int)$o['id']), null];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($existing = load_invoice((int)$o['id'])) return [$existing, null];   // double click race
            error_log('Invoice create failed: ' . $e->getMessage());
        }
    }
    return [null, 'We could not create the invoice right now. Please try again.'];
}

function money(float $v): string { return ($v < 0 ? '- ' : '') . 'Rs. ' . number_format(abs($v), 2); }

function invoice_pdf(array $inv): string {
    $d = $inv['data']; $biz = $d['type'] === 'business';
    $p = new MiniPdf(); $L = 18; $R = 192; $W = $R - $L;
    $ink = [0.06, 0.1, 0.09]; $muted = [0.36, 0.4, 0.38];

    // Header band
    $p->rect(0, 0, 210, 6, [0.84, 0.95, 0.42]);
    $hdr = $biz ? EH_INVOICE_HEADER_BUSINESS : EH_INVOICE_HEADER_PERSONAL;
    $y = 22;
    foreach ($hdr as $k => $line) {
        foreach ($p->wrap($line, 92, $k === 0 ? 15 : 9.5, $k === 0) as $ln) { $p->text($L, $y, $ln, $k === 0 ? 15 : 9.5, $k === 0, 'L', 0, $k === 0 ? $ink : $muted); $y += $k === 0 ? 6.5 : 5; }
    }
    $p->text($L, 22, ($biz && $d['tax_lines']) ? 'TAX INVOICE' : 'INVOICE', 18, true, 'R', $W);
    $meta = [['Invoice No', $inv['invoice_no']], ['Invoice Date', $d['date']], ['Order No', $d['order_no']]];
    $my = 30;
    foreach ($meta as [$k, $v]) { $p->text(120, $my, $k, 9, false, 'L', 0, $muted); $p->text(150, $my, $v, 9, true, 'R', $R - 150); $my += 5; }

    $y = max($y, $my) + 6;
    $p->line($L, $y, $R, $y, 0.3);
    $y += 8;
    $p->text($L, $y, 'BILL TO', 8.5, true, 'L', 0, $muted);
    if ($biz) $p->text(120, $y, 'PLACE OF SUPPLY', 8.5, true, 'L', 0, $muted);
    $y += 5.5;
    $by = $y;
    foreach ($d['bill_to'] as $k => $line) { foreach ($p->wrap($line, 95, 9.5, $k === 0) as $ln) { $p->text($L, $by, $ln, 9.5, $k === 0); $by += 5; } }
    if ($biz) $p->text(120, $y, $d['place_of_supply'], 9.5, true);
    $y = $by + 6;

    // Items table
    $p->rect($L, $y, $W, 8, [0.95, 0.95, 0.93]);
    $p->text($L + 3, $y + 5.4, 'Description', 9, true);
    $p->text(150, $y + 5.4, 'Amount', 9, true, 'R', $R - 3 - 150);
    $y += 8;
    foreach ($d['items'] as $it) {
        $lines = $p->wrap($it['desc'], 108, 9.5);
        $ty = $y + 5.6;
        foreach ($lines as $ln) { $p->text($L + 3, $ty, $ln, 9.5); $ty += 4.8; }
        $p->text(150, $y + 5.6, money($it['amount']), 9.5, false, 'R', $R - 3 - 150);
        $y = $ty + 2; $p->line($L, $y, $R, $y);
    }

    // Totals
    $y += 6;
    $rows = [['Subtotal', $d['subtotal']]];
    if ($d['discount'] > 0) $rows[] = ['Discount (free domain)', -$d['discount']];
    if ($biz && $d['tax_lines']) $rows[] = ['Taxable value', $d['taxable']];
    foreach ($d['tax_lines'] as [$lbl, $amt]) $rows[] = [$lbl, $amt];
    foreach ($rows as [$k, $v]) { $p->text(118, $y, $k, 9.5, false, 'L', 0, $muted); $p->text(150, $y, money($v), 9.5, false, 'R', $R - 3 - 150); $y += 6; }
    $p->rect(114, $y - 3, $R - 114, 10, [0.06, 0.1, 0.09]);
    $p->text(118, $y + 3.6, 'Total', 11, true, 'L', 0, [1, 1, 1]);
    $p->text(150, $y + 3.6, money($d['total']), 11, true, 'R', $R - 3 - 150, [0.84, 0.95, 0.42]);
    $y += 16;
    foreach ($p->wrap('Amount in words: ' . $d['words'], $W, 9) as $ln) { $p->text($L, $y, $ln, 9, false, 'L', 0, $muted); $y += 5; }
    $p->text($L, $y, 'Payment: ' . $d['payment'], 9, false, 'L', 0, $muted);

    $p->line($L, 272, $R, 272);
    $p->text($L, 279, 'This is a computer-generated invoice and does not need a signature.', 8.5, false, 'L', 0, $muted);
    $p->text($L, 284, 'Questions about this invoice: ' . cfg('company.email', 'support@energyhost.in'), 8.5, false, 'L', 0, $muted);
    return $p->output($inv['invoice_no']);
}