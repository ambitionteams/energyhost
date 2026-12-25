<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillingCycle;
use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\DomainTld;
use App\Models\HostingPlan;
use App\Models\Server;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pricing Manager: every plan's prices per currency and cycle, specs and provisioning package, plus TLD
 * register/renew/transfer rates and exchange rates, on one screen. Prices are entered per month (per year for
 * yearly products such as SSL) and stored as cycle totals, as PricingService expects. Saves flush the pricing cache.
 */
class PricingController extends Controller
{
    public function index(): View
    {
        $groups = config('ambition_pricing.groups');
        // Only plans the catalogue sells (config/ambition_pricing.php). Retired plans a client service still uses stay in
        // the database for renewals but are hidden here (migration 2026_12_16_000004 deleted the unused ones).
        $catalogue = array_keys(app(\App\Services\Pricing\CatalogCompiler::class)->fromConfig()['plans']);
        $all = HostingPlan::with('prices')->orderBy('sort_order')->get();
        // Catalogue plans + plans staff added here ("Add a plan", custom = true).
        $shown = $all->filter(fn (HostingPlan $p) => $p->custom || in_array($p->slug, $catalogue, true));
        $plans = $shown->groupBy('group');
        $hiddenRetired = $all->count() - $shown->count();
        $currencies = Currency::orderByDesc('is_default')->orderBy('sort_order')->get();

        return view('admin.pricing', [
            'groups' => array_intersect_key($groups, $plans->all()) + array_diff_key($plans->all(), $groups),
            'groupNames' => $groups,
            'plans' => $plans,
            'currencies' => $currencies,
            'cycles' => BillingCycle::cases(),
            'hiddenRetired' => $hiddenRetired,
            'tlds' => DomainTld::with('prices')->orderBy('sort_order')->orderBy('tld')->get(),
            // vps = a virtual machine on a VPS node (server_package = the panel plan id, see VpsManager::packageFor).
            // Package names loaded from each panel ("Load packages" at /{admin}/servers): the plan's package becomes a select.
            'serverPackages' => Server::packagesByModule(),
            'agents' => collect(config('energyhost.agent_list'))->mapWithKeys(fn ($a) => [$a[0] => $a[1]])->all(),
            'modules' => Server::MODULES + [\App\Services\Provisioning\Provisioner::VPS_MODULE => ['label' => 'VPS node (Virtualizor / Proxmox / SolusVM / KVM)']],
        ]);
    }

