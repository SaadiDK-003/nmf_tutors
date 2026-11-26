<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('registration_status')->nullable()->after('admin_role');
            $table->text('subjects')->nullable()->after('registration_status');
            $table->text('qualifications')->nullable()->after('subjects');
            $table->text('experience')->nullable()->after('qualifications');
            $table->text('availability')->nullable()->after('experience');
            $table->text('registration_notes')->nullable()->after('availability');
            $table->timestamp('registration_reviewed_at')->nullable()->after('registration_notes');
            $table->foreignId('registration_reviewed_by')->nullable()->after('registration_reviewed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registration_reviewed_by');
            $table->dropColumn([
                'registration_status',
                'subjects',
                'qualifications',
                'experience',
                'availability',
                'registration_notes',
                'registration_reviewed_at',
            ]);
        });
    }
};
