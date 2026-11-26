<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->timestamp('teacher_joined_at')->nullable()->after('reminder_10m_sent_at');
            $table->string('teacher_attendance_override', 16)->nullable()->after('teacher_joined_at');
            $table->text('teacher_attendance_note')->nullable()->after('teacher_attendance_override');
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'teacher_joined_at',
                'teacher_attendance_override',
                'teacher_attendance_note',
            ]);
        });
    }
};
