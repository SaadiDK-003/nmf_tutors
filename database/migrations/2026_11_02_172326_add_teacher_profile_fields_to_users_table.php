<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('city')->nullable()->after('phone');
            $table->string('country')->nullable()->after('city');
            $table->string('degree_title')->nullable()->after('country');
            $table->string('cv_path')->nullable()->after('degree_title');
            $table->string('profile_photo_path')->nullable()->after('cv_path');
            $table->text('curriculum_expertise')->nullable()->after('availability');
            $table->text('teaching_levels')->nullable()->after('curriculum_expertise');
            $table->string('subjects_other')->nullable()->after('subjects');
            $table->string('curriculum_other')->nullable()->after('curriculum_expertise');
            $table->string('payment_arrangement')->nullable()->after('teaching_levels');
            $table->unsignedInteger('hourly_rate_pkr')->nullable()->after('payment_arrangement');
            $table->unsignedInteger('monthly_rate_8h_pkr')->nullable()->after('hourly_rate_pkr');
            $table->unsignedInteger('monthly_rate_12h_pkr')->nullable()->after('monthly_rate_8h_pkr');
            $table->timestamp('agreed_teacher_agreement_at')->nullable()->after('monthly_rate_12h_pkr');
            $table->timestamp('agreed_no_private_solicitation_at')->nullable()->after('agreed_teacher_agreement_at');
            $table->timestamp('agreed_info_accurate_at')->nullable()->after('agreed_no_private_solicitation_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'city',
                'country',
                'degree_title',
                'cv_path',
                'profile_photo_path',
                'curriculum_expertise',
                'curriculum_other',
                'teaching_levels',
                'subjects_other',
                'payment_arrangement',
                'hourly_rate_pkr',
                'monthly_rate_8h_pkr',
                'monthly_rate_12h_pkr',
                'agreed_teacher_agreement_at',
                'agreed_no_private_solicitation_at',
                'agreed_info_accurate_at',
            ]);
        });
    }
};