    public function plans(Request $request, string $group): RedirectResponse
    {
        $plans = HostingPlan::where('group', $group)->with('prices')->get()->keyBy('id');
        abort_if($plans->isEmpty(), 404);
        $codes = Currency::pluck('code')->all();
        $cycles = array_column(BillingCycle::cases(), 'value');

        $data = $request->validate([
            'plans' => ['required', 'array'],
            'plans.*.name' => ['required', 'string', 'max:60'],
            'plans.*.tagline' => ['nullable', 'string', 'max:160'],
            'plans.*.free_domain' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9., ]+$/'],
            'plans.*.server_module' => ['nullable', Rule::in([...array_keys(Server::MODULES), \App\Services\Provisioning\Provisioner::VPS_MODULE])],
            'plans.*.server_package' => ['nullable', 'string', 'max:64'],
            'plans.*.resources' => ['nullable', 'string', 'max:4000'],
            'plans.*.features' => ['nullable', 'string', 'max:4000'],
            'plans.*.prices' => ['array'],
            'plans.*.prices.*' => ['array'],
            'plans.*.prices.*.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'plans.*.prices.*.*.renewal' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ]);
        $perYear = (config("ambition_pricing.groups.{$group}.per") ?? 'month') === 'year';

        DB::transaction(function () use ($data, $plans, $codes, $cycles, $perYear, $request) {
            foreach ($data['plans'] as $id => $input) {
                $plan = $plans->get((int) $id);
                if (! $plan) {
                    continue;
                }
                $plan->update([
                    'name' => $input['name'],
                    'tagline' => $input['tagline'] ?? null,
                    'free_domain' => ($input['free_domain'] ?? null) ? implode(',', array_map(fn ($t) => '.'.ltrim($t, '.'), array_filter(preg_split('/[\s,]+/', strtolower($input['free_domain']))))) : null,
                    'is_active' => $request->boolean("plans.{$id}.is_active"),
                    'is_featured' => $request->boolean("plans.{$id}.is_featured"),
                    'server_module' => $input['server_module'] ?? null,
                    'server_package' => $input['server_package'] ?? null,
                    'resources' => $this->parseResources($input['resources'] ?? '') ?: $plan->resources,
                ] + (array_key_exists('features', $input) ? ['features' => $this->lines($input['features'] ?? '')] : []));

                foreach ($input['prices'] ?? [] as $code => $byCycle) {
                    foreach ((array) $byCycle as $cycle => $amounts) {
                        if (! in_array($code, $codes, true) || ! in_array($cycle, $cycles, true)) {
                            continue;
                        }
                        $units = BillingCycle::from($cycle)->months() / ($perYear ? 12 : 1);
                        $row = $plan->prices->first(fn ($p) => $p->currency_code === $code && $p->billing_cycle === BillingCycle::from($cycle));
                        $price = $amounts['price'] ?? null;
                        $renewal = $amounts['renewal'] ?? null;

                        if ($price === null || $price === '') {
                            $row?->delete(); // empty = cycle not offered in this currency (auto-converted if the default has it)

                            continue;
                        }
                        $values = [
                            'price' => round((float) $price * $units, 2),
                            'renewal_price' => round((float) ($renewal !== null && $renewal !== '' ? $renewal : $price) * $units, 2),
                        ];
                        $row ? $row->update($values) : $plan->prices()->create($values + ['currency_code' => $code, 'billing_cycle' => $cycle]);
                    }
                }
            }
        });
        Audit::log('pricing.plans_updated', null, ['group' => $group, 'plans' => count($data['plans'])]);

        return redirect()->to(route('admin.pricing').'#group-'.$group)->with('status', ($this->groupName($group)).' saved. The site shows the new prices now.');
    }

    /**
     * Add a plan to a group: name, monthly price in the default currency (monthly and yearly at the same rate, renewal the
     * same; other currencies convert with the exchange rate until staff type their own), features and server specs.
     * It starts on sale and appears on the group's page; edit or switch it off in the group above like any plan.
     */
    public function addPlan(Request $request): RedirectResponse
    {
        $groups = config('ambition_pricing.groups');
        $agents = array_column(config('energyhost.agent_list'), 0);
        $data = $request->validateWithBag('plan', [
            'group' => ['required', Rule::in(array_keys($groups))],
            'agent' => ['nullable', 'required_if:group,agent', Rule::in($agents)],
            'name' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'price' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'features' => ['nullable', 'string', 'max:4000'],
            'resources' => ['nullable', 'string', 'max:4000'],
            'server_module' => ['nullable', Rule::in([...array_keys(Server::MODULES), \App\Services\Provisioning\Provisioner::VPS_MODULE])],
            'server_package' => ['nullable', 'string', 'max:64'],
        ]);

        $group = $data['group'];
        $prefix = $group === 'agent' ? "agent-{$data['agent']}-" : "{$group}-";
        $slug = $prefix.\Illuminate\Support\Str::slug($data['name']);
        if ($slug === $prefix) {
            return back()->withErrors(['name' => 'Use letters or numbers in the name.'], 'plan')->withInput();
        }
        if (HostingPlan::where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => "A plan called {$slug} already exists. Pick another name."], 'plan')->withInput();
        }
        $default = Currency::where('is_default', true)->value('code') ?? config('ambition_pricing.default_currency', 'INR');
        $perYear = ($groups[$group]['per'] ?? 'month') === 'year';

        $plan = DB::transaction(function () use ($data, $group, $slug, $default, $perYear) {
            $plan = HostingPlan::create([
                'group' => $group,
                'slug' => $slug,
                'name' => $data['name'],
                'tagline' => $data['tagline'] ?? null,
                'features' => $this->lines($data['features'] ?? ''),
                'resources' => $this->parseResources($data['resources'] ?? '') ?: ($group === 'vps' || $group === 'agent' ? ['location' => 'India'] : []),
                'default_cycle' => $perYear ? 'annually' : 'monthly',
                'is_active' => true,
                'custom' => true,
                'is_featured' => false,
                'sort_order' => (int) HostingPlan::where('group', $group)->max('sort_order') + 1,
                'server_module' => $data['server_module'] ?? null,
                'server_package' => $data['server_package'] ?? null,
            ]);
            foreach ($perYear ? ['annually'] : ['monthly', 'annually'] as $cycle) {
                $units = BillingCycle::from($cycle)->months() / ($perYear ? 12 : 1);
                $total = round((float) $data['price'] * $units, 2);
                $plan->prices()->create(['currency_code' => $default, 'billing_cycle' => $cycle, 'price' => $total, 'renewal_price' => $total]);
            }

            return $plan;
        });
        Audit::log('pricing.plan_added', null, ['slug' => $plan->slug, 'group' => $group]);

