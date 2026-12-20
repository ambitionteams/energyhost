<?php

namespace App\Http\Controllers;

use App\Services\Cart\Cart;
use App\Services\Domains\DomainAvailability;
use App\Services\Pricing\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DomainController extends Controller
{
    /** GET /domains: search + full TLD price table. */
    public function index(PricingService $pricing): View
    {
        return view('pages.domains', ['tlds' => $pricing->tlds()]);
    }

    /**
     * GET /domains/search?q=myshop.in: server-rendered results (works without JS), like the original EnergyHost search.
     * The exact name first, then the same name on the popular extensions. "myshop" alone searches .com.
     */
    public function search(Request $request, DomainAvailability $availability, PricingService $pricing, Cart $cart): View
    {
        $q = trim((string) $request->query('q', ''));
        $domain = $q !== '' ? DomainAvailability::normalise($q) : null;
        if ($domain && ! str_contains($domain, '.')) {
            $domain .= '.com';
        }
        $split = $domain ? $availability->split($domain) : null;
        if ($domain && (! $split || str_contains($split[0], '.'))) {
            $split = null;
        }

        $results = [];
        $exact = null;
        if ($split) {
            [$label, $tld] = $split;
            $exact = $label.'.'.$tld;
            $popular = config('energyhost.domains.popular_tlds', []);
            $targets = array_values(array_unique(array_merge([$exact], array_map(fn ($t) => $label.'.'.$t, array_filter($popular, fn ($t) => $pricing->tld($t))))));
            $manual = config('ambition.domains.manual_tlds', []);
            foreach ($availability->checkMany(array_slice($targets, 0, 13)) as $r) {
                $r['manual'] = in_array($r['tld'], $manual, true);
                $r['register'] = $r['tld'] ? $pricing->tldAmounts($r['tld'], 'register') : [];
                $r['renew'] = $r['tld'] ? $pricing->tldAmounts($r['tld'], 'renew') : [];
                $r['price'] = $r['tld'] ? $pricing->tldPrice($r['tld']) : null;
                $results[$r['domain']] = $r;
            }
        }

        $inCart = array_column(array_filter($cart->lines(), fn ($l) => $l['type'] === 'domain'), 'domain');

        return view('pages.domain-search', [
            'q' => $q,
            'invalid' => $q !== '' && ! $split,
            'exact' => $exact,
            'label' => $split[0] ?? null,
            'results' => $results,
            'inCart' => $inCart,
            'cartLines' => $cart->lines(),
        ]);
    }

    /**
     * GET /domains/check?domain=example.in   -> that domain
     * GET /domains/check?domain=example      -> the name across featured TLDs (checked concurrently)
     * JSON only; the search component renders results client-side.
     */
    public function check(Request $request, DomainAvailability $availability, PricingService $pricing): JsonResponse
    {
        $request->validate(['domain' => ['required', 'string', 'max:253']]);

        $domain = DomainAvailability::normalise($request->string('domain'));
        if (! $domain) {
            return response()->json(['message' => 'Use letters, numbers and hyphens only, like mybrand.in.'], 422);
        }

        $targets = str_contains($domain, '.')
            ? [$domain]
            : array_map(fn ($t) => $domain.'.'.$t['tld'], $pricing->tlds(featuredOnly: true));

        $results = array_map(function (array $r) use ($pricing) {
            if ($r['tld']) {
                $r['register'] = $pricing->tldAmounts($r['tld'], 'register');
                $r['renew'] = $pricing->tldAmounts($r['tld'], 'renew');
            }

            return $r;
        }, $availability->checkMany(array_slice($targets, 0, 12)));

        return response()->json([
            'query' => $domain,
            'currency' => $pricing->currency(),
            'results' => $results,
        ]);
    }
}
