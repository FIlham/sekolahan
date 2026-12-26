<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->json('value');
        });

        Schema::create('academic_years', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->date('starts_on');
            $t->date('ends_on');
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        Schema::create('classrooms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academic_year_id')->constrained();
            $t->string('name');
            $t->unsignedTinyInteger('grade_level');
            $t->foreignId('homeroom_teacher_id')->nullable()->constrained('users');
            $t->timestamps();
            $t->unique(['academic_year_id', 'name']);
            $t->unique(['id', 'academic_year_id']);
        });

        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->string('nis')->unique();
            $t->string('nisn', 10)->nullable()->unique();
            $t->string('name');
            $t->char('gender', 1);
            $t->date('birth_date')->nullable();
            $t->string('status', 20)->default('active');
            $t->foreignId('guardian_user_id')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained();
            $t->foreignId('classroom_id');
            $t->foreignId('academic_year_id')->constrained();
            $t->timestamps();
            $t->unique(['student_id', 'academic_year_id']);
            // menjamin kelas berada di tahun ajaran yang sama
            $t->foreign(['classroom_id', 'academic_year_id'])
                ->references(['id', 'academic_year_id'])->on('classrooms');
        });

        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained();
            $t->date('date');
            $t->string('status', 10);
            $t->string('note')->nullable();
            $t->foreignId('recorded_by')->constrained('users');
            $t->timestamps();
            $t->unique(['enrollment_id', 'date']);
        });

        Schema::create('fee_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedBigInteger('amount');
            $t->string('frequency', 10); // monthly | once (sekali per tahun ajaran)
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained();
            $t->foreignId('fee_type_id')->constrained();
            $t->string('period', 7);
            $t->unsignedBigInteger('amount');
            $t->date('due_date');
            $t->string('status', 10)->default('unpaid')->index();
            $t->timestamps();
            $t->unique(['enrollment_id', 'fee_type_id', 'period']);
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained();
            $t->string('receipt_number')->nullable()->unique();
            $t->unsignedBigInteger('amount');
            $t->string('method', 20);
            $t->dateTime('paid_at');
            $t->foreignId('received_by')->constrained('users');
            $t->dateTime('voided_at')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users');
            $t->string('void_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('action');
            $t->string('subject');
            $t->json('meta')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'payments', 'invoices', 'fee_types', 'attendances',
            'enrollments', 'students', 'classrooms', 'academic_years', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
