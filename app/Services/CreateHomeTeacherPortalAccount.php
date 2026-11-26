<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\HomeTeacher;
use App\Models\User;
use App\Notifications\TeacherPortalAccountCreatedNotification;
use App\Support\TemporaryPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateHomeTeacherPortalAccount
{
    /**
     * Create an approved teacher portal user linked to a homepage profile.
     *
     * @return array{user: User, temporary_password: string}
     */
    public function handle(HomeTeacher $homeTeacher, string $email): array
    {
        if ($homeTeacher->user_id !== null) {
            throw ValidationException::withMessages([
                'create_account' => 'This homepage teacher already has a portal account.',
            ]);
        }

        $email = Str::lower(trim($email));

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'That email is already used by another account.',
            ]);
        }

        $temporaryPassword = TemporaryPassword::generate();

        $result = DB::transaction(function () use ($homeTeacher, $email, $temporaryPassword) {
            $user = User::query()->forceCreate([
                'name' => $homeTeacher->name,
                'email' => $email,
                'password' => $temporaryPassword,
                'role' => Role::Teacher,
                'is_active' => true,
                'registration_status' => RegistrationStatus::Approved,
                'subjects' => $homeTeacher->subjects,
                'qualifications' => $homeTeacher->qualifications,
                'experience' => $homeTeacher->experience,
                'must_change_password' => true,
                'email_verified_at' => now(),
            ]);

            $homeTeacher->forceFill(['user_id' => $user->id])->save();

            return $user;
        });

        $result->notify(
            (new TeacherPortalAccountCreatedNotification($temporaryPassword))->afterCommit(),
        );

        return [
            'user' => $result,
            'temporary_password' => $temporaryPassword,
        ];
    }
}
