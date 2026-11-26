<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductionAdminsSeeder extends Seeder
{
    /**
     * Upsert the two client Super Admin accounts used for production testing.
     *
     * Passwords come from env (never hard-coded in the repo):
     * - ADMIN_MOHSIN_PASSWORD
     * - ADMIN_FAIZAN_PASSWORD
     */
    public function run(): void
    {
        $mohsinPassword = (string) env('ADMIN_MOHSIN_PASSWORD', '');
        $faizanPassword = (string) env('ADMIN_FAIZAN_PASSWORD', '');

        if ($mohsinPassword === '' || $faizanPassword === '') {
            $this->command?->error(
                'Set ADMIN_MOHSIN_PASSWORD and ADMIN_FAIZAN_PASSWORD before seeding production admins.',
            );

            return;
        }

        $this->upsertAdmin(
            email: 'mohsin.zaki@nmftutors.com',
            name: 'Mohsin Zaki',
            password: $mohsinPassword,
        );

        $this->upsertAdmin(
            email: 'muhammad.faizan@nmftutors.com',
            name: 'Muhammad Faizan',
            password: $faizanPassword,
        );

        // Hide legacy demo logins from production use.
        User::query()
            ->whereIn('email', [
                'admin@nmf.test',
                'support@nmf.test',
                'teacher@nmf.test',
                'student@nmf.test',
            ])
            ->update([
                'is_active' => false,
                'deactivated_at' => now(),
            ]);

        $this->command?->info('Production admins ready: Mohsin Zaki, Muhammad Faizan.');
    }

    protected function upsertAdmin(string $email, string $name, string $password): void
    {
        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role' => Role::Admin,
                'admin_role' => AdminRole::Super,
                'is_active' => true,
                'deactivated_at' => null,
                'registration_status' => null,
            ],
        );
    }
}
