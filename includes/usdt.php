<?php
/**
 * USDT payments — fully automatic (no human): live rate, 2-decimal amount frozen per order,
 * and on-chain verification of the customer's transaction hash.
 *  TRC20: TronGrid walletsolidity (only returns confirmed transactions).  BEP20: public BSC RPC, 12+ confirmations.
 * Checks: success, USDT contract, sent to OUR address, amount >= order amount, sent after the order was created,
 * hash never used before (UNIQUE payment_ref). No GST on USDT (founder decision).
 */
const EH_USDT_TRC20_CONTRACT = 'a614f803b6fd780986a42c78ec9c7f77e6ded13c';   // TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t
const EH_USDT_BEP20_CONTRACT = '55d398326f99059ff775485246999027b3197955';   // 0x55d3…7955 (18 decimals)
const EH_TRANSFER_TOPIC = 'ddf252ad1be2c89b69c2b068fc378daa952ba7f163c4a11628f55a4df523b3ef';

function http_json(string $url, ?array $post = null, int $timeout = 10): ?array {
    $ch = curl_init($url);
    $opt = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json']];
    if ($post !== null) { $opt[CURLOPT_POST] = true; $opt[CURLOPT_POSTFIELDS] = json_encode($post); }
    curl_setopt_array($ch, $opt);
    $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if (!is_string($body) || $code < 200 || $code >= 300) return null;
    $j = json_decode($body, true);
    return is_array($j) ? $j : null;
}

/** Live ₹ per USDT (CoinGecko), cached 1 hour; falls back to config. */
function usdt_rate(): float {
    $fallback = (float)cfg('usdt.inr_rate', 88);
    $f = (function_exists('domain_cache_dir') ? domain_cache_dir() : sys_get_temp_dir()) . '/usdt_inr.json';
    if (is_file($f) && filemtime($f) > time() - 3600) { $r = (float)@file_get_contents($f); if ($r > 0) return $r; }
    $j = http_json('https://api.coingecko.com/api/v3/simple/price?ids=tether&vs_currencies=inr', null, 6);
    $r = (float)($j['tether']['inr'] ?? 0);
    if ($r < 60 || $r > 200) return $fallback;          // sanity guard
    @file_put_contents($f, (string)$r, LOCK_EX);
    return $r;
}

/** USDT amount for an order (2 decimals), frozen on first view so it never changes for that order. */
function usdt_amount(array $o): string {
    if (!empty($o['usdt_amount']) && (float)$o['usdt_amount'] > 0) return number_format((float)$o['usdt_amount'], 2, '.', '');
    $amt = ceil((float)$o['total'] / usdt_rate() * 100) / 100;
    db()->prepare('UPDATE orders SET usdt_amount = ? WHERE id = ? AND usdt_amount IS NULL')->execute([$amt, $o['id']]);
    $st = db()->prepare('SELECT usdt_amount FROM orders WHERE id = ?'); $st->execute([$o['id']]);
    return number_format((float)$st->fetchColumn(), 2, '.', '');
}

function tron_addr_hex(string $b58): ?string {
    $alpha = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
    $bytes = [0];                                            // big-endian base-256 digits, no bcmath/gmp needed
    for ($i = 0; $i < strlen($b58); $i++) {
        $carry = strpos($alpha, $b58[$i]); if ($carry === false) return null;
        for ($j = count($bytes) - 1; $j >= 0; $j--) { $carry += $bytes[$j] * 58; $bytes[$j] = $carry & 0xff; $carry >>= 8; }
        while ($carry > 0) { array_unshift($bytes, $carry & 0xff); $carry >>= 8; }
    }
    $hex = ''; foreach ($bytes as $b) $hex .= sprintf('%02x', $b);
    $hex = str_pad(ltrim($hex, '0'), 50, '0', STR_PAD_LEFT);   // 25 bytes: 41 + 20-byte address + 4-byte checksum
    if (substr($hex, 0, 2) !== '41') return null;
    return substr($hex, 2, 40);
}

/** Token amount from a hex log value. Float is precise enough for comparing to 2 decimals. */
function token_amount(string $hex, int $decimals): float {
    $hex = ltrim(strtolower(preg_replace('/^0x/', '', $hex)), '0');
    return $hex === '' ? 0.0 : (float)hexdec($hex) / (10 ** $decimals);
}

/**
 * Verifies a USDT transfer for an order. Returns [status, message]:
 *  'ok' (paid), 'pending' (not confirmed yet — try again later), 'invalid' (reject).
 */
