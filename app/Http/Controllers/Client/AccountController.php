<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountRequest;
use App\Services\Auth\EmailCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Profile, billing address (used on future invoices only) and password. */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('dashboard.account', ['user' => $request->user()]);
    }

    public function update(AccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $email = strtolower($request->validated('email'));
        $changed = $email !== strtolower((string) $user->email);
        $user->update($request->billingDetails() + ['email' => $email]);

        if ($changed) {
            // The new address must be confirmed with a fresh 6-digit code before the next checkout.
            $user->forceFill(['email_verified_at' => null])->save();
            app(EmailCode::class)->send($user);
            Audit::log('client.email_changed', $user);

            return redirect()->route('verify-email')->with('status', 'We sent a 6-digit code to '.$email.'. Enter it to confirm your new email address.');
        }

        return back()->with('status', 'Details saved. New invoices use this address; past invoices keep the address they were issued to.');
    }

    /** New support PIN (the old one stops working). The audit line never holds the PIN itself. */
    public function regeneratePin(Request $request): RedirectResponse
    {
        $request->user()->regenerateSupportPin();
        Audit::log('client.support_pin_regenerated', $request->user());

        return redirect()->to(route('dashboard.account').'#support-pin')->with('status', 'New support PIN created. The old PIN no longer works.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);
        $user = $request->user();
        $user->update(['password' => $data['password']]);
        // Every other browser signed in to this account is signed out.
        Auth::logoutOtherDevices($data['password']);
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();
        Audit::log('client.password_changed', $user);

        return back()->with('status', 'Password changed. Other devices have been signed out.');
    }
}
