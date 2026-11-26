<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_read_only_admins_directory(): void
    {
        $super = User::factory()->admin()->create(['name' => 'Alice Super']);
        $otherSuper = User::factory()->admin()->create(['name' => 'Bob Super']);
        $support = User::factory()->support()->create(['name' => 'Support Person']);
        User::factory()->teacher()->create(['name' => 'Hidden Teacher']);

        $this->actingAs($super)
            ->get('/admin/admins')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Admins', false)
                ->has('admins', 2)
                ->where('admins.0.name', 'Alice Super')
                ->where('admins.1.name', 'Bob Super')
                ->where('admins.0.admin_role_label', 'Super Admin')
                ->missing('canManageStaff'));

        $this->actingAs($support)
            ->get('/admin/admins')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Admins', false)
                ->has('admins', 2));
    }

    public function test_super_admins_are_listed_on_admins_page_but_not_on_accounts(): void
    {
        $super = User::factory()->admin()->create(['name' => 'Listed Super']);
        User::factory()->support()->create(['name' => 'Listed Support']);
        User::factory()->teacher()->create(['name' => 'Listed Teacher']);

        $this->actingAs($super)
            ->get('/admin/admins')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('admins', 1)
                ->where('admins.0.name', 'Listed Super'));

        $this->actingAs($super)
            ->get('/admin/users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users', false)
                ->has('users', 2)
                ->where('users', fn ($users) => collect($users)->every(
                    fn ($user) => $user['name'] !== 'Listed Super',
                )));
    }

    public function test_teachers_and_students_cannot_view_admins_directory(): void
    {
        User::factory()->admin()->create();

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($teacher)
            ->get('/admin/admins')
            ->assertForbidden();

        $this->actingAs($student)
            ->get('/admin/admins')
            ->assertForbidden();
    }
}
