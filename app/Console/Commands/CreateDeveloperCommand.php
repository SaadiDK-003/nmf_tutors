<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\TemporaryPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateDeveloperCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nmf:create-developer
                            {email : Login email (must be listed in DEV_PORTAL_EMAILS)}
                            {--name= : Display name (defaults from email)}
                            {--password= : Exact password (otherwise a temporary one is generated)}
                            {--force : Skip confirmation}';

    /**
     * @var string
     */
    protected $description = 'Create a hidden developer portal user (role=developer). Admins cannot see them in People.';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provide a valid email address.');

            return self::FAILURE;
        }

        $allowlist = config('nmf.developer_portal_emails', []);

        if (! in_array($email, $allowlist, true)) {
            $this->error("{$email} is not on DEV_PORTAL_EMAILS.");
            $this->line('Add it comma-separated in .env, then run: php artisan config:clear');
            $this->line('Example: DEV_PORTAL_EMAILS=dev.saadahmad@gmail.com,new.dev@example.com');

            return self::FAILURE;
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            if ($existing->isDeveloper()) {
                $this->warn("Developer already exists for {$email} (id {$existing->id}).");
                $this->line('Use nmf:reset-temporary-password if you need a new password.');

                return self::SUCCESS;
            }

            $this->error("{$email} already belongs to a {$existing->role->value} account. Refusing to convert it.");

            return self::FAILURE;
        }

        $nameOption = $this->option('name');
        $name = is_string($nameOption) && trim($nameOption) !== ''
            ? trim($nameOption)
            : Str::of($email)->before('@')->replace(['.', '_', '-'], ' ')->title()->toString();

        $providedPassword = $this->option('password');
        $providedPassword = is_string($providedPassword) ? trim($providedPassword) : '';
        $usingProvidedPassword = $providedPassword !== '';
        $password = $usingProvidedPassword ? $providedPassword : TemporaryPassword::generate();
        $mustChangePassword = ! $usingProvidedPassword;

        $this->table(
            ['Field', 'Value'],
            [
                ['Name', $name],
                ['Email', $email],
                ['Role', Role::Developer->value],
                ['Allowlisted', 'yes'],
                ['Must change after login', $mustChangePassword ? 'yes' : 'no'],
            ],
        );

        if (! $this->option('force') && ! $this->confirm("Create hidden developer for {$email}?", true)) {
            $this->warn('Cancelled.');

            return self::SUCCESS;
        }

        $user = User::query()->forceCreate([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => Role::Developer,
            'admin_role' => null,
            'registration_status' => null,
            'is_active' => true,
            'must_change_password' => $mustChangePassword,
            'email_verified_at' => now(),
        ]);

        $this->info("Developer created (id {$user->id}).");
        $this->line("Password: {$password}".($mustChangePassword ? ' (temporary — change on first login)' : ' (no forced change)'));
        $this->line('They will not appear in admin People / Accounts lists.');

        return self::SUCCESS;
    }
}
