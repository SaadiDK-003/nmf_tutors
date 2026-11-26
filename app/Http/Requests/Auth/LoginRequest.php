<?php

namespace App\Http\Requests\Auth;

use App\Enums\RegistrationStatus;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('email') && is_string($this->input('email'))) {
            $merge['email'] = Str::lower(preg_replace('/\s+/', '', $this->input('email')) ?? '');
        }

        // Mobile WhatsApp/email paste often includes accidental surrounding whitespace.
        if ($this->has('password') && is_string($this->input('password'))) {
            $merge['password'] = trim($this->input('password'));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $remember = $this->boolean('remember');
        $email = (string) $this->input('email');
        $password = (string) $this->input('password');

        // Case-insensitive email lookup: SQLite (and some MySQL collations) treat
        // Auth::attempt email matching as case-sensitive, while prepareForValidation
        // lowercases the input. Mixed-case rows in users.email then always fail.
        $user = User::query()->whereRaw('LOWER(email) = ?', [Str::lower($email)])->first();

        $authenticated = $user !== null && Hash::check($password, $user->getAuthPassword());

        if ($authenticated) {
            Auth::login($user, $remember);
        }

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isActive()) {
            Auth::logout();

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

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
