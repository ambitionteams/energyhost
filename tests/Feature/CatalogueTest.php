<?php

namespace Tests\Feature;

use App\Models\HostingPlan;
use App\Models\Service;
use App\Models\User;
use App\Services\Cart\Cart;
use App\Services\Pricing\PricingService;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The EnergyHost catalogue: every plan, its price and its page, read only through PricingService. */
class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    /** slug => INR per month, as on the EnergyHost design (yearly bills 12 x the same rate). */
    private const PLANS = [
        'shared-spark' => 39, 'shared-boost' => 99, 'shared-power' => 199,
        'cloud-charge' => 149, 'cloud-surge' => 249, 'cloud-turbo' => 349,
        'vps-volt' => 899, 'vps-thunder' => 1099, 'vps-titan' => 1399,
        'agent-n8n-volt' => 899, 'agent-hermes-thunder' => 1099, 'agent-openclaw-titan' => 1399,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
    }

    public function test_every_plan_has_the_same_rate_monthly_yearly_and_on_renewal(): void
    {
        $pricing = app(PricingService::class);
        foreach (self::PLANS as $slug => $monthly) {
            $this->assertNotNull(HostingPlan::where('slug', $slug)->where('is_active', true)->first(), $slug);
            $m = $pricing->quote($slug, 'monthly', 'INR');
            $y = $pricing->quote($slug, 'annually', 'INR');
            $this->assertEquals($monthly, $m['price'], $slug);
            $this->assertEquals($monthly, $m['renewal'], "{$slug} renews at the price you join at");
            $this->assertEquals($monthly * 12, $y['price'], $slug);
            $this->assertEquals($monthly * 12, $y['renewal'], $slug);
        }
        $this->assertEquals(871, $pricing->tldPrice('com', 'register', 'INR'));
        $this->assertEquals(1197, $pricing->tldPrice('com', 'renew', 'INR'));
    }

    public function test_vps_and_agent_plans_are_servers_in_india(): void
    {
        foreach (['vps-volt', 'agent-n8n-thunder', 'agent-openclaw-titan'] as $slug) {
            $this->assertSame('India', HostingPlan::where('slug', $slug)->value('resources')['location'] ?? null, $slug);
        }
        $service = Service::create([
            'user_id' => User::factory()->create()->id, 'plan_slug' => 'agent-n8n-thunder', 'group' => 'agent', 'cycle' => 'monthly',
            'status' => 'active', 'currency' => 'INR', 'recurring_amount' => 1099, 'activated_at' => now(),
        ]);
        $this->assertTrue($service->isServer());
    }

    public function test_every_product_page_is_in_the_header_and_footer(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['hosting.shared', 'hosting.cloud', 'hosting.vps', 'hosting.agent', 'hosting.agent.n8n', 'hosting.agent.hermes',
            'hosting.agent.openclaw', 'domains.index', 'domains.transfer', 'contact', 'about', 'status', 'legal.terms', 'legal.privacy'] as $route) {
            $this->assertStringContainsString('href="'.route($route).'"', $html, $route);
        }
    }

    public function test_agent_pages_sell_their_own_plans_into_the_cart(): void
    {
        $this->get(route('hosting.agent.hermes'))->assertOk()->assertSee('Hermes Agent Volt')->assertDontSee('value="agent-n8n-volt"', false);

        $this->post(route('cart.add'), ['type' => 'plan', 'slug' => 'agent-hermes-thunder', 'cycle' => 'annually'])->assertRedirect(route('cart.index'));
        $lines = app(Cart::class)->lines();
        $this->assertSame(['agent-hermes-thunder'], array_column($lines, 'slug'));
        $this->assertEquals(1099 * 12, $lines[0]['price']);
        $this->assertFalse(app(Cart::class)->needsServer($lines));
    }

    public function test_cart_add_can_return_to_the_page_it_came_from(): void
    {
        $this->post(route('cart.add'), ['type' => 'domain', 'action' => 'register', 'domain' => 'mybrand.com', 'back' => '/domains/search?q=mybrand'])
            ->assertRedirect('/domains/search?q=mybrand');
        $this->post(route('cart.add'), ['type' => 'domain', 'action' => 'register', 'domain' => 'other.com', 'back' => '//evil.example'])
            ->assertRedirect(route('cart.index'));
    }

    public function test_old_site_php_urls_redirect_permanently(): void
    {
        foreach (config('ambition.live_redirects') as [$path, $route, $anchor]) {
            $this->get($path)->assertStatus(301)->assertRedirect(route($route).($anchor ? "#{$anchor}" : ''));
        }
    }
}
