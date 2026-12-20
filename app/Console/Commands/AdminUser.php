<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Creates a staff account or changes a user's role (the first administrator is made here).
 * New accounts get a generated password of letters and digits only (no symbols to mistype); --password sets your own
 * (asked privately when given without a value), --reset-password gives an existing account a new one.
 */
class AdminUser extends Command
{
    protected $signature = 'admin:user {email} {--role=admin : client, support, billing or admin} {--name= : Name for a new account}
        {--password= : Your own password (8+ characters, letters and numbers); leave the value out to be asked privately}
        {--reset-password : Give an existing account a new password}';

    protected $description = 'Create a staff account or change a user\'s role';

    public function handle(): int
    {
        $role = (string) $this->option('role');
        if (! array_key_exists($role, User::ROLES)) {
            $this->error('Role must be one of: '.implode(', ', array_keys(User::ROLES)));

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();
        $own = $this->input->hasParameterOption('--password');
        $password = null;
        if ($own) {
            $password = (string) ($this->option('password') ?? '');
            if ($password === '') {
                $password = (string) $this->secret('Password (8+ characters, letters and numbers)');
            }
            if (mb_strlen($password) < 8 || ! preg_match('/[A-Za-z]/', $password) || ! preg_match('/\d/', $password)) {
                $this->error('The password needs at least 8 characters, with letters and numbers.');

                return self::FAILURE;
            }
        } elseif (! $user || $this->option('reset-password')) {
            $password = $this->generate();
        }

        if (! $user) {
            $user = User::create(['email' => $email, 'name' => $this->option('name') ?: Str::before($email, '@'), 'password' => $password]);
        } elseif ($password !== null) {
            $user->forceFill(['password' => $password])->save();
            Audit::log('user.password_reset', $user, ['via' => 'console']);
        }
        if ($this->option('name')) {
            $user->forceFill(['name' => $this->option('name')]);
        }
        $user->forceFill(['role' => $role, 'status' => 'active', 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        Audit::log('user.role_changed', $user, ['role' => $role, 'via' => 'console']);

        $this->info("{$email} is now ".User::ROLES[$role].'.');
        if ($password !== null && ! $own) {
            $this->newLine();
            $this->line('  Email:    '.$email);
            $this->line('  Password: '.$password);
            $this->newLine();
            $this->line('Copy the password exactly (letters and digits only). Change it after you log in.');
        } elseif ($own) {
            $this->line('Password set.');
        }
        if (config('admin.require_two_factor') && $role !== 'client') {
            $this->line('Two-factor is required for the admin: after logging in you will be asked to set it up with an authenticator app.');
        }

        return self::SUCCESS;
    }

    /** 16 letters and digits, at least one of each kind, without look-alikes (0/O, 1/l/I). */
    private function generate(): string
    {
        $pools = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789'];
        do {
            $password = '';
            for ($i = 0; $i < 16; $i++) {
                $pool = $pools[random_int(0, 2)];
                $password .= $pool[random_int(0, strlen($pool) - 1)];
            }
        } while (! preg_match('/[A-Z]/', $password) || ! preg_match('/[a-z]/', $password) || ! preg_match('/\d/', $password));

        return $password;
    }
}
