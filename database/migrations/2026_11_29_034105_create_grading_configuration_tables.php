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
        Schema::create('grading_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_record_id')->unique()->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('grading_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_template_id')->constrained()->cascadeOnDelete();
            $table->string('name', 20);
            $table->unique(['grading_template_id', 'name']);
            $table->timestamps();
        });

        Schema::create('grading_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_period_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('weight', 9, 6);
            $table->timestamps();
        });

        Schema::create('assessment_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_component_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('maximum', 16, 6);
            $table->boolean('allow_negative')->default(false);
            $table->boolean('include_in_raw')->default(true);
            $table->boolean('include_in_maximum')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_activities');
        Schema::dropIfExists('grading_components');
        Schema::dropIfExists('grading_periods');
        Schema::dropIfExists('grading_templates');
    }
};
