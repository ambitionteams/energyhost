<?php

namespace Tests\Feature\Billing;

use App\Models\Invoice;
use App\Models\PromoCode;
use App\Models\Service;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Facades\Mail;

/** Never-paid orders close by themselves (promo code or not); an upgrade reprices a renewal already invoiced. */
class OverdueAndUpgradeTest extends BillingTestCase
{
    private function unpaidOrder(?PromoCode $promo): Invoice
    {
        $quote = app(PricingService::class)->quote('shared-boost', 'annually', 'INR');

        return app(BillingService::class)->placeOrder(User::factory()->billedIn()->create(), [[
            'id' => 'a', 'type' => 'plan', 'slug' => 'shared-boost', 'group' => 'shared', 'cycle' => 'annually', 'title' => 'Boost',
            'detail' => 'Yearly', 'price' => $quote['price'], 'setup' => 0, 'amount' => $quote['price'], 'renewal' => $quote['renewal'],
        ]], 'INR', [], [], $promo);
    }

    /** @return array{0: Service, 1: Invoice, 2: Invoice} service, open renewal at the old price, unpaid upgrade */
    private function upgradeWithOpenRenewal(): array
    {
        $service = Service::create([
            'user_id' => User::factory()->billedIn()->create()->id, 'plan_slug' => 'shared-boost', 'group' => 'shared', 'cycle' => 'annually',
            'status' => 'active', 'currency' => 'INR', 'recurring_amount' => 1188, 'activated_at' => now(), 'next_due_at' => now()->addDays(9),
        ]);
        $billing = app(BillingService::class);

        return [$service, $billing->renewService($service), $billing->upgradeService($service, 'shared-power')];
    }

    public function test_never_paid_orders_are_cancelled_with_and_without_a_promo_code(): void
    {
        Mail::fake();
        $promo = PromoCode::create(['code' => 'save10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $invoices = [$this->unpaidOrder(null), $this->unpaidOrder($promo)];
        $this->assertTrue($invoices[1]->items()->where('kind', 'discount')->exists());

        $this->travelTo($invoices[0]->due_at->copy()->addDays(13));
        $this->artisan('billing:process-overdue')->assertSuccessful();
        foreach ($invoices as $invoice) {
            $this->assertSame('unpaid', $invoice->fresh()->status);
        }

        $this->travelTo($invoices[0]->due_at->copy()->addDays(14));
        $this->artisan('billing:process-overdue')->assertSuccessful();
        foreach ($invoices as $invoice) {
            $this->assertSame('cancelled', $invoice->fresh()->status);
            $this->assertSame('cancelled', $invoice->order->fresh()->status);
            $this->assertSame('cancelled', Service::where('order_id', $invoice->order_id)->value('status'));
        }
    }

    public function test_paid_upgrade_replaces_the_open_renewal_with_the_new_price(): void
    {
        [$service, $renewal, $upgrade] = $this->upgradeWithOpenRenewal();
        $this->assertSame('unpaid', $renewal->fresh()->status); // nothing changes until the upgrade is paid

        app(BillingService::class)->markPaid($upgrade, 'manual', 'up-1', (float) $upgrade->total, 'INR');

        $this->assertSame('cancelled', $renewal->fresh()->status);
        $new = $service->fresh()->openInvoice('renew_service');
        $this->assertSame((float) $service->fresh()->recurring_amount, (float) $new->subtotal);
        $this->assertGreaterThan((float) $renewal->subtotal, (float) $new->subtotal);
        $this->assertSame($renewal->due_at->toDateString(), $new->due_at->toDateString());
    }

    public function test_pay_all_with_upgrade_and_renewal_settles_both_whatever_their_order(): void
    {
        foreach ([false, true] as $upgradeFirst) {
            [$service, $renewal, $upgrade] = $this->upgradeWithOpenRenewal();
            $due = $service->next_due_at->copy();
            $billing = app(BillingService::class);
            $mass = $billing->massPay($service->user, 'INR');
            if ($upgradeFirst) {
                [$a, $b] = $mass->items()->orderBy('id')->get()->all();
                [$metaA, $metaB] = [$a->meta, $b->meta];
                $a->update(['meta' => $metaB]);
                $b->update(['meta' => $metaA]);
            }

            $billing->markPaid($mass, 'manual', 'mass-'.$mass->id, (float) $mass->total, 'INR');

            $this->assertSame(['paid', 'paid'], [$renewal->fresh()->status, $upgrade->fresh()->status]);
            $this->assertNull($service->fresh()->openInvoice('renew_service'));
            $this->assertSame($due->addYearNoOverflow()->toDateString(), $service->fresh()->next_due_at->toDateString());
        }
    }
}
