<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsCurrent
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            $isApi = $request->is('api/*') || $request->expectsJson();

            if ($isApi) {
                if ($request->routeIs(
                    'api.v1.auth.logout',
                    'api.v1.auth.me',
                    'api.v1.auth.password.update',
                    'api.v1.auth.password.forgot',
                    'api.v1.auth.password.reset',
                )) {
                    return $next($request);
                }

                return response()->json([
                    'message' => 'You must change your password before continuing.',
                    'must_change_password' => true,
                ], 409);
            }

            if (! $request->routeIs('password.force-change', 'password.force-change.store', 'logout')) {
                return redirect()->route('password.force-change');
            }
        }

        return $next($request);
    }
}
