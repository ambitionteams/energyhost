<?php
/**
 * Domain pricing + availability.
 * Costs (USD) come from data/tld_costs.csv (Cosmotown) and data/tld_costs_namecheap.csv (.in, .co.in).
 * Replace those CSVs with the reseller cost export; selling price = cost + founder commission (domain_markup.php).
 * Availability: registrar API only (Namecheap now; backup registrars can be added). No RDAP. Results cached 10 minutes.
 */

const EH_POPULAR_TLDS = ['com', 'in', 'co.in', 'net', 'org', 'online', 'store', 'xyz', 'tech', 'site', 'co', 'io'];

function tld_costs(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = [];
    $files = ['cosmotown' => __DIR__ . '/../data/tld_costs.csv', 'namecheap' => __DIR__ . '/../data/tld_costs_namecheap.csv'];
    foreach ($files as $registrar => $file) {
        if (!is_file($file) || !($fh = fopen($file, 'r'))) continue;
        fgetcsv($fh, 0, ',', '"', '\\');
        while (($r = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (count($r) < 4 || $r[0] === '') continue;
            $tld = strtolower(ltrim(trim($r[0]), '.'));
            // Routing rule: .in/.co.in only from Namecheap; everything else from Cosmotown.
            if (eh_domain_registrar($tld) !== $registrar) continue;
            $cache[$tld] = ['register' => (float)$r[1], 'renew' => (float)$r[2], 'transfer' => (float)$r[3], 'registrar' => $registrar];
        }
        fclose($fh);
    }
    return $cache;
}

/** INR selling price for an action, or null (not sold / manual / founder review). */
function domain_price_inr(string $tld, string $action = 'register'): ?int {
    $tld = strtolower(ltrim($tld, '.'));
    if (eh_domain_registrar($tld) === 'manual') return null;     // .ai handled by founder
    $c = tld_costs()[$tld][$action] ?? null;
    if (!$c) return null;
    $sell = eh_domain_sell_price($c);
    if ($sell === null) return null;                              // > $2,500 → founder review
    return (int)ceil($sell * (float)cfg('usd_inr', 88));
}

/** Split "My Shop.COM" → ['myshop', 'com']; returns null if invalid. */
function parse_domain_query(string $q): ?array {
    $q = strtolower(trim($q));
    $q = preg_replace('#^https?://#', '', $q);
    $q = preg_replace('#^www\.#', '', $q);
    $q = preg_replace('#[/?\#].*$#', '', $q);
    $q = preg_replace('/\s+/', '', $q);
    if ($q === '') return null;
    $tld = 'com';
    $costs = tld_costs();
    if (str_contains($q, '.')) {
        // match the longest known TLD suffix (e.g. co.in before in)
        $parts = explode('.', $q);
        $label = array_shift($parts);
        $suffix = implode('.', $parts);
        if ($suffix !== '') $tld = $suffix;
        $q = $label;
    }
    if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $q)) return null;
    if (!preg_match('/^[a-z]{2,}(\.[a-z]{2,})?$/', $tld)) return null;
    return [$q, $tld];
}

/** Simple name suggestions, Namecheap-style ("Suggested for you"). */
function domain_suggestions(string $label): array {
    $pre = ['get', 'my', 'the', 'try'];
    $post = ['online', 'hq', 'india', 'app'];
    $s = [];
    foreach ($pre as $p) $s[] = $p . $label;
    foreach ($post as $p) $s[] = $label . $p;
    return array_slice(array_filter($s, fn($x) => strlen($x) <= 63), 0, 6);
}


/* ---------------------------------------------------------------------------
 * Availability: registrar API only (Namecheap). 10-minute file cache. If the API fails → 'unknown' (not sellable).
 * Status values: 'available' | 'taken' | 'premium' | 'unknown'
 * ------------------------------------------------------------------------- */

function domain_cache_dir(): string {
    $d = __DIR__ . '/../data/cache';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return is_dir($d) && is_writable($d) ? $d : sys_get_temp_dir();
}
function domain_cache_get(string $d): ?string {
    $f = domain_cache_dir() . '/dc_' . md5($d);
    if (!is_file($f) || filemtime($f) < time() - 600) return null;
    $v = (string)@file_get_contents($f);
    return in_array($v, ['available', 'taken', 'premium'], true) ? $v : null;
}
function domain_cache_put(string $d, string $status): void {
    if ($status === 'unknown') return;                       // never cache failures
    @file_put_contents(domain_cache_dir() . '/dc_' . md5($d), $status, LOCK_EX);
}

function namecheap_configured(): bool {
    return (string)cfg('namecheap.api_user', '') !== '' && (string)cfg('namecheap.api_key', '') !== '';
}

/** One API call for up to 50 domains. */
function namecheap_check_many(array $domains): array {
    $out = array_fill_keys($domains, 'unknown');
    if (!$domains) return $out;
    $host = cfg('namecheap.sandbox') ? 'https://api.sandbox.namecheap.com' : 'https://api.namecheap.com';
    $user = (string)cfg('namecheap.api_user');
    $q = http_build_query([
        'ApiUser' => $user, 'ApiKey' => (string)cfg('namecheap.api_key'),
        'UserName' => (string)cfg('namecheap.username', $user) ?: $user,
        'ClientIp' => (string)cfg('namecheap.client_ip', ''),
        'Command' => 'namecheap.domains.check', 'DomainList' => implode(',', array_slice($domains, 0, 50)),
    ]);
    $ch = curl_init($host . '/xml.response?' . $q);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5]);
    $body = curl_exec($ch); curl_close($ch);
    if (!is_string($body) || $body === '') { error_log('Namecheap check: no response'); return $out; }
    return namecheap_parse($body, $out);
}

function namecheap_parse(string $body, array $out): array {
    $prev = libxml_use_internal_errors(true); $xml = simplexml_load_string($body); libxml_use_internal_errors($prev);
    if (!$xml) { error_log('Namecheap check: bad XML'); return $out; }
    if ((string)$xml['Status'] !== 'OK') {
        $err = $xml->Errors->Error ?? null;
        error_log('Namecheap check error: ' . ($err ? (string)$err : 'unknown'));   // e.g. "Invalid request IP: x.x.x.x"
        return $out;
    }
    foreach ($xml->CommandResponse->DomainCheckResult ?? [] as $r) {
        $d = strtolower((string)$r['Domain']);
        if (!array_key_exists($d, $out)) continue;
        if ((string)$r['ErrorNo'] !== '' && (string)$r['ErrorNo'] !== '0') continue;   // stays unknown
        $avail = strtolower((string)$r['Available']) === 'true';
        $prem  = strtolower((string)$r['IsPremiumName']) === 'true';
        $out[$d] = !$avail ? 'taken' : ($prem ? 'premium' : 'available');
    }
    return $out;
}

/** Main entry: cache → Namecheap. Anything not confirmed stays 'unknown' and cannot be added to cart. */
function domain_check_many(array $domains): array {
    $domains = array_values(array_unique(array_map('strtolower', $domains)));
    $out = []; $todo = [];
    foreach ($domains as $d) { $c = domain_cache_get($d); if ($c !== null) $out[$d] = $c; else $todo[] = $d; }
    if ($todo && namecheap_configured()) {
        foreach (array_chunk($todo, 50) as $chunk) $out += namecheap_check_many($chunk);
    }
    foreach ($todo as $d) domain_cache_put($d, $out[$d] ?? 'unknown');
    $res = [];
    foreach ($domains as $d) $res[$d] = $out[$d] ?? 'unknown';
    return $res;
}