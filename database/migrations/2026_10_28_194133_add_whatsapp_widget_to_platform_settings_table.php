<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->boolean('whatsapp_enabled')->default(false)->after('favicon_path');
            $table->string('whatsapp_phone')->nullable()->after('whatsapp_enabled');
            $table->string('whatsapp_position', 16)->default('right')->after('whatsapp_phone');
            $table->string('whatsapp_hover_text')->nullable()->after('whatsapp_position');
        });
    }

    public function down(): void
    {
        Schema::table('platform_settings', function (Blueprint $table) {
            $table->dropColumn([
                'whatsapp_enabled',
                'whatsapp_phone',
                'whatsapp_position',
                'whatsapp_hover_text',
            ]);
        });
    }
};
