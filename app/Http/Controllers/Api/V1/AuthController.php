<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\Api\V1\StudentUserResource;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $this->validatedLoginCredentials($request);
        $this->ensureIsNotRateLimited($credentials['email'], $request->ip());

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower($credentials['email'])])
            ->first();

        $authenticated = $user !== null && Hash::check($credentials['password'], $user->getAuthPassword());

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey($credentials['email'], $request->ip()));

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        if (! $user->isActive()) {
            $message = match ($user->registration_status) {
                RegistrationStatus::Pending => $user->isStudent()
                    ? 'Your student application is pending admin review.'
                    : 'Your teacher application is pending admin review.',
                RegistrationStatus::Rejected => $user->isStudent()
                    ? 'Your student application was not approved. Contact support for details.'
                    : 'Your teacher application was not approved. Contact support for details.',
                default => 'This account has been deactivated. Contact an administrator.',
            };

            throw ValidationException::withMessages([
                'email' => $message,
            ]);
        }

        if (! $user->isStudent() && ! $user->isTeacher() && ! $user->isAdmin()) {
            throw ValidationException::withMessages([
                'email' => 'This account cannot sign in to the mobile app.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($credentials['email'], $request->ip()));

        $user->tokens()->where('name', 'mobile')->delete();
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => (bool) $user->must_change_password,
            'user' => (new StudentUserResource($user))->resolve(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $accessToken = $user?->currentAccessToken();

        if ($accessToken instanceof PersonalAccessToken) {
            $accessToken->delete();
        } elseif ($user) {
            $user->tokens()->where('name', 'mobile')->delete();
        }

        return response()->json([
            'message' => 'Logged out.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => (new StudentUserResource($user))->resolve(),
            'must_change_password' => (bool) $user->must_change_password,
            'unread_notifications_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->must_change_password, 403);

        $validated = $request->validate([
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        return response()->json([
            'message' => 'Password updated.',
            'must_change_password' => false,
            'user' => (new StudentUserResource($user->fresh()))->resolve(),
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json([
            'message' => __($status),
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request): void {
                if (! $user->isActive()) {
                    throw ValidationException::withMessages([
                        'email' => 'This account has been deactivated.',
                    ]);
                }

                $user->forceFill([
                    'password' => Hash::make($request->string('password')->toString()),
                    'remember_token' => Str::random(60),
                    'must_change_password' => false,
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json([
            'message' => __($status),
        ]);
    }

    /**
     * @return array{email: string, password: string}
     */
    protected function validatedLoginCredentials(Request $request): array
    {
        $email = $request->input('email');
        $password = $request->input('password');

        if (is_string($email)) {
            $email = Str::lower(preg_replace('/\s+/', '', $email) ?? '');
        }

        if (is_string($password)) {
            $password = trim($password);
        }

        $request->merge([
            'email' => $email,
            'password' => $password,
        ]);

        /** @var array{email: string, password: string} $validated */
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        return $validated;
    }

    protected function ensureIsNotRateLimited(string $email, ?string $ip): void
    {
        $key = $this->throttleKey($email, $ip);

        if (! RateLimiter::tooManyAttempts($key, 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(string $email, ?string $ip): string
    {
        return Str::transliterate(Str::lower($email).'|'.($ip ?? ''));
    }
}
