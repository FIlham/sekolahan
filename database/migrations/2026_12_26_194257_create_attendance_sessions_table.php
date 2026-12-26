<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('classroom_id')->constrained();
            $t->date('date');
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
            $t->unique(['classroom_id', 'date']);
        });

        Schema::table('attendances', function (Blueprint $t) {
            $t->foreignId('attendance_session_id')->nullable()->constrained();
        });

        // Presensi lama dikelompokkan menurut kelas siswa saat ini dan tanggalnya.
        DB::table('attendance_sessions')->insertUsing(
            ['classroom_id', 'date', 'created_by', 'created_at', 'updated_at'],
            DB::table('attendances')
                ->join('enrollments', 'enrollments.id', '=', 'attendances.enrollment_id')
                ->selectRaw('enrollments.classroom_id, attendances.date, min(attendances.recorded_by), min(attendances.created_at), max(attendances.updated_at)')
                ->groupBy('enrollments.classroom_id', 'attendances.date')
                ->orderBy('attendances.date')->orderBy('enrollments.classroom_id'),
        );
        DB::table('attendances')->update(['attendance_session_id' => DB::raw(
            '(select s.id from attendance_sessions s join enrollments e on e.classroom_id = s.classroom_id'
            .' where e.id = attendances.enrollment_id and s.date = attendances.date)'
        )]);

        Schema::table('attendances', function (Blueprint $t) {
            $t->foreignId('attendance_session_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $t) {
            $t->dropConstrainedForeignId('attendance_session_id');
        });
        Schema::dropIfExists('attendance_sessions');
    }
};
