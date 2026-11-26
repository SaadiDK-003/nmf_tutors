<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->string('topic_covered')->nullable()->after('notes');
            $table->text('lesson_summary')->nullable()->after('topic_covered');
            $table->text('tutor_feedback')->nullable()->after('lesson_summary');
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropColumn(['topic_covered', 'lesson_summary', 'tutor_feedback']);
        });
    }
};
