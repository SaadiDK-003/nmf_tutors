<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(Request $request): Response
    {
        $email = null;
        $candidate = $request->query('email');

        if (is_string($candidate) && $candidate !== '') {
            $validator = Validator::make(
                ['email' => $candidate],
                ['email' => ['required', 'email', 'max:255']],
            );

            if ($validator->passes()) {
                $email = $validator->validated()['email'];
            }
        }

        return Inertia::render('Auth/Login', [
            'showDemoLogins' => (bool) config('nmf.test_mode'),
            'email' => $email,
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        if ($request->user()?->must_change_password) {
            return redirect()->route('password.force-change');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
