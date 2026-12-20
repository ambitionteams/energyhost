<?php
/** Session cart. Prices are always recomputed server-side from plans.php / domains.php — never trusted from the browser. */

function cart(): array { return $_SESSION['cart'] ?? []; }
function cart_save(array $items): void { $_SESSION['cart'] = array_values($items); }
function cart_count(): int { return count(cart()); }

function cart_add_hosting(string $key, string $cycle, string $agent = ''): bool {
    $p = plan($key); if (!$p) return false;
    $cycle = $cycle === 'yearly' ? 'yearly' : 'monthly';
    if ($p['group'] === 'vps') { $agent = array_key_exists($agent, EH_AGENTS) ? $agent : 'vps'; } else { $agent = ''; }
    $items = cart();
    $items[] = ['id' => bin2hex(random_bytes(6)), 'type' => 'hosting', 'key' => $key, 'cycle' => $cycle, 'agent' => $agent, 'domain_mode' => 'own', 'domain' => ''];
    cart_save($items); return true;
}

function cart_add_domain(string $domain, string $action = 'register'): bool {
    $parsed = parse_domain_query($domain); if (!$parsed) return false;
    [$label, $tld] = $parsed; $fqdn = $label . '.' . $tld;
    $action = $action === 'transfer' ? 'transfer' : 'register';
    if (domain_price_inr($tld, $action) === null) return false;
    foreach (cart() as $it) if ($it['type'] === 'domain' && $it['key'] === $fqdn) return true; // no duplicates
    if ($action === 'register' && (domain_check_many([$fqdn])[$fqdn] ?? 'unknown') !== 'available') return false; // never sell a taken/premium/unchecked name
    $items = cart();
    $items[] = ['id' => bin2hex(random_bytes(6)), 'type' => 'domain', 'key' => $fqdn, 'tld' => $tld, 'action' => $action, 'years' => 1];
    cart_save($items); return true;
}

function cart_update(string $id, array $changes): void {
    $items = cart();
    foreach ($items as &$it) {
        if ($it['id'] !== $id) continue;
        if (isset($changes['cycle'])) $it['cycle'] = $changes['cycle'] === 'yearly' ? 'yearly' : 'monthly';
        if (isset($changes['years'])) $it['years'] = max(1, min(5, (int)$changes['years']));
        if (isset($changes['domain_mode']) && in_array($changes['domain_mode'], ['own', 'cart'], true)) $it['domain_mode'] = $changes['domain_mode'];
        if (isset($changes['domain'])) { $d = parse_domain_query((string)$changes['domain']); $it['domain'] = $d ? $d[0] . '.' . $d[1] : ''; }
    }
    unset($it);
    cart_save($items);
}

function cart_remove(string $id): void { cart_save(array_filter(cart(), fn($it) => $it['id'] !== $id)); }

/** Priced line for display/checkout. */
function cart_line(array $it): array {
    if ($it['type'] === 'hosting') {
        $p = plan($it['key']);
        $months = $it['cycle'] === 'yearly' ? 12 : 1;
        $amount = $p['price'] * $months;
        $group = ['shared' => 'Shared Hosting', 'cloud' => 'Cloud Hosting', 'vps' => 'VPS'][$p['group']];
        $title = $p['name'] . ' · ' . $group;
        if ($p['group'] === 'vps' && $it['agent'] && $it['agent'] !== 'vps') $title = $p['name'] . ' · ' . EH_AGENTS[$it['agent']]['product'];
        $note = ($it['cycle'] === 'yearly' ? '12 months' : '1 month') . ' · renews at ' . inr($amount);
        if ($it['key'] === 'turbo' && $it['cycle'] === 'yearly') $note .= ' · free .com/.in for 1 year';
        return ['title' => $title, 'note' => $note, 'amount' => $amount, 'refundable' => $p['group'] !== 'vps'];
    }
    $years = (int)$it['years'];
    $first = domain_price_inr($it['tld'], $it['action']) ?? 0;
    $renew = domain_price_inr($it['tld'], 'renew') ?? 0;
    $amount = $first + max(0, $years - 1) * $renew;
    $title = $it['key'] . ($it['action'] === 'transfer' ? ' · Transfer' : ' · Registration');
    $note = $years . ' year' . ($years > 1 ? 's' : '') . ' · renews at ' . inr($renew) . '/yr';
    return ['title' => $title, 'note' => $note, 'amount' => $amount, 'refundable' => false];
}

/** Turbo (cloud) on yearly billing → first year of one .com or .in registration is free. */
function cart_free_domain_discount(): int {
    $items = cart(); $turbo = false;
    foreach ($items as $it) if ($it['type'] === 'hosting' && $it['key'] === 'turbo' && $it['cycle'] === 'yearly') $turbo = true;
    if (!$turbo) return 0;
    foreach ($items as $it) {
        if ($it['type'] === 'domain' && $it['action'] === 'register' && in_array($it['tld'], ['com', 'in'], true)) {
            return (int)(domain_price_inr($it['tld'], 'register') ?? 0);
        }
    }
    return 0;
}

const EH_NO_TAX_METHODS = ['usdt', 'manual'];   // founder decision: USDT and UPI QR (WhatsApp) are charged without GST/fees

function cart_totals(bool $business = false, string $method = 'razorpay'): array {
    $sub = 0; foreach (cart() as $it) $sub += cart_line($it)['amount'];
    $disc = cart_free_domain_discount();
    $taxable = max(0, $sub - $disc);
    $noTax = in_array($method, EH_NO_TAX_METHODS, true);
    $tax = $noTax ? 0.0 : round($taxable * (float)cfg('gst_rate', 0.18), 2);
    return ['subtotal' => $sub, 'discount' => $disc, 'tax' => $tax, 'total' => $taxable + $tax,
            'tax_label' => $noTax ? 'No GST' : ($business ? cfg('tax_label_business', 'GST (18%)') : cfg('tax_label_personal', 'Fees'))];
}