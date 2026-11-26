<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Existing session times were stored as UTC wall-clock values while the UI
     * showed them in the browser's local zone (Pakistan UTC+5). Convert those
     * instants into Asia/Karachi wall-clock values to match APP_TIMEZONE.
     */
    public function up(): void
    {
        DB::table('class_sessions')->orderBy('id')->get()->each(function (object $row): void {
            $starts = Carbon::createFromFormat('Y-m-d H:i:s', $row->starts_at, 'UTC')
                ->timezone('Asia/Karachi')
                ->format('Y-m-d H:i:s');
            $ends = Carbon::createFromFormat('Y-m-d H:i:s', $row->ends_at, 'UTC')
                ->timezone('Asia/Karachi')
                ->format('Y-m-d H:i:s');

            DB::table('class_sessions')->where('id', $row->id)->update([
                'starts_at' => $starts,
                'ends_at' => $ends,
            ]);
        });
    }

    public function down(): void
    {
        DB::table('class_sessions')->orderBy('id')->get()->each(function (object $row): void {
            $starts = Carbon::createFromFormat('Y-m-d H:i:s', $row->starts_at, 'Asia/Karachi')
                ->timezone('UTC')
                ->format('Y-m-d H:i:s');
            $ends = Carbon::createFromFormat('Y-m-d H:i:s', $row->ends_at, 'Asia/Karachi')
                ->timezone('UTC')
                ->format('Y-m-d H:i:s');

            DB::table('class_sessions')->where('id', $row->id)->update([
                'starts_at' => $starts,
                'ends_at' => $ends,
            ]);
        });
    }
};
