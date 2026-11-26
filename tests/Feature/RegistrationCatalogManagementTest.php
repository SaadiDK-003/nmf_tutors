<?php

namespace Tests\Feature;

use App\Models\RegistrationOption;
use App\Models\RegistrationOptionGroup;
use App\Models\RegistrationProgramme;
use App\Models\User;
use App\Services\RegistrationCatalogService;
use Database\Seeders\RegistrationCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RegistrationCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_options_and_taxonomy(): void
    {
        $admin = User::factory()->admin()->create();
        app(RegistrationCatalogService::class)->ensureDefaults();

        $this->actingAs($admin)
            ->get('/admin/registration-catalogs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/RegistrationCatalogs', false)
                ->has('groups')
                ->has('taxonomy'));

        $this->actingAs($admin)
            ->post('/admin/registration-catalogs/options', [
                'group_key' => RegistrationOptionGroup::KEY_SUBJECTS,
                'label' => 'Further Maths',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('registration_options', [
            'label' => 'Further Maths',
        ]);

        $this->actingAs($admin)
            ->post('/admin/registration-catalogs/programmes', [
                'name' => 'Cambridge Primary',
            ])
            ->assertRedirect();

        $programme = RegistrationProgramme::query()->where('name', 'Cambridge Primary')->firstOrFail();

        $subjectId = RegistrationOption::query()
            ->where('label', 'Further Maths')
            ->value('id');

        $this->actingAs($admin)
            ->post('/admin/registration-catalogs/levels', [
                'programme_id' => $programme->id,
                'name' => 'Year 6',
                'subject_ids' => [$subjectId],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('registration_levels', [
            'programme_id' => $programme->id,
            'name' => 'Year 6',
        ]);
    }

    public function test_admin_can_update_option_label_and_visibility(): void
    {
        $admin = User::factory()->admin()->create();
        app(RegistrationCatalogService::class)->ensureDefaults();

        $option = RegistrationOption::query()->where('label', 'Mathematics')->firstOrFail();
        $originalValue = $option->value;

        $this->actingAs($admin)
            ->put('/admin/registration-catalogs/options/'.$option->id, [
                'label' => 'Mathematics Advanced',
                'is_active' => false,
                'sort_order' => $option->sort_order,
            ])
            ->assertRedirect();

        $option->refresh();

        $this->assertSame('Mathematics Advanced', $option->label);
        $this->assertFalse($option->is_active);
        $this->assertSame($originalValue, $option->value);

        $this->actingAs($admin)
            ->get('/admin/registration-catalogs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/RegistrationCatalogs', false)
                ->where('groups.0.options.0.label', 'Mathematics Advanced')
                ->where('groups.0.options.0.is_active', false));

        $option->refresh();
        $this->assertSame('Mathematics Advanced', $option->label);
        $this->assertFalse($option->is_active);
    }

    public function test_support_staff_cannot_manage_registration_catalogs(): void
    {
        $support = User::factory()->support()->create();
        app(RegistrationCatalogService::class)->ensureDefaults();

        $this->actingAs($support)
            ->post('/admin/registration-catalogs/options', [
                'group_key' => RegistrationOptionGroup::KEY_SUBJECTS,
                'label' => 'Blocked Subject',
            ])
            ->assertForbidden();
    }

    public function test_seeder_creates_default_taxonomy(): void
    {
        $this->seed(RegistrationCatalogSeeder::class);

        $this->assertDatabaseHas('registration_programmes', ['name' => 'Cambridge O Level']);
        $this->assertDatabaseHas('registration_programmes', ['name' => 'Cambridge IGCSE']);
        $this->assertDatabaseHas('registration_options', ['label' => 'Mathematics']);
        $this->assertGreaterThan(0, RegistrationOption::query()->count());
    }
}
