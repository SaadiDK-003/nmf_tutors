<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminRole;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class AdminDirectoryController extends Controller
{
    public function index(): Response
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $admins = User::query()
            ->where('role', Role::Admin)
            ->where(function ($query): void {
                $query->whereNull('admin_role')
                    ->orWhere('admin_role', AdminRole::Super);
            })
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'admin_role_label' => $user->adminRoleLabel(),
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Admins', [
            'admins' => $admins,
        ]);
    }
}
