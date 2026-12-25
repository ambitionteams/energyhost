<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\ImpersonationController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While staff are signed in as a client ("Login as client"), changes only the client may make are locked: password,
 * support PIN, two-step sign-in, EPP codes and the VPS root password. Everything else works as the client sees it.
 */
class BlockWhileImpersonating
{
    public const LOCKED = ['dashboard.account.password', 'dashboard.account.pin', 'dashboard.security.*', 'dashboard.domains.epp', 'dashboard.vps.password'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe() && $request->session()->has(ImpersonationController::KEY) && $request->routeIs(...self::LOCKED)) {
            return back()->with('warning', 'Locked while you are signed in as the client: passwords, support PIN, two-step sign-in and transfer codes stay with the client.');
        }

        return $next($request);
    }
}
