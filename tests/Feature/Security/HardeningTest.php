<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Billing\QuoteService;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Billing\BillingTestCase;

class HardeningTest extends BillingTestCase
{
    public function test_responses_carry_security_headers(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_changing_the_email_needs_the_password_and_a_new_code(): void
    {
        Mail::fake();
        $user = User::factory()->billedIn()->create(['email' => 'old@example.test', 'password' => 'Secret12345']);
        $form = $user->only(['name', 'phone', 'address_line1', 'city', 'state', 'postcode', 'country']) + ['account_type' => $user->account_type ?? 'personal'];

        $this->actingAs($user)->from(route('dashboard.account'))
            ->put(route('dashboard.account.update'), $form + ['email' => 'new@example.test'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame('old@example.test', $user->fresh()->email);

        $this->put(route('dashboard.account.update'), $form + ['email' => 'new@example.test', 'current_password' => 'Secret12345'])
            ->assertRedirect(route('verify-email'));
        $this->assertSame('new@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_the_currency_switch_never_redirects_off_site(): void
    {
        $this->withHeader('Referer', 'https://evil.example/phish')->get(route('currency.switch', 'usd'))
            ->assertRedirect(route('home'));
    }

    public function test_clients_never_see_or_accept_draft_quotes(): void
    {
        $client = User::factory()->billedIn()->create();
        $staff = User::factory()->create(['role' => 'admin']);
        $quote = app(QuoteService::class)->create($client, $staff, 'Draft work', [['description' => 'Setup', 'amount' => 1000]], now()->addWeek()->toDateString());
        $this->assertSame('draft', $quote->status);

        $this->actingAs($client)->get(route('dashboard.quotes'))->assertOk()->assertDontSee('Draft work');
        $this->get(route('dashboard.quotes.show', $quote))->assertNotFound();
        $this->post(route('dashboard.quotes.accept', $quote))->assertNotFound();
    }
}
