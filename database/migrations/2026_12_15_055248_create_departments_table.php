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
        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        foreach (['users', 'sections', 'students'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'department_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
                });
            } elseif (! Schema::hasForeignKey($tableName, ['department_id'])) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreign('department_id')->references('id')->on('departments')->restrictOnDelete();
                });
            }
        }

        $this->updateSectionIndexes();

        if (DB::table('users')->where('role', 'teacher')->whereNull('department_id')->exists()
            || DB::table('sections')->whereNull('department_id')->exists()
            || DB::table('students')->whereNull('department_id')->exists()) {
            DB::transaction(function (): void {
                $departmentId = DB::table('departments')->where('name', 'Legacy Department')->value('id');
                if ($departmentId === null) {
                    $departmentId = DB::table('departments')->insertGetId([
                        'name' => 'Legacy Department', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                DB::table('users')->where('role', 'teacher')->whereNull('department_id')->update(['department_id' => $departmentId]);
                DB::table('sections')->whereNull('department_id')->update(['department_id' => $departmentId]);
                DB::table('students')->whereNull('department_id')->update(['department_id' => $departmentId]);
            });
        }
    }

    private function updateSectionIndexes(): void
    {
        $indexes = Schema::getIndexes('sections');
        $oldIndexes = array_filter($indexes, fn (array $index): bool => $index['unique']
            && $index['columns'] === ['course_id', 'year_level_id', 'name']);
        $courseIndexExists = collect($indexes)->contains(fn (array $index): bool => ! in_array($index, $oldIndexes, true)
            && ($index['columns'][0] ?? null) === 'course_id');

        if ($oldIndexes !== [] && ! $courseIndexExists) {
            Schema::table('sections', function (Blueprint $table) {
                $table->index('course_id', 'sections_course_id_index');
            });
        }

        if (! Schema::hasIndex('sections', ['department_id', 'course_id', 'year_level_id', 'name'], 'unique')) {
            Schema::table('sections', function (Blueprint $table) {
                $table->unique(['department_id', 'course_id', 'year_level_id', 'name'], 'sections_department_assignment_unique');
            });
        }

        foreach ($oldIndexes as $index) {
            Schema::table('sections', function (Blueprint $table) use ($index) {
                $table->dropUnique($index['name']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropUnique('sections_department_assignment_unique');
            $table->unique(['course_id', 'year_level_id', 'name']);
        });
        foreach (['students', 'sections', 'users'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('department_id');
            });
        }
        Schema::dropIfExists('departments');
    }
};
