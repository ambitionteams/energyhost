<?php

namespace Tests\Feature\Admin;

use App\Models\HostingPlan;
use App\Models\User;
use App\Services\Pricing\PricingService;
use Database\Seeders\PricingSeeder;
use Tests\Feature\Billing\BillingTestCase;

/** Staff land in the admin, staff add clients, and staff add plans in the Pricing Manager. */
class AdminWorkflowTest extends BillingTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['admin.require_two_factor' => false]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email' => 'boss@example.in', 'password' => 'Password123']);
    }

    public function test_staff_land_on_the_admin_even_after_opening_the_client_area(): void
    {
        $this->admin();
        $this->get(route('dashboard'))->assertRedirect(route('login')); // remembers /dashboard as the intended URL

        $this->post(route('login.store'), ['email' => 'boss@example.in', 'password' => 'Password123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_a_remembered_admin_url_is_kept_and_clients_still_go_to_their_dashboard(): void
    {
        $this->admin();
        $this->get(route('admin.clients'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.store'), ['email' => 'boss@example.in', 'password' => 'Password123'])
            ->assertRedirect(route('admin.clients'));
        auth()->logout();

        User::factory()->create(['email' => 'c@example.in', 'password' => 'Password123', 'role' => 'client']);
        $this->post(route('login.store'), ['email' => 'c@example.in', 'password' => 'Password123'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_staff_see_an_admin_panel_link_on_the_site_and_in_the_client_area(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('home'))->assertSee('Admin panel')->assertSee(route('admin.dashboard'), false);
        $this->get(route('dashboard'))->assertSee('Admin panel');
    }

    public function test_admin_adds_a_client_with_a_generated_password_shown_once(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.clients'))->assertSee('Add client');
        $this->get(route('admin.clients.create'))->assertOk()->assertSee('Add a client');

        $response = $this->post(route('admin.clients.store'), [
            'account_type' => 'business', 'name' => 'Ravi Shah', 'email' => 'Ravi@Shop.in', 'phone' => '+91 98765 43210', 'company' => 'Shah Traders',
        ]);
        $client = User::where('email', 'ravi@shop.in')->firstOrFail();
        $response->assertRedirect(route('admin.clients.show', $client));
        $this->assertSame('client', $client->role);
        $this->assertNotNull($client->email_verified_at);

        $password = session('new_client_password');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{14}$/', $password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($password, $client->password));
        $this->get(route('admin.clients.show', $client))->assertSee($password);
        $this->get(route('admin.clients.show', $client))->assertDontSee($password);
    }

    public function test_add_client_is_validated_and_needs_permission(): void
    {
        $this->actingAs($this->admin());
        User::factory()->create(['email' => 'taken@example.in']);
        $this->post(route('admin.clients.store'), ['account_type' => 'business', 'name' => 'X', 'email' => 'taken@example.in', 'password' => 'short'])
            ->assertSessionHasErrors(['email', 'company', 'password']);

        $this->actingAs(User::factory()->create(['role' => 'client']));
        $this->get(route('admin.clients.create'))->assertNotFound();
    }

    public function test_admin_adds_a_plan_that_goes_on_sale_on_its_page(): void
    {
        $this->seed(PricingSeeder::class);
        $this->actingAs($this->admin());
        $this->get(route('admin.pricing'))->assertOk()->assertSee('Add a plan')->assertSee('Features on the plan card', false);

        $this->post(route('admin.pricing.plans.add'), [
            'group' => 'vps', 'name' => 'Blaze', 'tagline' => 'Big server.', 'price' => '1499',
            'features' => "**8 GB** RAM\nRoot access\n", 'resources' => "cpu: 4 cores\nram: 8 GB",
            'server_module' => 'vps', 'server_package' => '12',
        ])->assertRedirect(route('admin.pricing').'#group-vps');

        $plan = HostingPlan::where('slug', 'vps-blaze')->firstOrFail();
        $this->assertTrue($plan->custom && $plan->is_active);
        $this->assertSame(['**8 GB** RAM', 'Root access'], $plan->features);
        $this->assertSame('12', $plan->server_package);
        $this->assertEquals(1499 * 12, $plan->prices()->where('billing_cycle', 'annually')->value('renewal_price'));

        $quote = app(PricingService::class)->quote('vps-blaze', 'monthly');
        $this->assertEquals(1499, $quote['per_unit']);
        $this->get(route('hosting.vps'))->assertSee('id="plan-vps-blaze"', false)->assertSee('Big server.');
        $this->get(route('admin.pricing'))->assertSee('vps-blaze');

        // Agent plans need an agent; duplicates are refused.
        $this->post(route('admin.pricing.plans.add'), ['group' => 'agent', 'name' => 'Max', 'price' => '999'])->assertSessionHasErrors('agent', null, 'plan');
        $this->post(route('admin.pricing.plans.add'), ['group' => 'vps', 'name' => 'Blaze', 'price' => '9'])->assertSessionHasErrors('name', null, 'plan');
        $this->post(route('admin.pricing.plans.add'), ['group' => 'agent', 'agent' => 'n8n', 'name' => 'Max', 'price' => '999'])->assertSessionHasNoErrors();
        $this->get(route('hosting.agent.n8n'))->assertSee('plan-agent-n8n-max', false);
    }

    public function test_plan_features_are_edited_in_the_pricing_manager(): void
    {
        $this->seed(PricingSeeder::class);
        $this->actingAs($this->admin());
        $plan = HostingPlan::where('slug', 'shared-spark')->firstOrFail();

        $this->post(route('admin.pricing.plans', 'shared'), ['plans' => [$plan->id => [
            'name' => 'Spark', 'is_active' => 1, 'features' => "One website\n\nFree SSL",
        ]]])->assertSessionHasNoErrors();
        $this->assertSame(['One website', 'Free SSL'], $plan->fresh()->features);
    }
}
