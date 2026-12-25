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
        $this->get(route('dashboard.security'))->assertOk()->assertSee('Admin panel');
    }

    public function test_staff_opening_the_client_area_are_sent_to_the_admin(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('dashboard.invoices'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('dashboard.security'))->assertOk();
    }

    public function test_staff_login_as_a_client_and_come_back(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create(['role' => 'client', 'name' => 'Meera Rao']);
        $this->actingAs($admin);
        $this->get(route('admin.clients.show', $client))->assertSee('Login as client');

        $this->post(route('admin.clients.impersonate', $client))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($client);
        $this->get(route('dashboard'))->assertOk()->assertSee('Admin view')->assertSee('Meera Rao')->assertSee('Back to admin');
        $this->get(route('admin.dashboard'))->assertNotFound(); // the client session has no admin rights

        // Password, two-step sign-in and transfer codes stay with the client.
        $this->put(route('dashboard.account.password'), ['current_password' => 'x', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertSessionHas('warning');
        $this->post(route('impersonate.leave'))->assertRedirect(route('admin.clients.show', $client));
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue(\App\Models\AuditLog::where('action', 'client.login_as')->exists());
        $this->assertTrue(\App\Models\AuditLog::where('action', 'client.login_as_ended')->exists());
    }

    public function test_login_as_refuses_staff_accounts_and_clients_cannot_use_it(): void
    {
        $this->actingAs($this->admin());
        $other = User::factory()->create(['role' => 'support']);
        $this->post(route('admin.clients.impersonate', $other))->assertNotFound();

        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($client);
        $this->post(route('admin.clients.impersonate', User::factory()->create(['role' => 'client'])))->assertNotFound();
        $this->post(route('impersonate.leave'))->assertNotFound();
        $this->assertAuthenticatedAs($client);
    }

    public function test_staff_two_factor_is_an_admin_setting_and_off_by_default(): void
    {
        $admin = $this->admin();
        $this->assertFalse((bool) config('admin.require_two_factor'));
        $this->actingAs($admin)->get(route('admin.settings'))->assertSee('Require two-factor sign-in for all staff');

        // Cannot lock yourself out: own 2FA must be on first.
        $this->put(route('admin.settings.two-factor'), ['required' => '1'])->assertSessionHas('warning');
        $this->assertFalse((bool) config('admin.require_two_factor'));

        $admin->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
        $this->put(route('admin.settings.two-factor'), ['required' => '1'])->assertSessionHas('status');
        $this->assertTrue((bool) config('admin.require_two_factor'));
        $this->put(route('admin.settings.two-factor'), ['required' => '0']);
        $this->assertFalse((bool) config('admin.require_two_factor'));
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

    public function test_a_paid_service_without_automation_waits_for_staff_to_mark_it_active(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create(['role' => 'client']);
        $service = \App\Models\Service::create([
            'user_id' => $client->id, 'plan_slug' => 'shared-spark', 'group' => 'shared', 'cycle' => 'monthly',
            'status' => 'pending', 'domain' => 'shop.in', 'currency' => 'INR', 'recurring_amount' => 39,
        ]);
        $this->actingAs($admin)->get(route('admin.services.show', $service))->assertSee('Mark active');
        $this->post(route('admin.services.action', $service), ['action' => 'activate'])->assertSessionHas('status');
        $this->assertSame('active', $service->fresh()->status);
        $this->assertNotNull($service->fresh()->activated_at);
        $this->post(route('admin.services.action', $service), ['action' => 'activate'])->assertSessionHas('error');
    }

    public function test_a_panel_vps_node_needs_the_default_os_template(): void
    {
        $this->actingAs($this->admin());
        $base = ['name' => 'VZ', 'driver' => 'virtualizor', 'hostname' => 'vz1.example.net', 'is_active' => '1',
            'credentials' => ['virtualizor_api_key' => 'K', 'virtualizor_api_pass' => 'P']];
        $this->post(route('admin.vps-nodes.store'), $base)->assertSessionHasErrors('os_templates.ubuntu-24.04');
        $this->post(route('admin.vps-nodes.store'), $base + ['os_templates' => ['ubuntu-24.04' => '100']])->assertRedirect(route('admin.vps-nodes'));
    }

    public function test_ui_kit_themes_and_mass_mail_are_not_part_of_the_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $prefix = '/'.config('admin.path');

        foreach (['admin.ui', 'admin.themes', 'admin.mass-mail'] as $name) {
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($name), $name);
        }
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('UI kit')->assertDontSee('Mass mail')->assertDontSee('>Themes<', false);
        foreach (['/ui', '/themes', '/mass-mail'] as $path) {
            $this->get($prefix.$path)->assertNotFound();
        }
    }

    public function test_admin_completes_a_clients_profile_and_address(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $this->actingAs($this->admin())->put(route('admin.clients.details', $client), [
            'email' => 'Updated@Example.test', 'name' => 'Asha Rao', 'phone' => '+91 98765 43210',
            'address_line1' => '12 MG Road', 'city' => 'Pune', 'state' => '27', 'postcode' => '411001', 'country' => 'IN',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $client->refresh();
        $this->assertSame('updated@example.test', $client->email);
        $this->assertSame('Pune', $client->city);
        $this->assertTrue(\App\Models\AuditLog::where('action', 'client.details_updated')->exists());
    }

    public function test_a_renewal_marked_done_before_the_queue_runs_is_not_queued_again(): void
    {
        $user = User::factory()->create();
        $domain = \App\Models\Domain::create([
            'user_id' => $user->id, 'name' => 'renew-once.in', 'tld' => 'in', 'status' => 'active', 'currency' => 'INR',
            'recurring_amount' => 999, 'expires_at' => now()->addYear(), 'pending_action' => null,
        ]);

        // Staff already pressed Mark renewed: the late queued job must leave it alone.
        app(\App\Services\Registrars\DomainOperations::class)->renew($domain, 1);
        $this->assertNull($domain->fresh()->pending_action);
    }
}
