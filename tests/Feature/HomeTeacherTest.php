<?php

namespace Tests\Feature;

use App\Models\HomeTeacher;
use App\Models\User;
use Database\Seeders\CmsContentSeeder;
use Database\Seeders\HomeTeacherSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTeacherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'nmf.feature_phase' => 3,
            'nmf.public_site_enabled' => true,
        ]);
    }

    public function test_home_shows_published_team_teachers(): void
    {
        $this->seed(CmsContentSeeder::class);
        $this->seed(HomeTeacherSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home', false)
                ->has('teamTeachers', 6)
                ->where('teamTeachers.0.name.text', 'Waleed Adnan')
                ->where('teamTeachers.5.name.text', 'Mazhar Ahmad'));
    }

    public function test_hidden_teachers_are_not_shown_on_home(): void
    {
        $this->seed(CmsContentSeeder::class);
        // Explicitly empty published set (seeder auto-fills when table is empty).
        HomeTeacher::query()->delete();
        HomeTeacher::factory()->hidden()->create(['name' => 'Hidden Teacher']);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('teamTeachers', 0));
    }

    public function test_home_auto_seeds_default_teachers_when_table_empty(): void
    {
        $this->seed(CmsContentSeeder::class);
        HomeTeacher::query()->delete();

        $this->assertDatabaseCount('home_teachers', 0);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('teamTeachers', 6)
                ->where('teamTeachers.5.name.text', 'Mazhar Ahmad'));

        $this->assertDatabaseCount('home_teachers', 6);
    }

    public function test_super_admin_can_manage_home_teachers(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/cms/teachers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Cms/Teachers', false));

        $file = UploadedFile::fake()->create('moaz.jpg', 120, 'image/jpeg');

        $this->actingAs($admin)
            ->post('/admin/cms/teachers', [
                'name' => 'Moaz Demo',
                'subjects' => 'Economics',
                'qualifications' => 'MBA Finance',
                'experience' => 'Ten years of teaching experience.',
                'photo' => $file,
                'sort_order' => 5,
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.cms.teachers.index'));

        $this->assertDatabaseHas('home_teachers', [
            'name' => 'Moaz Demo',
            'subjects' => 'Economics',
            'is_published' => true,
        ]);

        $row = HomeTeacher::query()->where('name', 'Moaz Demo')->firstOrFail();

        $this->actingAs($admin)
            ->put('/admin/cms/teachers/'.$row->id, [
                'name' => 'Moaz Updated',
                'subjects' => 'Economics and Business',
                'qualifications' => 'MBA Finance',
                'experience' => 'Ten years of teaching experience.',
                'sort_order' => 5,
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.cms.teachers.index'));

        $this->assertDatabaseHas('home_teachers', ['name' => 'Moaz Updated']);

        $this->actingAs($admin)
            ->delete('/admin/cms/teachers/'.$row->id)
            ->assertRedirect(route('admin.cms.teachers.index'));

        $this->assertDatabaseMissing('home_teachers', ['id' => $row->id]);
    }

    public function test_support_staff_cannot_manage_home_teachers(): void
    {
        $support = User::factory()->support()->create();

        $this->actingAs($support)
            ->get('/admin/cms/teachers')
            ->assertForbidden();
    }

    public function test_super_admin_can_reorder_home_teachers(): void
    {
        $admin = User::factory()->admin()->create();
        $first = HomeTeacher::factory()->create(['name' => 'First', 'sort_order' => 10]);
        $second = HomeTeacher::factory()->create(['name' => 'Second', 'sort_order' => 20]);

        $this->actingAs($admin)
            ->post('/admin/cms/teachers/reorder', [
                'ordered_ids' => [$second->id, $first->id],
            ])
            ->assertRedirect(route('admin.cms.teachers.index'));

        $this->assertSame(10, $second->fresh()->sort_order);
        $this->assertSame(20, $first->fresh()->sort_order);
    }
}
