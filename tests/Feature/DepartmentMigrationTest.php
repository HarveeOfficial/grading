<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function withDepartmentMigrationDatabase(Closure $callback): void
{
    $previous = DB::getDefaultConnection();
    config(['database.connections.department_migration_test' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]]);
    DB::setDefaultConnection('department_migration_test');

    try {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('role')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::create('sections', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('year_level_id');
            $table->string('name');
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->unique(['course_id', 'year_level_id', 'name']);
        });
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::create('class_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
        });
        $callback();
    } finally {
        DB::setDefaultConnection($previous);
        DB::purge('department_migration_test');
    }
}

test('department migrations resume partial schema without overwriting existing assignments', function () {
    withDepartmentMigrationDatabase(function (): void {
        $existing = DB::table('departments')->insertGetId(['name' => 'Existing']);
        $legacy = DB::table('departments')->insertGetId(['name' => 'Legacy Department']);
        $assignedTeacher = DB::table('users')->insertGetId(['role' => 'teacher', 'department_id' => $existing]);
        $unassignedTeacher = DB::table('users')->insertGetId(['role' => 'teacher']);
        $section = DB::table('sections')->insertGetId(['course_id' => 1, 'year_level_id' => 1, 'name' => 'A', 'department_id' => $existing]);
        $unassignedSection = DB::table('sections')->insertGetId(['course_id' => 1, 'year_level_id' => 1, 'name' => 'B']);
        $student = DB::table('students')->insertGetId(['department_id' => $existing]);
        $unassignedStudent = DB::table('students')->insertGetId([]);
        $record = DB::table('class_records')->insertGetId(['teacher_id' => $assignedTeacher]);
        $unassignedRecord = DB::table('class_records')->insertGetId(['teacher_id' => $unassignedTeacher]);

        $departments = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_055248_create_departments_table.php');
        $records = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_062338_add_department_id_to_class_records_table.php');
        $departments->up();
        $records->up();
        $departments->up();
        $records->up();

        expect(DB::table('departments')->where('name', 'Legacy Department')->count())->toBe(1)
            ->and(DB::table('users')->where('id', $assignedTeacher)->value('department_id'))->toBe($existing)
            ->and(DB::table('users')->where('id', $unassignedTeacher)->value('department_id'))->toBe($legacy)
            ->and(DB::table('sections')->where('id', $section)->value('department_id'))->toBe($existing)
            ->and(DB::table('sections')->where('id', $unassignedSection)->value('department_id'))->toBe($legacy)
            ->and(DB::table('students')->where('id', $student)->value('department_id'))->toBe($existing)
            ->and(DB::table('students')->where('id', $unassignedStudent)->value('department_id'))->toBe($legacy)
            ->and(DB::table('class_records')->where('id', $record)->value('department_id'))->toBe($existing)
            ->and(DB::table('class_records')->where('id', $unassignedRecord)->value('department_id'))->toBe($legacy)
            ->and(Schema::hasIndex('sections', ['department_id', 'course_id', 'year_level_id', 'name'], 'unique'))->toBeTrue()
            ->and(Schema::hasIndex('sections', ['course_id', 'year_level_id', 'name'], 'unique'))->toBeFalse();
    });
});

test('department migrations recover missing indexes and foreign keys', function () {
    withDepartmentMigrationDatabase(function (): void {
        Schema::table('sections', function (Blueprint $table): void {
            $table->dropUnique(['course_id', 'year_level_id', 'name']);
        });
        Schema::table('class_records', function (Blueprint $table): void {
            $table->unsignedBigInteger('department_id')->nullable();
        });
        $departments = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_055248_create_departments_table.php');
        $records = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_062338_add_department_id_to_class_records_table.php');

        $departments->up();
        $records->up();
        $departments->up();
        $records->up();

        expect(Schema::hasIndex('sections', ['department_id', 'course_id', 'year_level_id', 'name'], 'unique'))->toBeTrue()
            ->and(Schema::hasForeignKey('class_records', ['department_id']))->toBeTrue()
            ->and(DB::table('departments')->count())->toBe(0);
    });
});

test('resuming a partially backfilled class record migration preserves assigned ownership', function () {
    withDepartmentMigrationDatabase(function (): void {
        $existing = DB::table('departments')->insertGetId(['name' => 'Existing']);
        $other = DB::table('departments')->insertGetId(['name' => 'Other']);
        $teacher = DB::table('users')->insertGetId(['role' => 'teacher', 'department_id' => $existing]);
        Schema::table('class_records', function (Blueprint $table): void {
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
        });
        $assigned = DB::table('class_records')->insertGetId(['teacher_id' => $teacher, 'department_id' => $other]);
        $unassigned = DB::table('class_records')->insertGetId(['teacher_id' => $teacher]);
        $migration = require database_path('migrations'.DIRECTORY_SEPARATOR.'2026_12_15_062338_add_department_id_to_class_records_table.php');

        $migration->up();
        $migration->up();

        expect(DB::table('class_records')->where('id', $assigned)->value('department_id'))->toBe($other)
            ->and(DB::table('class_records')->where('id', $unassigned)->value('department_id'))->toBe($existing);
    });
});
