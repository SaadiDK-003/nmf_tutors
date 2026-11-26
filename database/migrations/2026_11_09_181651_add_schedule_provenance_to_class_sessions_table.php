<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('session_kind');
            $table->boolean('is_time_override')->default(false)->after('source');
            $table->date('occurrence_date')->nullable()->after('is_time_override');

            $table->index(['course_id', 'occurrence_date']);
            $table->index(['source', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropIndex(['course_id', 'occurrence_date']);
            $table->dropIndex(['source', 'starts_at']);
            $table->dropColumn(['source', 'is_time_override', 'occurrence_date']);
        });
    }
};
