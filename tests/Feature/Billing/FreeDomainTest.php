<?php

namespace Tests\Feature\Billing;

use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Cart\Cart;
use App\Services\Pricing\PricingService;

class FreeDomainTest extends BillingTestCase
{
    public function test_a_yearly_turbo_plan_makes_one_com_or_in_registration_free_for_the_first_year(): void
    {
        $pricing = app(PricingService::class);
        $this->assertSame(['com', 'in'], $pricing->freeDomainTlds('cloud-turbo'));
        $this->assertSame('.com or .in', $pricing->freeDomainLabel('cloud-turbo'));

        $cart = app(Cart::class);
        $items = [
            'p' => ['type' => 'plan', 'slug' => 'cloud-turbo', 'cycle' => 'annually'],
            'd1' => ['type' => 'domain', 'domain' => 'one.in', 'tld' => 'in', 'action' => 'register', 'years' => 2],
            'd2' => ['type' => 'domain', 'domain' => 'two.com', 'tld' => 'com', 'action' => 'register', 'years' => 1],
        ];
        $lines = collect($cart->priceItems($items, 'INR'))->keyBy('id');

        // First matching registration: year one free, the second year at the renewal rate.
        $this->assertEqualsWithDelta($pricing->tldPrice('in', 'renew', 'INR'), $lines['d1']['amount'], 0.001);
        $this->assertStringContainsString('first year free with Turbo', $lines['d1']['detail']);
        // One free domain per plan: the second domain is charged in full.
        $this->assertEqualsWithDelta($pricing->tldPrice('com', 'register', 'INR'), $lines['d2']['amount'], 0.001);

        $user = User::factory()->billedIn()->create();
        $invoice = app(BillingService::class)->placeOrder($user, $lines->values()->all(), 'INR');
        $item = $invoice->items()->where('kind', 'new_domain')->where('description', 'like', '%one.in%')->sole();
        $this->assertStringContainsString('first year free', $item->description);
        $this->assertEqualsWithDelta($pricing->tldPrice('in', 'renew', 'INR'), (float) $item->amount, 0.001);
    }

    public function test_monthly_billing_and_transfers_get_no_free_domain(): void
    {
        $cart = app(Cart::class);
        $pricing = app(PricingService::class);
        $monthly = collect($cart->priceItems([
            'p' => ['type' => 'plan', 'slug' => 'cloud-turbo', 'cycle' => 'monthly'],
            'd' => ['type' => 'domain', 'domain' => 'a.com', 'tld' => 'com', 'action' => 'register', 'years' => 1],
        ], 'INR'))->keyBy('id');
        $this->assertEqualsWithDelta($pricing->tldPrice('com', 'register', 'INR'), $monthly['d']['amount'], 0.001);

        $transfer = collect($cart->priceItems([
            'p' => ['type' => 'plan', 'slug' => 'cloud-turbo', 'cycle' => 'annually'],
            'd' => ['type' => 'domain', 'domain' => 'b.com', 'tld' => 'com', 'action' => 'transfer', 'years' => 1],
        ], 'INR'))->keyBy('id');
        $this->assertEqualsWithDelta($pricing->tldPrice('com', 'transfer', 'INR'), $transfer['d']['amount'], 0.001);
    }
}
