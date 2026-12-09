<?php

namespace App\Http\Middleware;

use App\Support\FeaturePhase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeaturePhase
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, int $phase): Response
    {
        if (FeaturePhase::atLeast($phase)) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'That area is not available in the current portal phase.',
            ], 403);
        }

        if ($request->user()) {
            return redirect()
                ->route('dashboard')
                ->with('status', 'That area is not available in the current portal phase.');
        }

        return redirect()->route('login');
    }
}
