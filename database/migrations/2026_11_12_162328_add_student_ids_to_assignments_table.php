<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->json('student_ids')->nullable()->after('student_id');
        });

        DB::table('assignments')
            ->whereNotNull('student_id')
            ->orderBy('id')
            ->each(function (object $row): void {
                DB::table('assignments')->where('id', $row->id)->update([
                    'student_ids' => json_encode([(int) $row->student_id]),
                ]);
            });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('class_session_id')->constrained('users')->nullOnDelete();
        });

        DB::table('assignments')
            ->whereNotNull('student_ids')
            ->orderBy('id')
            ->each(function (object $row): void {
                $ids = json_decode((string) $row->student_ids, true);
                $first = is_array($ids) && $ids !== [] ? (int) $ids[0] : null;

                DB::table('assignments')->where('id', $row->id)->update([
                    'student_id' => $first,
                ]);
            });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('student_ids');
        });
    }
};
