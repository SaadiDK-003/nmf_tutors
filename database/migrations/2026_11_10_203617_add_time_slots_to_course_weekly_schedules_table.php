<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_weekly_schedules', function (Blueprint $table) {
            $table->json('time_slots')->nullable()->after('days_of_week');
        });

        DB::table('course_weekly_schedules')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                $days = json_decode((string) $row->days_of_week, true);
                if (! is_array($days) || $days === []) {
                    continue;
                }

                $start = substr((string) $row->start_time, 0, 5);
                $end = substr((string) $row->end_time, 0, 5);

                $slots = collect($days)
                    ->map(fn ($day) => strtolower((string) $day))
                    ->filter()
                    ->unique()
                    ->values()
                    ->map(fn (string $day) => [
                        'day' => $day,
                        'start' => $start,
                        'end' => $end,
                    ])
                    ->all();

                DB::table('course_weekly_schedules')
                    ->where('id', $row->id)
                    ->update(['time_slots' => json_encode($slots)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('course_weekly_schedules', function (Blueprint $table) {
            $table->dropColumn('time_slots');
        });
    }
};
