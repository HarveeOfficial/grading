<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->constrained()->restrictOnDelete();
        });

        Schema::create('class_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->unique(['teacher_id', 'academic_year_id', 'semester_id', 'subject_id', 'section_id'], 'class_record_assignment_unique');
            $table->timestamps();
        });

        Schema::create('class_record_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->unique(['class_record_id', 'student_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_record_students');
        Schema::dropIfExists('class_records');
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('section_id');
        });
    }
};
