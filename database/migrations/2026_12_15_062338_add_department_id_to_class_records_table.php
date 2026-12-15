<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('class_records', 'department_id')) {
            Schema::table('class_records', function (Blueprint $table) {
                $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            });
        } elseif (! Schema::hasForeignKey('class_records', ['department_id'])) {
            Schema::table('class_records', function (Blueprint $table) {
                $table->foreign('department_id')->references('id')->on('departments')->restrictOnDelete();
            });
        }

        DB::table('class_records')->whereNull('department_id')->update([
            'department_id' => DB::table('users')->select('department_id')->whereColumn('users.id', 'class_records.teacher_id'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('class_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
