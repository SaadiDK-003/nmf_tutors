<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('registration_form_fields')
            ->where('role', 'teacher')
            ->where('source', 'system')
            ->where('system_key', 'payment_arrangement')
            ->update([
                'is_visible' => false,
                'is_required' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('registration_form_fields')
            ->where('role', 'teacher')
            ->where('source', 'system')
            ->where('system_key', 'payment_arrangement')
            ->update([
                'is_visible' => true,
                'is_required' => true,
                'updated_at' => now(),
            ]);
    }
};
