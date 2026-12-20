<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesAndAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
    }

    public function test_every_product_group_page_renders_its_plans_with_live_prices(): void
    {
        $pricing = app(\App\Services\Pricing\PricingService::class);
        foreach (array_keys(config('ambition_pricing.groups')) as $group) {
            $res = $this->get($pricing->groupUrl($group))->assertOk();
            foreach (config("ambition_pricing.plans.{$group}") as $plan) {
                // AI agent plans are sold on each agent's own page (/n8n-hosting, /hermes-hosting, /openclaw-hosting).
                $page = $group === 'agent' ? $this->get(route('hosting.agent.'.explode('-', $plan['slug'])[1])) : $res;
                $page->assertSee($plan['name']);
            }
            $res->assertSee('data-amounts', false);
        }
    }

    public function test_homepage_has_search_plans_and_no_whmcs_links(): void
    {
        $html = $this->get('/')->assertOk()
            ->assertSee(route('domains.search'), false)
            ->assertSee('₹39')                       // Spark monthly (live price), from PricingService
            ->assertSee('data-amounts', false)
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/cart\.php|clientarea\.php|whmcs/i', $html);
    }

    public function test_domains_page_lists_every_tld(): void
    {
        $res = $this->get(route('domains.index'))->assertOk()->assertSee(route('domains.search'), false);
        foreach (array_keys(config('ambition_pricing.tlds')) as $tld) {
            $res->assertSee('data-tld-row="'.$tld.'"', false);
        }
    }

    public function test_login_logout_and_dashboard_guard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $user = User::factory()->create(['password' => 'secret-pass']);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-pass'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee($user->name);
        $this->get('/')->assertSee('My account')->assertDontSee('>Log in<', false);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
