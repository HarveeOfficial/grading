<?php

namespace App;

use App\Http\Requests\SaveStudentRequest;
use App\Models\Student;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use ZipArchive;

class StudentImporter
{
    private const HEADERS = ['student_number', 'first_name', 'middle_name', 'last_name'];

    private const MAX_ROWS = 2000;

    /**
     * @return array{imported: int, issues: list<array{row: int, message: string}>}
     */
    public function import(UploadedFile $file, ?int $sectionId = null, ?int $departmentId = null): array
    {
        $path = $file->getPathname();
        if (! is_readable($path)) {
            throw ValidationException::withMessages(['file' => 'The uploaded file could not be read.']);
        }

        $rows = strtolower($file->getClientOriginalExtension()) === 'csv'
            ? $this->csvRows($path)
            : $this->xlsxRows($path);

        $issues = [];
        $validRows = [];
        foreach ($rows as $row) {
            if ($row['error'] !== null) {
                $issues[] = ['row' => $row['row'], 'message' => $row['error']];

                continue;
            }

            $values = $row['values'];
            if (! collect($values)->contains(fn ($value): bool => $value !== null && trim((string) $value) !== '')) {
                continue;
            }

            if (count($values) !== count(self::HEADERS)) {
                $issues[] = ['row' => $row['row'], 'message' => 'The row must contain exactly four columns.'];

                continue;
            }

            if (collect($values)->contains(fn ($value): bool => ! is_string($value) && $value !== null)) {
                $issues[] = ['row' => $row['row'], 'message' => 'Cells must contain text or numbers, not formulas or other values.'];

                continue;
            }

            if (collect($values)->contains(fn ($value): bool => $value !== null && ! mb_check_encoding($value, 'UTF-8'))) {
                $issues[] = ['row' => $row['row'], 'message' => 'Text must be UTF-8 encoded.'];

                continue;
            }

            $data = array_combine(self::HEADERS, array_map(
                fn (?string $value): ?string => $value === null || trim($value) === '' ? null : trim($value),
                $values,
            ));
            $validator = Validator::make($data, SaveStudentRequest::studentFields());
            if ($validator->fails()) {
                $issues[] = ['row' => $row['row'], 'message' => implode(' ', $validator->errors()->all())];

                continue;
            }

            $validRows[] = ['row' => $row['row'], 'data' => $validator->validated()];
        }

        if ($validRows === [] && $issues === []) {
            throw ValidationException::withMessages(['file' => 'The file must contain at least one student row.']);
        }

        $imported = 0;
        DB::transaction(function () use ($validRows, $sectionId, $departmentId, &$issues, &$imported): void {
            foreach ($validRows as $row) {
                try {
                    DB::transaction(fn () => Student::create([...$row['data'], 'section_id' => $sectionId, 'department_id' => $departmentId]));
                    $imported++;
                } catch (UniqueConstraintViolationException $exception) {
                    $issues[] = [
                        'row' => $row['row'],
                        'message' => 'Duplicate student number: '.$row['data']['student_number'].' (including archived students).',
                    ];
                }
            }
        });

        usort($issues, fn (array $a, array $b): int => $a['row'] <=> $b['row']);

        return ['imported' => $imported, 'issues' => $issues];
    }

