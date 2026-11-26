<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'admin')
            ->where(function ($query): void {
                $query->whereNull('admin_role')
                    ->orWhere('admin_role', '');
            })
            ->update(['admin_role' => 'super']);
    }

    public function down(): void
    {
        // Irreversible data backfill — null meant "legacy Super", not Support.
    }
};
