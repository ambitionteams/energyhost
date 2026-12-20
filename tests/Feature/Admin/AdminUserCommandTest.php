<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserCommandTest extends TestCase
{
    use RefreshDatabase;

    private function password(string $output): string
    {
        $this->assertMatchesRegularExpression('/Password: ([A-Za-z0-9]{16})\s*$/m', $output);
        preg_match('/Password: ([A-Za-z0-9]{16})/', $output, $m);

        return $m[1];
    }

    public function test_new_admin_gets_a_letters_and_digits_password_that_logs_in(): void
    {
        Artisan::call('admin:user', ['email' => 'Admin@EnergyHost.in', '--name' => 'Ambition Management']);
        $password = $this->password(Artisan::output());

        $user = User::where('email', 'admin@energyhost.in')->sole();
        $this->assertSame('Ambition Management', $user->name);
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check($password, $user->password));

        config(['admin.require_two_factor' => false]);
        $this->post(route('admin.login.store'), ['email' => 'admin@energyhost.in', 'password' => $password])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_reset_password_and_own_password(): void
    {
        $user = User::factory()->create(['email' => 'boss@example.in', 'password' => 'old-pass-123']);

        Artisan::call('admin:user', ['email' => 'boss@example.in', '--reset-password' => true]);
        $this->assertTrue(Hash::check($this->password(Artisan::output()), $user->fresh()->password));

        $this->artisan('admin:user', ['email' => 'boss@example.in', '--password' => 'short'])->assertFailed();
        $this->artisan('admin:user', ['email' => 'boss@example.in', '--password' => 'Energy2026Host'])->assertSuccessful();
        $this->assertTrue(Hash::check('Energy2026Host', $user->fresh()->password));

        // Without --reset-password an existing account keeps its password.
        $this->artisan('admin:user', ['email' => 'boss@example.in', '--role' => 'billing'])->assertSuccessful();
        $this->assertTrue(Hash::check('Energy2026Host', $user->fresh()->password));
        $this->artisan('admin:user', ['email' => 'not-an-email'])->assertFailed();
    }

    public function test_staff_without_two_factor_is_shown_how_to_unlock_the_admin(): void
    {
        config(['admin.require_two_factor' => true]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertRedirect(route('dashboard.security'))->assertSessionMissing('error');
        $this->get(route('dashboard.security'))->assertOk()->assertSee('One step before the admin area');
    }
}
