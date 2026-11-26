<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->orderBy('id')
            ->get(['id', 'email', 'notification_email'])
            ->each(function (object $row): void {
                $email = strtolower(trim((string) $row->email));
                $notificationEmail = $row->notification_email;

                if (is_string($notificationEmail)) {
                    $notificationEmail = strtolower(trim($notificationEmail));
                    if ($notificationEmail === '') {
                        $notificationEmail = null;
                    }
                }

                if ($row->email === $email && $row->notification_email === $notificationEmail) {
                    return;
                }

                DB::table('users')->where('id', $row->id)->update([
                    'email' => $email,
                    'notification_email' => $notificationEmail,
                ]);
            });
    }

    public function down(): void
    {
        // Irreversible: original casing is not retained.
    }
};
