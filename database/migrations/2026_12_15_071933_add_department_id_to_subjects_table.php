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
        if (! Schema::hasColumn('subjects', 'department_id')) {
            Schema::table('subjects', function (Blueprint $table) {
                $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            });
        } elseif (! Schema::hasForeignKey('subjects', ['department_id'])) {
            Schema::table('subjects', function (Blueprint $table) {
                $table->foreign('department_id')->references('id')->on('departments')->restrictOnDelete();
            });
        }

        if (! Schema::hasIndex('subjects', ['department_id', 'code'], 'unique')) {
            Schema::table('subjects', function (Blueprint $table) {
                $table->unique(['department_id', 'code']);
            });
        }

        if (Schema::hasIndex('subjects', ['code'], 'unique')) {
            Schema::table('subjects', function (Blueprint $table) {
                $table->dropUnique(['code']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->unique('code');
        });
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropUnique(['department_id', 'code']);
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
