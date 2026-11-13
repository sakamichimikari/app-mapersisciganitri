<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data akademik inti (docs 05 §2 "Akademik"). NIK/KK disimpan terenkripsi + blind index
 * (08 C5). Siswa & wali memakai ULID di URL supaya ID tidak bisa ditebak berurutan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 16)->unique(); // 2026/2027
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number'); // 1 = ganjil, 2 = genap
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['academic_year_id', 'number']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name', 16)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('grade'); // 1–6
            $table->string('name', 16);           // 4A
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'name']);
        });

        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['classroom_id', 'subject_id', 'user_id']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('nisn', 16)->nullable()->unique();
            $table->string('nis', 32)->nullable();
            $table->string('name');
            $table->char('gender', 1); // L | P
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('religion', 32)->nullable();
            $table->text('nik')->nullable();               // terenkripsi
            $table->char('nik_bidx', 64)->nullable()->index();
            $table->text('family_card_number')->nullable(); // terenkripsi
            $table->text('address')->nullable();
            $table->string('rt', 4)->nullable();
            $table->string('rw', 4)->nullable();
            $table->string('village')->nullable();
            $table->string('district')->nullable();
            $table->string('status', 16)->default('aktif'); // aktif | lulus | pindah | keluar
            $table->date('status_changed_on')->nullable();
            $table->string('photo')->nullable();
            $table->boolean('photo_consent')->default(false);
            $table->timestamps();

            $table->index(['status', 'name']);
        });

        Schema::create('classroom_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['classroom_id', 'student_id']);
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('relation', 16); // ayah | ibu | wali
            $table->text('nik')->nullable();
            $table->char('nik_bidx', 64)->nullable()->index();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('occupation')->nullable();
            $table->string('education')->nullable();
            $table->timestamps();
        });

        Schema::create('guardian_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->boolean('can_access_portal')->default(true);
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason')->nullable();
            $table->timestamps();

            $table->unique(['guardian_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (['guardian_student', 'guardians', 'classroom_student', 'students', 'teaching_assignments', 'classrooms', 'subjects', 'semesters', 'academic_years'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
