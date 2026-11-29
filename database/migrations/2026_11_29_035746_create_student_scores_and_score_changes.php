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
        Schema::create('student_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_record_student_id')->constrained('class_record_students')->restrictOnDelete();
            $table->foreignId('assessment_activity_id')->constrained()->restrictOnDelete();
            $table->decimal('value', 16, 6)->nullable();
            $table->unique(['class_record_student_id', 'assessment_activity_id'], 'student_scores_enrollment_activity_unique');
            $table->timestamps();
        });

        Schema::create('score_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_score_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('old_value', 16, 6)->nullable();
            $table->decimal('new_value', 16, 6)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('score_changes');
        Schema::dropIfExists('student_scores');
    }
};
