<?php
/**
 * EnergyHost domain commission rules (founder-approved, 1 Nov 2026).
 *
 * Apply SEPARATELY to the register, renew and transfer cost of every TLD and of
 * every premium domain, using the live cost returned by the registrar API:
 *   - Cosmotown  : all TLDs except .in, .co.in, .ai
 *   - Namecheap  : .in and .co.in
 *   - .ai        : NOT automated, the order goes to the founder for manual handling
 *
 * Tier boundaries: lower bound inclusive, upper bound exclusive
 * (exactly $10.00 falls in the $10-15 tier).
 */

const EH_MANUAL_TLDS    = ['ai'];
const EH_NAMECHEAP_TLDS = ['in', 'co.in'];

/** Commission in USD for a registrar cost in USD. Returns null when the founder must review. */
function eh_domain_commission(float $costUsd): ?float
{
    if ($costUsd < 10)    return 1.0;
    if ($costUsd < 15)    return 1.5;
    if ($costUsd < 20)    return 2.0;
    if ($costUsd < 30)    return 2.5;
    if ($costUsd < 40)    return 3.0;
    if ($costUsd < 100)   return (float) floor($costUsd / 10);        // 40-50 => 4 ... 90-100 => 9
    if ($costUsd < 500)   return (float) (floor($costUsd / 100) * 10); // 100-199 => 10 ... 400-499 => 40
    if ($costUsd <= 2500) return 80.0;                                 // flat $80
    return null;                                                       // above $2,500: founder review
}

/** Selling price in USD, or null when the order must go to the founder. */
function eh_domain_sell_price(float $costUsd): ?float
{
    $c = eh_domain_commission($costUsd);
    return $c === null ? null : round($costUsd + $c, 2);
}

/** Which registrar handles a TLD: 'cosmotown', 'namecheap' or 'manual'. */
function eh_domain_registrar(string $tld): string
{
    $tld = strtolower(ltrim($tld, '.'));
    if (in_array($tld, EH_MANUAL_TLDS, true))    return 'manual';
    if (in_array($tld, EH_NAMECHEAP_TLDS, true)) return 'namecheap';
    return 'cosmotown';
}
