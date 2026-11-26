<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\PortalAccountApprovedNotification;
use App\Notifications\TeacherPortalAccountCreatedNotification;
use App\Support\TemporaryPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ResetTemporaryPasswordCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'nmf:reset-temporary-password
                            {email : Account email to reset}
                            {--password= : Use this exact password instead of generating one}
                            {--force-change : Require password change after login}
                            {--notify : Email the password to the user}
                            {--force : Skip confirmation}';

    /**
     * @var string
     */
    protected $description = 'Set or regenerate a portal password for a user (optionally keep it permanent).';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provide a valid email address.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("No user found for {$email}.");

            return self::FAILURE;
        }

        $providedPassword = $this->option('password');
        $providedPassword = is_string($providedPassword) ? trim($providedPassword) : '';
        $usingProvidedPassword = $providedPassword !== '';
        $mustChangePassword = (bool) $this->option('force-change') || ! $usingProvidedPassword;

        $this->table(
            ['Field', 'Value'],
            [
                ['ID', (string) $user->id],
                ['Name', $user->name],
                ['Email', $user->email],
                ['Role', $user->role->value],
                ['Active', $user->is_active ? 'yes' : 'no'],
                ['Registration', $user->registration_status?->value ?? 'n/a'],
                ['Must change after login', $mustChangePassword ? 'yes' : 'no'],
            ],
        );

        if (! $this->option('force') && ! $this->confirm("Update password for {$user->email}?", false)) {
            $this->warn('Cancelled.');

            return self::SUCCESS;
        }

        $password = $usingProvidedPassword ? $providedPassword : TemporaryPassword::generate();

        $user->forceFill([
            'password' => $password,
            'must_change_password' => $mustChangePassword,
        ])->save();

        if ($this->option('notify')) {
            try {
                if ($user->role === Role::Teacher && $user->homeTeacher()->exists()) {
                    $user->notify(new TeacherPortalAccountCreatedNotification($password));
                } else {
                    $roleLabel = $user->role === Role::Student ? 'student' : 'teacher';
                    $user->notify(new PortalAccountApprovedNotification($password, $roleLabel));
                }

                $this->info('Notification queued/sent.');
            } catch (\Throwable $exception) {
                $this->warn('Password was updated, but the email notification failed: '.$exception->getMessage());
            }
        }

        $this->newLine();
        $this->warn('Password ready (copy now):');
        $this->line($password);
        $this->newLine();

        if ($mustChangePassword) {
            $this->info('User must change this password after login.');
        } else {
            $this->info('User can keep using this password (no forced change).');
        }

        if (! Auth::attempt(['email' => $user->email, 'password' => $password])) {
            $this->error('Password was saved but Auth::attempt failed verification. Check hashing configuration.');

            return self::FAILURE;
        }

        Auth::logout();

        return self::SUCCESS;
    }
}
