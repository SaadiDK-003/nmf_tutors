<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $role = $request->query('role');

        $users = User::query()
            ->withoutDevelopers()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->when(is_string($role) && $role !== '' && $role !== 'all', function ($query) use ($role) {
                $query->where('role', Role::from($role));
            })
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'name', 'email', 'role', 'admin_role', 'is_active', 'registration_status'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'admin_role' => $user->admin_role?->value,
                'is_active' => $user->is_active,
                'registration_status' => $user->registration_status?->value,
                'can_toggle_active' => $this->canToggleActive($request->user(), $user),
            ])
            ->values();

        return response()->json([
            'users' => $users,
        ]);
    }

    public function activate(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        abort_unless($this->canToggleActive($request->user(), $user), 403);

        $user->activate();

        $audit->log($request->user(), 'user.activated', $user, [
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->role,
        ]);

        return response()->json([
            'message' => 'Account activated.',
            'user' => [
                'id' => $user->id,
                'is_active' => true,
            ],
        ]);
    }

    public function deactivate(Request $request, User $user, AuditLogger $audit): JsonResponse
    {
        abort_unless($this->canToggleActive($request->user(), $user), 403);

        $user->deactivate();

        $audit->log($request->user(), 'user.deactivated', $user, [
            'email' => $user->email,
            'role' => $user->role?->value ?? $user->role,
        ]);

        return response()->json([
            'message' => 'Account deactivated.',
            'user' => [
                'id' => $user->id,
                'is_active' => false,
            ],
        ]);
    }

    protected function canToggleActive(?User $actor, User $target): bool
    {
        if (! $actor?->isAdmin() || $target->is($actor)) {
            return false;
        }

        if (! $target->isAdmin()) {
            return true;
        }

        return $actor->canManageStaff() && $target->isSupportStaff();
    }
}