    /**
     * @return list<array{row: int, values: array, error: string|null}>
     */
    private function csvRows(string $path): array
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages(['file' => 'The CSV file could not be read.']);
        }

        try {
            $headers = fgetcsv($stream, 0, ',', '"', '');
            $this->validateHeaders($headers === false ? [] : $headers);
            $rows = [];
            $rowNumber = 1;
            while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
                $rowNumber++;
                if ($rowNumber > self::MAX_ROWS + 1) {
                    throw ValidationException::withMessages(['file' => 'The file exceeds the 2,000-row limit.']);
                }
                $rows[] = ['row' => $rowNumber, 'values' => $values, 'error' => null];
            }
            if (! feof($stream)) {
                throw ValidationException::withMessages(['file' => 'The CSV file could not be read completely.']);
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    /**
     * @return list<array{row: int, values: array, error: string|null}>
     */
    private function xlsxRows(string $path): array
    {
        $this->validateArchive($path);

        try {
            $reader = new Xlsx;
            $reader->setReadFilter(new class(self::MAX_ROWS + 1) implements IReadFilter
            {
                public function __construct(private int $maxRow) {}

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= $this->maxRow && in_array($columnAddress, ['A', 'B', 'C', 'D'], true);
                }
            });
            $sheets = $reader->listWorksheetInfo($path);
            if ($sheets === []) {
                throw ValidationException::withMessages(['file' => 'The workbook must contain a worksheet.']);
            }
            $first = $sheets[0];
            if ($first['totalRows'] > self::MAX_ROWS + 1) {
                throw ValidationException::withMessages(['file' => 'The file exceeds the 2,000-row limit.']);
            }
            if ($first['totalColumns'] > 4) {
                throw ValidationException::withMessages(['file' => 'The first worksheet must contain only the four specified columns.']);
            }

            $reader->setLoadSheetsOnly($first['worksheetName']);
            $spreadsheet = $reader->load($path);
            try {
                $sheet = $spreadsheet->getSheet(0);
                $rows = [];
                for ($rowNumber = 1; $rowNumber <= $first['totalRows']; $rowNumber++) {
                    $values = [];
                    $hasFormula = false;
                    foreach (['A', 'B', 'C', 'D'] as $column) {
                        $cell = $sheet->getCell($column.$rowNumber);
                        if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                            $hasFormula = true;
                            $values[] = null;
                        } elseif ($cell->getValue() === null) {
                            $values[] = null;
                        } elseif (is_string($cell->getValue())) {
                            $values[] = $cell->getValue();
                        } elseif ($cell->getValue() instanceof RichText) {
                            $values[] = $cell->getValue()->getPlainText();
                        } elseif (is_int($cell->getValue()) || is_float($cell->getValue())) {
                            $values[] = $cell->getFormattedValue();
                        } else {
                            $values[] = null;
                            $hasFormula = true;
                        }
                    }

                    if ($rowNumber === 1) {
                        if ($hasFormula) {
                            throw ValidationException::withMessages(['file' => 'The header cannot contain formulas.']);
                        }
                        $this->validateHeaders($values);
                    } else {
                        $rows[] = [
                            'row' => $rowNumber,
                            'values' => $values,
                            'error' => $hasFormula ? 'Cells must contain text or numbers, not formulas or other values.' : null,
                        ];
                    }
                }

                if ($first['totalRows'] === 0) {
                    $this->validateHeaders([]);
                }

                return $rows;
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        } catch (SpreadsheetException $exception) {
            throw ValidationException::withMessages(['file' => 'The Excel workbook could not be read.']);
        }
    }

    private function validateHeaders(array $headers): void
    {
        $normalized = array_map(function ($value): string {
            if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8')) {
                return '';
            }
            $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);

            return strtolower(preg_replace('/[\s-]+/', '_', trim($value)));
        }, $headers);

        if ($normalized !== self::HEADERS) {
            throw ValidationException::withMessages([
                'file' => 'The header must be: student_number, first_name, middle_name, last_name.',
            ]);
        }
    }

    private function validateArchive(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => 'The Excel workbook could not be read.']);
        }

        try {
            $size = 0;
            if ($zip->numFiles > 2000) {
                throw ValidationException::withMessages(['file' => 'The workbook contains too many files.']);
            }
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                if ($entry === false) {
                    throw ValidationException::withMessages(['file' => 'The Excel workbook could not be read.']);
                }
                $size += $entry['size'];
                if ($size > 50 * 1024 * 1024) {
                    throw ValidationException::withMessages(['file' => 'The expanded workbook is too large.']);
                }
            }
            foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml'] as $required) {
                if ($zip->locateName($required) === false) {
                    throw ValidationException::withMessages(['file' => 'The file is not a valid .xlsx workbook.']);
                }
            }
        } finally {
            $zip->close();
        }
    }
}
