<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecurityController extends Controller
{
    /**
     * Authenticated session probe used by the front end and monitoring.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'authenticated' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ],
            'guards' => [
                'web' => true,
                'role_isolated' => true,
                'account_active' => $user->isActive(),
            ],
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        if (! $request->user()) {
            return response()->json([
                'authenticated' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return response()->json([
            'authenticated' => true,
            'role' => $request->user()->role->value,
            'is_active' => $request->user()->isActive(),
            'csrf' => true,
            'secure_cookie' => $request->secure() || ! app()->environment('production'),
        ]);
    }
}
