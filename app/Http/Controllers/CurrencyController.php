<?php

namespace App\Http\Controllers;

use App\Services\Pricing\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** No-JS fallback for the currency switcher (the JS version updates prices in place). */
class CurrencyController extends Controller
{
    public function __invoke(Request $request, string $code, PricingService $pricing): RedirectResponse
    {
        abort_unless($pricing->isCurrency($code), 404);
        $code = strtoupper($code);

        $request->session()->put('currency', $code);

        // Only back to a page of this site: a forged Referer must not turn this into an open redirect.
        $back = url()->previous();
        $target = parse_url($back, PHP_URL_HOST) === $request->getHost() ? $back : route('home');

        return redirect()->to($target)
            ->withCookie(cookie()->forever(config('ambition_pricing.currency_cookie'), $code, httpOnly: false));
    }
}
