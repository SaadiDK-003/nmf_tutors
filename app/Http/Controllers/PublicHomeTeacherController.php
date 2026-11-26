<?php

namespace App\Http\Controllers;

use App\Models\HomeTeacher;
use Database\Seeders\HomeTeacherSeeder;
use Inertia\Inertia;
use Inertia\Response;

class PublicHomeTeacherController extends Controller
{
    public function index(): Response
    {
        if (HomeTeacher::query()->doesntExist()) {
            app(HomeTeacherSeeder::class)->run();
        }

        $teachers = HomeTeacher::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HomeTeacher $row) => $row->toPublicCardArray())
            ->values()
            ->all();

        return Inertia::render('Public/Teachers/Index', [
            'teachers' => $teachers,
        ]);
    }
}
