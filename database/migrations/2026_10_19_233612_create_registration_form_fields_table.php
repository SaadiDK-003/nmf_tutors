<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_form_fields', function (Blueprint $table): void {
            $table->id();
            $table->string('role'); // teacher|student
            $table->string('source'); // system|custom
            $table->string('system_key')->nullable();
            $table->foreignId('custom_field_id')->nullable()->constrained('custom_fields')->nullOnDelete();
            $table->string('label_override')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['role', 'sort_order']);
            $table->unique(['role', 'system_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_form_fields');
    }
};
