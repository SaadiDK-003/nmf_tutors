<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_teachers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subjects')->nullable();
            $table->text('qualifications')->nullable();
            $table->text('experience')->nullable();
            $table->string('photo_path');
            $table->string('photo_disk')->default('public');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_teachers');
    }
};
