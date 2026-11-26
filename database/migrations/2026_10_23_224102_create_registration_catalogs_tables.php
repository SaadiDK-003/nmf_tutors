<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_option_groups', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('registration_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('registration_option_groups')->cascadeOnDelete();
            $table->string('value');
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['group_id', 'value']);
            $table->index(['group_id', 'is_active', 'sort_order']);
        });

        Schema::create('registration_programmes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('registration_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained('registration_programmes')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['programme_id', 'is_active', 'sort_order']);
        });

        Schema::create('registration_level_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('registration_levels')->cascadeOnDelete();
            $table->foreignId('subject_option_id')->constrained('registration_options')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['level_id', 'subject_option_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_level_subject');
        Schema::dropIfExists('registration_levels');
        Schema::dropIfExists('registration_programmes');
        Schema::dropIfExists('registration_options');
        Schema::dropIfExists('registration_option_groups');
    }
};
