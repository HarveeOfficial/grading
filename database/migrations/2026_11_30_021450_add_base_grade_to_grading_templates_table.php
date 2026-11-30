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
        Schema::table('grading_templates', function (Blueprint $table) {
            $table->decimal('base_grade', 9, 6)->default(50);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grading_templates', function (Blueprint $table) {
            $table->dropColumn('base_grade');
        });
    }
};