        return redirect()->to(route('admin.pricing').'#group-'.$group)
            ->with('status', "{$plan->name} added to ".$this->groupName($group).' and on sale now.'
                .($plan->server_module && $plan->server_package ? ' Orders are set up automatically.' : ' Add a server package below to automate it.'));
    }

    /**
     * Domain prices are typed in the default currency only (owner, 2026-12-25). Saving one drops any price of that extension
     * set in another currency, so USD / EUR always follow the exchange rate (CatalogCompiler::fillMissingCurrencies).
     */
    public function tlds(Request $request): RedirectResponse
    {
        $default = Currency::where('is_default', true)->value('code') ?? 'INR';
        $data = $request->validate([
            'tlds' => ['required', 'array'],
            'tlds.*.prices.*.register' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'tlds.*.prices.*.renew' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'tlds.*.prices.*.transfer' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);
        $tlds = DomainTld::with('prices')->get()->keyBy('id');

        DB::transaction(function () use ($data, $tlds, $default, $request) {
            foreach ($data['tlds'] as $id => $input) {
                $tld = $tlds->get((int) $id);
                if (! $tld) {
                    continue;
                }
                $auto = $request->boolean("tlds.{$id}.auto_purchase");
                if ($auto !== (bool) $tld->auto_purchase) {
                    // Owner rule 3: paid registrations / renewals of this TLD go straight to the registrar API.
                    Audit::log('pricing.tld_auto_purchase', null, ['tld' => $tld->tld, 'auto_purchase' => $auto]);
                }
                $tld->update(['is_active' => $request->boolean("tlds.{$id}.is_active"), 'is_featured' => $request->boolean("tlds.{$id}.is_featured"), 'auto_purchase' => $auto]);
                $p = $input['prices'][$default] ?? null;
                if ($p === null) {
                    continue;
                }
                $tld->prices->where('currency_code', '!=', $default)->each->delete();
                $row = $tld->prices->firstWhere('currency_code', $default);
                if (($p['register'] ?? '') === '') {
                    $row?->delete();

                    continue;
                }
                $values = [
                    'register' => (float) $p['register'],
                    'renew' => (float) (($p['renew'] ?? '') !== '' ? $p['renew'] : $p['register']),
                    'transfer' => (float) (($p['transfer'] ?? '') !== '' ? $p['transfer'] : $p['register']),
                ];
                $row ? $row->update($values) : $tld->prices()->create($values + ['currency_code' => $default]);
            }
        });
        Audit::log('pricing.tlds_updated', null, ['tlds' => count($data['tlds'])]);

        return redirect()->to(route('admin.pricing').'#tlds')->with('status', 'Domain prices saved.');
    }

    public function addTld(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tld' => ['required', 'string', 'max:32', 'regex:/^\.?[a-z0-9]+(\.[a-z0-9]+)*$/i'],
            'category' => ['required', Rule::in(['popular', 'india', 'tech', 'new'])],
        ]);
        $name = strtolower(ltrim($data['tld'], '.'));
        if (DomainTld::where('tld', $name)->exists()) {
            return back()->withErrors(['tld' => ".{$name} is already in the list."], 'tld');
        }
        DomainTld::create(['tld' => $name, 'category' => $data['category'], 'is_active' => false, 'sort_order' => 999]);
        Audit::log('pricing.tld_added', null, ['tld' => $name]);

        return redirect()->to(route('admin.pricing').'#tlds')->with('status', ".{$name} added as inactive. Enter its prices, tick Active and save.");
    }

    public function currencies(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rates' => ['required', 'array'],
            'rates.*' => ['required', 'numeric', 'gt:0', 'max:100000'],
        ]);
        foreach (Currency::where('is_default', false)->get() as $currency) {
            if (isset($data['rates'][$currency->code])) {
                $currency->update(['exchange_rate' => $data['rates'][$currency->code]]);
            }
        }
        Audit::log('pricing.exchange_rates_updated', null, $data['rates']);

        return redirect()->to(route('admin.pricing').'#currencies')->with('status', 'Exchange rates saved.');
    }

    /** Non-empty trimmed lines (plan features). */
    private function lines(string $text): array
    {
        return array_values(array_filter(array_map(fn ($l) => mb_substr(trim($l), 0, 200), preg_split('/\R/', $text)), fn ($l) => $l !== ''));
    }

    /** "cpu: 2 cores" lines -> ['cpu' => '2 cores']. */
    private function parseResources(string $text): array
    {
        $out = [];
        foreach (preg_split('/\R/', $text) as $line) {
            if (preg_match('/^\s*([a-z0-9_]{1,32})\s*:\s*(.{1,200}?)\s*$/i', $line, $m)) {
                $out[strtolower($m[1])] = $m[2];
            }
        }

        return $out;
    }

    private function groupName(string $group): string
    {
        return config("ambition_pricing.groups.{$group}.name") ?? ucfirst($group);
    }
}