function usdt_verify(array $o, string $net, string $tx): array {
    $need = (float)usdt_amount($o);
    $since = strtotime((string)$o['created_at']) - 600;
    $got = 0.0; $when = null;

    if ($net === 'trc20') {
        $ours = tron_addr_hex((string)cfg('usdt.trc20_address', ''));
        if (!$ours) return ['pending', 'Payment address not configured.'];
        $info = http_json('https://api.trongrid.io/walletsolidity/gettransactioninfobyid', ['value' => strtolower($tx)]);
        if ($info === null) return ['pending', 'Blockchain is not reachable right now. We will keep checking.'];
        if (!$info) {
            $raw = http_json('https://api.trongrid.io/wallet/gettransactioninfobyid', ['value' => strtolower($tx)]);
            return $raw ? ['pending', 'Your transaction is waiting for network confirmation.'] : ['pending', 'We cannot see this transaction on the network yet.'];
        }
        if (($info['receipt']['result'] ?? '') !== 'SUCCESS') return ['invalid', 'This transaction failed on the network.'];
        $when = (int)(($info['blockTimeStamp'] ?? 0) / 1000);
        foreach ($info['log'] ?? [] as $lg) {
            if (strtolower($lg['address'] ?? '') !== EH_USDT_TRC20_CONTRACT) continue;
            if (strtolower($lg['topics'][0] ?? '') !== EH_TRANSFER_TOPIC) continue;
            if (substr(strtolower($lg['topics'][2] ?? ''), -40) !== $ours) continue;
            $got += token_amount($lg['data'] ?? '0', 6);
        }
    } else {
        $ours = strtolower(substr(preg_replace('/^0x/i', '', (string)cfg('usdt.bep20_address', '')), -40));
        if (strlen($ours) !== 40) return ['pending', 'Payment address not configured.'];
        $rpc = 'https://bsc-dataseed.binance.org/';
        $rc = http_json($rpc, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'eth_getTransactionReceipt', 'params' => [strtolower($tx)]]);
        if ($rc === null) return ['pending', 'Blockchain is not reachable right now. We will keep checking.'];
        $r = $rc['result'] ?? null;
        if (!$r) return ['pending', 'We cannot see this transaction on the network yet.'];
        if (($r['status'] ?? '') !== '0x1') return ['invalid', 'This transaction failed on the network.'];
        $head = http_json($rpc, ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'eth_blockNumber', 'params' => []]);
        $conf = $head ? hexdec($head['result'] ?? '0x0') - hexdec($r['blockNumber']) : 0;
        if ($conf < 12) return ['pending', 'Your transaction is waiting for network confirmation.'];
        $blk = http_json($rpc, ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'eth_getBlockByNumber', 'params' => [$r['blockNumber'], false]]);
        $when = $blk ? hexdec($blk['result']['timestamp'] ?? '0x0') : null;
        foreach ($r['logs'] ?? [] as $lg) {
            if (strtolower(substr($lg['address'] ?? '', -40)) !== EH_USDT_BEP20_CONTRACT) continue;
            if (strtolower(preg_replace('/^0x/', '', $lg['topics'][0] ?? '')) !== EH_TRANSFER_TOPIC) continue;
            if (substr(strtolower($lg['topics'][2] ?? ''), -40) !== $ours) continue;
            $got += token_amount($lg['data'] ?? '0', 18);
        }
    }
    if ($got <= 0) return ['invalid', 'This transaction did not send USDT to our address.'];
    if ($when !== null && $when > 0 && $when < $since) return ['invalid', 'This transaction was made before your order was placed.'];
    if ($got + 0.005 < $need) return ['invalid', 'Amount received (' . number_format($got, 2) . ' USDT) is less than the order amount (' . number_format($need, 2) . ' USDT). Please contact us.'];
    return ['ok', 'Payment confirmed on the blockchain.'];
}

/** Re-checks an order that is waiting for confirmation (at most once per 20 s per order). Returns true if it became paid. */
function usdt_recheck(array $o): bool {
    if ($o['payment_method'] !== 'usdt' || $o['status'] !== 'awaiting_verification' || !$o['payment_ref']) return false;
    $k = 'usdt_chk_' . $o['id'];
    if (!empty($_SESSION[$k]) && $_SESSION[$k] > time() - 20) return false;
    $_SESSION[$k] = time();
    [$net, $tx] = explode(':', $o['payment_ref'], 2) + [1 => ''];
    [$st, ] = usdt_verify($o, $net, $tx);
    if ($st === 'ok') return mark_paid($o, $o['payment_ref']);
    if ($st === 'invalid') {
        db()->prepare("UPDATE orders SET status = 'pending', payment_ref = NULL WHERE id = ? AND status = 'awaiting_verification'")->execute([$o['id']]);
    }
    return false;
}