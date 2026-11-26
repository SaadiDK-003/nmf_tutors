<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('default_meet_link')->nullable()->after('teacher_id');
            $table->boolean('reuse_meet_link')->default(false)->after('default_meet_link');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['default_meet_link', 'reuse_meet_link']);
        });
    }
};
