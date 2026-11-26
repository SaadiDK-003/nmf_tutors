<?php

namespace App\Http\Middleware;

use App\Support\FeaturePhase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePublicSiteEnabled
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (FeaturePhase::publicSiteAvailable()) {
            return $next($request);
        }

        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('login');
    }
}
