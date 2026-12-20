<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * "Login as client": staff open a client's own dashboard (support, placing an order for them, checking what they see).
 * The staff id is kept in the session; the client area shows a bar with "Back to admin". Only client accounts can be
 * opened this way (never another staff account), and both steps are audited.
 */
class ImpersonationController extends Controller
{
    public const KEY = 'impersonator_id';

    public function start(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'client', 404);
        $staff = $request->user();
        if ($user->status === 'closed') {
            return back()->with('warning', 'This account is closed. Reopen it first to open its dashboard.');
        }

        Audit::log('client.login_as', $user, ['staff_id' => $staff->id]);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(self::KEY, $staff->id);

        return redirect()->route('dashboard')->with('status', "You are now viewing {$user->name}'s account.");
    }

    public function leave(Request $request): RedirectResponse
    {
        $staffId = $request->session()->pull(self::KEY);
        $staff = $staffId ? User::find($staffId) : null;
        abort_unless($staff && $staff->isStaff(), 404);
        $client = $request->user();

        Auth::login($staff);
        $request->session()->regenerate();
        Audit::log('client.login_as_ended', $client, ['staff_id' => $staff->id], $staff->id);

        return redirect()->route('admin.clients.show', $client)->with('status', 'Back in the admin.');
    }
}
