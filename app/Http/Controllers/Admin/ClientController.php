<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\MassMailMessage;
use App\Models\AuditLog;
use App\Models\EmailLog;
use App\Models\User;
use App\Support\AdminTable;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = AdminTable::perPage($request);

        return view('admin.clients.index', [
            'q' => trim((string) $request->query('q')),
            'perPage' => $perPage,
            'perPageOptions' => AdminTable::perPageOptions(),
            'clients' => $this->filteredQuery($request)->paginate($perPage)->withQueryString(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request);
        Audit::log('client.exported', null, ['filters' => $request->only(['q', 'role'])]);

        // Never export passwords, 2FA secrets, or support PINs in CSV spreadsheets.
        return AdminTable::streamCsv(
            'clients-'.now()->format('Y-m-d').'.csv',
            [
                'Client #', 'Name', 'Email', 'Company', 'Phone', 'Account Type', 'GSTIN',
                'Location', 'Role', 'Status', 'Active Services', 'Active Domains',
                'Wallet Balance', 'Wallet Currency', 'Joined',
            ],
            function () use ($query) {
                foreach ($query->cursor() as $client) {
                    yield [
                        $client->client_number ? '#'.$client->client_number : '',
                        $client->name,
                        $client->email,
                        $client->company ?? '',
                        $client->phone ?? '',
                        User::ACCOUNT_TYPES[$client->account_type] ?? 'Personal',
                        $client->gstin ?? '',
                        $client->stateName() ?? $client->country ?? '',
                        $client->staffRoleName(),
                        $client->status,
                        (int) $client->services_count,
                        (int) $client->domains_count,
                        number_format((float) ($client->wallet_balance ?? 0), 2, '.', ''),
                        $client->wallet_currency ?? '',
                        $client->created_at?->toDateString() ?? '',
                    ];
                }
            }
        );
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bulk_action' => ['required', Rule::in(['activate', 'deactivate', 'close'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Select at least one client first.',
        ]);

        $targetStatus = match ($data['bulk_action']) {
            'activate' => 'active',
            'deactivate' => 'inactive',
            'close' => 'closed',
        };

        $users = User::whereIn('id', $data['ids'])->get();
        $updated = 0;
        $skipped = 0;

        foreach ($users as $client) {
            if ($client->is($request->user())) {
                $skipped++;
                continue;
            }
            if ($client->isAdministrator() && $targetStatus !== 'active' && User::activeAdministrators()->count() <= 1) {
                $skipped++;
                continue;
            }
            if ($client->status !== $targetStatus) {
                $client->forceFill(['status' => $targetStatus])->save();
            }
            $updated++;
        }

        Audit::log('client.bulk_action', null, [
            'action' => $data['bulk_action'],
            'selected' => $users->count(),
            'updated' => $updated,
            'skipped' => $skipped,
        ]);

        $msg = "Updated {$updated} ".str('account')->plural($updated)." to {$targetStatus}.";
        if ($skipped > 0) {
            $msg .= " {$skipped} skipped (self or last active administrator protected).";
        }

        return back()->with($updated > 0 ? 'status' : 'error', $msg);
    }

    /**
     * "Verify a caller": staff type the 6-digit support PIN the client reads out. Posted (never in a URL or a log),
     * exact match only; the audit line records who looked up which client, not the PIN.
     */
    public function pin(Request $request): RedirectResponse
    {
        $pin = $request->validate(['pin' => ['required', 'digits:6']], ['pin.digits' => 'A support PIN has 6 digits.'])['pin'];
        $client = User::where('support_pin', $pin)->first();
        if (! $client) {
            Audit::log('client.pin_lookup', null, ['found' => false]);

            return back()->withErrors(['pin' => 'No client has this support PIN. Ask the caller to read it again from their client area.']);
        }
        Audit::log('client.pin_lookup', $client, ['found' => true]);

        return redirect()->route('admin.clients.show', $client)
            ->with('status', 'Support PIN verified: this caller is '.$client->name.($client->clientLabel() ? ' ('.$client->clientLabel().')' : '').'.');
    }

    public function create(): View
    {
        return view('admin.clients.create');
    }

    /** Staff add a client account (phone orders, migrations). The new password is shown once on the next page. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'account_type' => ['required', \Illuminate\Validation\Rule::in(array_keys(User::ACCOUNT_TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9 ()-]{5,19}$/'],
            'company' => ['nullable', 'required_if:account_type,business', 'string', 'max:120'],
            'gstin' => ['nullable', new \App\Rules\Gstin],
            'password' => ['nullable', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
        ], [
            'email.unique' => 'An account with this email already exists.',
            'company.required_if' => 'Enter the company name for a business account.',
            'password.regex' => 'Use letters and numbers in the password.',
            'phone.regex' => 'Enter the phone with country code, digits only, e.g. +91 98765 43210.',
        ]);

        $generated = blank($data['password'] ?? null);
        $password = $generated ? \Illuminate\Support\Str::password(14, symbols: false) : $data['password'];
        $user = User::create([
            'account_type' => $data['account_type'], 'name' => $data['name'], 'email' => strtolower($data['email']),
            'phone' => $data['phone'] ?? null, 'company' => $data['company'] ?? null,
            'gstin' => isset($data['gstin']) ? strtoupper($data['gstin']) : null, 'password' => $password,
        ]);
        // Added by staff: the email is trusted, so the sign-up email code is not asked.
        $user->forceFill(['email_verified_at' => now()])->save();
        Audit::log('client.created', $user, ['via' => 'admin']);

        return redirect()->route('admin.clients.show', $user)
            ->with('status', "Client #{$user->client_number} added.")
            ->with('new_client_password', $generated ? $password : null);
    }

    public function show(User $user): View
    {
        $emailLogs = $user->emailLogs()->with('sentBy:id,name')->latest('id')->limit(30)->get();
        $activityLogs = AuditLog::with('user:id,name')
            ->where(fn ($q) => $q->where('user_id', $user->id)
                ->orWhere(fn ($s) => $s->where('subject_type', (new User)->getMorphClass())->where('subject_id', $user->id)))
            ->latest('id')
            ->limit(30)
            ->get();

        return view('admin.clients.show', [
            'client' => $user->load(['services' => fn ($q) => $q->latest(), 'domains' => fn ($q) => $q->latest()]),
            'invoices' => $user->invoices()->latest('id')->limit(20)->get(),
            'tickets' => $user->tickets()->latest('id')->limit(10)->get(),
            'emailLogs' => $emailLogs,
            'activityLogs' => $activityLogs,
            'walletLines' => $user->walletTransactions()->limit(5)->get(),
            'walletCurrency' => $user->wallet_currency ?? app(\App\Services\Billing\BillingService::class)->currencyFor($user),
        ]);
    }

    public function resendEmail(Request $request, User $user, EmailLog $emailLog): RedirectResponse
    {
        abort_unless($emailLog->user_id === $user->id || strcasecmp($emailLog->to_email, $user->email) === 0, 404);

        $staff = $request->user();
        Mail::to($user->email)->send(new MassMailMessage(
            $emailLog->subject,
            $emailLog->body,
            $staff->id,
            'ResentEmail'
        ));

        EmailLog::create([
            'user_id' => $user->id,
            'to_email' => strtolower($user->email),
            'subject' => $emailLog->subject,
            'body' => $emailLog->body,
            'mailable' => 'ResentEmail',
            'status' => 'queued',
            'sent_by_id' => $staff->id,
            'created_at' => now(),
        ]);

        Audit::log('client.email_resent', $user, ['email_log_id' => $emailLog->id, 'subject' => $emailLog->subject]);

        return redirect()->to(route('admin.clients.show', $user).'#emails')
            ->with('status', 'Email queued to resend to '.$user->email.'.');
    }

    /** Name, email, phone and billing address, so staff can complete a client they created before ordering for them. */
    public function updateDetails(\App\Http\Requests\AdminClientDetailsRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'client', 404);
        $email = strtolower($request->validated('email'));
        $changed = array_keys(array_diff_assoc(
            array_map('strval', $request->billingDetails() + ['email' => $email]),
            array_map('strval', $user->only([...array_keys($request->billingDetails()), 'email'])),
        ));
        $user->update($request->billingDetails() + ['email' => $email]);
        Audit::log('client.details_updated', $user, ['changed' => $changed]);

        return redirect()->to(route('admin.clients.show', $user).'#details')->with('status', 'Client details saved. New invoices use this address.');
    }

    /** Account status (clients.edit) and, with staff.manage, the role. */
    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'status' => ['required', Rule::in(['active', 'inactive', 'closed'])],
        ]);
        if ($data['role'] !== $user->role) {
            // Giving or taking staff access is a Team permission (roles are assigned at /{admin}/staff).
            abort_unless($request->user()->hasPermission('staff.manage'), 403, 'Your role cannot change staff access.');
        }
        if ($user->is($request->user()) && ($data['role'] !== $user->role || $data['status'] !== 'active')) {
            return back()->with('error', 'You cannot change your own access here.');
        }
        if ($user->isAdministrator() && ($data['role'] !== 'admin' || $data['status'] !== 'active') && User::activeAdministrators()->count() <= 1) {
            return back()->with('error', 'At least one active administrator must remain.');
        }
        $user->forceFill($data)->save();
        Audit::log('user.updated', $user, $data);

        return back()->with('status', 'Account updated.');
    }

    private function filteredQuery(Request $request): Builder
    {
        $q = trim((string) $request->query('q'));

        return User::search($q) // name, email, company, GSTIN, phone, domain, client number, support PIN
            ->when($request->query('role'), fn ($query, $role) => $query->where('role', $role))
            ->withCount(['services' => fn ($s) => $s->where('status', 'active'), 'domains' => fn ($d) => $d->where('status', 'active')])
            ->latest('id');
    }
}
