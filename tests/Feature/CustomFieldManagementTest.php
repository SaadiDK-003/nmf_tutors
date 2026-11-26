<?php

namespace Tests\Feature;

use App\Enums\CustomFieldType;
use App\Enums\Role;
use App\Models\CustomField;
use App\Models\User;
use App\Services\CustomFieldService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomFieldManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_reorder_and_use_custom_fields_on_users(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/custom-fields', [
                'label' => 'Phone Number',
                'type' => CustomFieldType::Phone->value,
                'applies_to' => 'both',
                'is_required' => true,
                'is_active' => true,
            ])
            ->assertRedirect('/admin/custom-fields');

        $this->actingAs($admin)
            ->post('/admin/custom-fields', [
                'label' => 'Preferred Slot',
                'type' => CustomFieldType::Dropdown->value,
                'options' => ['Morning', 'Evening'],
                'applies_to' => 'student',
                'is_required' => false,
                'is_active' => true,
            ])
            ->assertRedirect('/admin/custom-fields');

        $fields = CustomField::query()->ordered()->pluck('id')->all();
        $this->assertCount(2, $fields);

        $this->actingAs($admin)
            ->post('/admin/custom-fields/reorder', [
                'order' => array_reverse($fields),
            ])
            ->assertRedirect();

        $orderedLabels = CustomField::query()->ordered()->pluck('label')->all();
        $this->assertSame(['Preferred Slot', 'Phone Number'], $orderedLabels);

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'Sara Student',
                'email' => 'sara@example.com',
                'password' => 'password',
                'role' => Role::Student->value,
                'custom_fields' => [
                    'phone_number' => '+92 300 1234567',
                    'preferred_slot' => 'Evening',
                ],
            ])
            ->assertRedirect('/admin/users');

        $student = User::query()->where('email', 'sara@example.com')->firstOrFail();
        $values = app(CustomFieldService::class)->valuesForUser($student);

        $this->assertSame('+92 300 1234567', $values['phone_number']);
        $this->assertSame('Evening', $values['preferred_slot']);
        $this->assertDatabaseCount('custom_field_values', 2);
    }

    public function test_non_admin_cannot_manage_custom_fields(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->get('/admin/custom-fields')
            ->assertForbidden();
    }

    public function test_custom_fields_page_renders_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        CustomField::query()->create([
            'name' => 'bio',
            'label' => 'Bio',
            'type' => CustomFieldType::Textarea,
            'applies_to' => 'teacher',
            'is_required' => false,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->get('/admin/custom-fields')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/CustomFields', false)
                ->has('fields', 1)
                ->has('types', 8));
    }
}
