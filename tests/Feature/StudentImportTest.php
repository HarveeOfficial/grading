<?php

use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

test('csv imports valid students and reports duplicates and invalid rows', function () {
    $admin = User::factory()->administrator()->create();
    $existing = Student::factory()->create(['student_number' => 'EXISTING', 'first_name' => 'Original']);
    $archived = Student::factory()->create(['student_number' => 'ARCHIVED']);
    $archived->delete();
    $contents = "student_number,first_name,middle_name,last_name\n"
        ."00123,Pat,,Lee\nEXISTING,Other,,Person\nARCHIVED,Other,,Person\n"
        ."00123,Duplicate,,Person\nNEW,Missing,,\n00456,Sam,Middle,Reyes\n";

    $response = $this->actingAs($admin)->post(route('students.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', $contents),
    ]);

    $response->assertRedirect(route('students.import'))->assertSessionHasNoErrors();
    $report = session('import_report');
    expect($report['imported'])->toBe(2)
        ->and(array_column($report['issues'], 'row'))->toBe([3, 4, 5, 6])
        ->and($report['issues'][0]['message'])->toContain('EXISTING')
        ->and($report['issues'][1]['message'])->toContain('ARCHIVED')
        ->and($report['issues'][2]['message'])->toContain('00123');
    $this->assertDatabaseHas('students', ['student_number' => '00123', 'first_name' => 'Pat']);
    $this->assertDatabaseHas('students', ['student_number' => '00456', 'first_name' => 'Sam']);
    expect($existing->fresh()->first_name)->toBe('Original');
    expect(Student::withTrashed()->count())->toBe(4);
    $this->actingAs($admin)->get(route('students.import'))->assertOk()->assertSee('EXISTING');
});

test('imports a readable csv when its real path cannot be resolved', function () {
    $admin = User::factory()->administrator()->create();
    $path = tempnam(sys_get_temp_dir(), 'grading-csv-');
    file_put_contents($path, "student_number,first_name,middle_name,last_name\n00123,Pat,,Lee\n");

    try {
        $file = new class($path, 'students.csv', 'text/csv', null, true) extends UploadedFile
        {
            public function getRealPath(): string|false
            {
                return false;
            }
        };

        $this->actingAs($admin)->post(route('students.import.store'), ['file' => $file])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['student_number' => '00123', 'first_name' => 'Pat']);
    } finally {
        unlink($path);
    }
});

test('xlsx import preserves displayed leading zeroes and rejects formula cells', function () {
    $admin = User::factory()->administrator()->create();
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([['student_number', 'first_name', 'middle_name', 'last_name'], [123, 'Pat', null, 'Lee']]);
    $sheet->getStyle('A2')->getNumberFormat()->setFormatCode('000000');
    $sheet->setCellValueExplicit('A3', '=1+1', DataType::TYPE_FORMULA);
    $sheet->setCellValue('B3', 'Formula');
    $sheet->setCellValue('D3', 'Student');
    $path = tempnam(sys_get_temp_dir(), 'grading-xlsx-');

    try {
        (new Xlsx($spreadsheet))->save($path);
        $file = new UploadedFile($path, 'students.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $response = $this->actingAs($admin)->post(route('students.import.store'), ['file' => $file]);

        $response->assertRedirect(route('students.import'))->assertSessionHasNoErrors();
        $report = session('import_report');
        expect($report['imported'])->toBe(1)
            ->and($report['issues'][0]['row'])->toBe(3)
            ->and($report['issues'][0]['message'])->toContain('formula');
        $this->assertDatabaseHas('students', ['student_number' => '000123', 'first_name' => 'Pat']);
    } finally {
        $spreadsheet->disconnectWorksheets();
        unlink($path);
    }
});

test('imports reject invalid headers and files without student rows', function (string $contents) {
    $admin = User::factory()->administrator()->create();

    $this->actingAs($admin)->post(route('students.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', $contents),
    ])->assertSessionHasErrors('file');

    $this->assertDatabaseCount('students', 0);
})->with([
    'incorrect headers' => ["student_number,wrong,middle_name,last_name\n001,Pat,,Lee\n"],
    'headers only' => ["student_number,first_name,middle_name,last_name\n"],
]);

test('files exceeding the row limit are rejected without importing students', function () {
    $admin = User::factory()->administrator()->create();
    $contents = "student_number,first_name,middle_name,last_name\n".str_repeat("1,Pat,,Lee\n", 2001);

    $this->actingAs($admin)->post(route('students.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', $contents),
    ])->assertSessionHasErrors('file');

    $this->assertDatabaseCount('students', 0);
});

test('unapproved users cannot import students', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('students.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', "student_number,first_name,middle_name,last_name\n1,Pat,,Lee\n"),
    ])->assertForbidden();

    $this->assertDatabaseCount('students', 0);
});

test('an optional section applies only to newly imported students', function () {
    $admin = User::factory()->administrator()->create();
    $section = Section::factory()->create();
    $existing = Student::factory()->create(['student_number' => 'EXISTING', 'section_id' => null]);
    $contents = "student_number,first_name,middle_name,last_name\nEXISTING,Other,,Person\nNEW,Pat,,Lee\n";

    $this->actingAs($admin)->post(route('students.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', $contents),
        'section_id' => $section->id,
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('students', ['student_number' => 'NEW', 'section_id' => $section->id]);
    expect($existing->fresh()->section_id)->toBeNull();
    $this->actingAs($admin)->post(route('students.import.store'), [
        'file' => UploadedFile::fake()->createWithContent('students.csv', $contents),
        'section_id' => 999999,
    ])->assertSessionHasErrors('section_id');
});
