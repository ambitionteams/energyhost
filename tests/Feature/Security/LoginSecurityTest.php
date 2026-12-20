<?php

namespace Tests\Feature\Security;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Auth\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Closed accounts; two-factor sign-in with TOTP and recovery codes. */
class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_closed_accounts_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'gone@client.in', 'password' => 'Password123', 'status' => 'closed']);
        $this->post(route('login.store'), ['email' => 'gone@client.in', 'password' => 'Password123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_two_factor_setup_challenge_and_recovery_code(): void
    {
        $totp = app(Totp::class);
        $user = User::factory()->create(['email' => 'tfa@client.in', 'password' => 'Password123']);

        $this->actingAs($user)->post(route('dashboard.security.start'))->assertRedirect(route('dashboard.security'));
        $this->get(route('dashboard.security'))->assertOk()->assertSee('<svg', false)->assertSee('Turn on');
        $secret = \Illuminate\Support\Facades\Crypt::decryptString(session('two_factor.pending_secret'));

        $this->post(route('dashboard.security.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('dashboard.security.confirm'), ['code' => $totp->code($secret)])->assertSessionHas('recovery_codes');
        $codes = session('recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertTrue($user->refresh()->hasTwoFactor());
        $this->assertNotSame($secret, $user->getRawOriginal('two_factor_secret')); // stored encrypted

        // Sign in: password, then code. The just-used code cannot be replayed.
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'tfa@client.in', 'password' => 'Password123'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get(route('two-factor.challenge'))->assertOk()->assertSee('Enter your sign-in code');
        $this->post(route('two-factor.verify'), ['code' => $totp->code($secret)])->assertSessionHasErrors('code');
        $this->assertGuest();

        // A recovery code works once.
        $this->post(route('two-factor.verify'), ['code' => strtoupper($codes[0])])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->refresh()->two_factor_recovery_codes);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'tfa@client.in', 'password' => 'Password123']);
        $this->post(route('two-factor.verify'), ['code' => $codes[0]])->assertSessionHasErrors('code');

        // Turning it off needs the password.
        $this->actingAs($user)->delete(route('dashboard.security.disable'), ['current_password' => 'nope'])->assertSessionHasErrors('current_password', null, 'twoFactor');
        $this->delete(route('dashboard.security.disable'), ['current_password' => 'Password123'])->assertRedirect(route('dashboard.security'));
        $this->assertFalse($user->refresh()->hasTwoFactor());
    }

    public function test_totp_matches_rfc_6238_vector(): void
    {
        // RFC 6238 appendix B, SHA-1 secret "12345678901234567890" (base32 below), T = 59 s -> 94287082 (last 6 digits 287082).
        $this->assertSame('287082', app(Totp::class)->code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
    }
}
