<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminProfileRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AdminProfileController extends Controller
{
    public function edit(): Response
    {
        $user = auth()->user();

        return Inertia::render('Admin/Profile', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'admin_role_label' => $user->adminRoleLabel(),
            ],
        ]);
    }

    public function update(UpdateAdminProfileRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();

        $before = [
            'name' => $user->name,
            'email' => $user->email,
        ];

        $data = $request->safe()->only(['name', 'email']);

        if (filled($request->input('password'))) {
            $data['password'] = $request->input('password');
        }

        $user->fill($data);
        $user->save();

        $audit->log($user, 'admin.profile.updated', $user, [
            'before' => $before,
            'after' => [
                'name' => $user->name,
                'email' => $user->email,
                'password_changed' => filled($request->input('password')),
            ],
        ]);

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'Your profile was updated.');
    }
}
