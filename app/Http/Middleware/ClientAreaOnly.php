<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * `client.area`: staff accounts work in the admin, not in a client dashboard of their own. A staff member opening the
 * client area is sent to the admin; to see a client's dashboard they use "Login as client" (Admin > Clients).
 * The Security page stays open to staff (two-factor set-up, and the admin may require it).
 */
class ClientAreaOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->isStaff() && Route::has('admin.dashboard')
            && ! $request->routeIs('dashboard.security', 'dashboard.security.*')) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
