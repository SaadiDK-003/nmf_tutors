<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable()->after('degree_title');
            $table->string('school_name')->nullable()->after('age');
            $table->string('parent_name')->nullable()->after('school_name');
            $table->string('parent_whatsapp')->nullable()->after('parent_name');
            $table->string('student_whatsapp')->nullable()->after('parent_whatsapp');
            $table->string('alternate_contact')->nullable()->after('student_whatsapp');
            $table->text('tuition_support_types')->nullable()->after('alternate_contact');
            $table->text('preferred_days')->nullable()->after('tuition_support_types');
            $table->string('preferred_timing')->nullable()->after('preferred_days');
            $table->string('timezone')->nullable()->after('preferred_timing');
            $table->text('additional_requirements')->nullable()->after('timezone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'age',
                'school_name',
                'parent_name',
                'parent_whatsapp',
                'student_whatsapp',
                'alternate_contact',
                'tuition_support_types',
                'preferred_days',
                'preferred_timing',
                'timezone',
                'additional_requirements',
            ]);
        });
    }
};
