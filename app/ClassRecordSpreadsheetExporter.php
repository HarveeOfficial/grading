<?php

namespace App;

use App\Models\ClassRecord;
use App\Models\GradingPeriod;
use App\Models\Student;
use App\Models\StudentScore;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClassRecordSpreadsheetExporter
{
    private const HEADER_FILL = '1F2937';

    private const BAND_FILL = 'F3F4F6';

    private const BORDER_COLOR = 'D1D5DB';

    private const MISSING_FILL = 'FEE2E2';

    private const MISSING_FONT = 'B91C1C';

    /**
     * @param  Collection<int, GradingPeriod>  $periods
     * @param  Collection<int, Student>  $students
     * @param  array<int, array<string, mixed>>  $gradesByStudent
     * @param  Collection<string, StudentScore>  $scoreMap
     */
    public function record(ClassRecord $classRecord, Collection $periods, Collection $students, array $gradesByStudent, Collection $scoreMap, ?Spreadsheet $spreadsheet = null, bool $useClassTitle = false): Spreadsheet
    {
        $format = fn (mixed $number): ?float => $number === null ? null : round((float) $number, 6);

        $header = ['Student Number', 'Last Name', 'First Name'];
        $gradeColumns = [];
        $periodGroups = [];
        $componentGroups = [];
        $activityColumns = [];
        $componentColors = ['FEF3C7', 'DCFCE7', 'DBEAFE', 'FCE7F3'];
        foreach ($periods as $period) {
            $periodStart = count($header) + 1;
            foreach ($period->gradingComponents as $component) {
                $componentStart = count($header) + 1;
                foreach ($component->assessmentActivities as $activity) {
                    $header[] = $activity->name."\n(/".$this->trimNumber((float) $activity->maximum).')';
                    $activityColumns[] = count($header);
                }
                array_push($header, 'Raw', 'Max', "Weighted\n(".$this->trimNumber((float) $component->weight).'%)');
                $componentGroups[] = [
                    'start' => $componentStart,
                    'end' => count($header),
                    'name' => $component->name,
                    'color' => $componentColors[count($componentGroups) % count($componentColors)],
                ];
            }
            $header[] = ucfirst($period->name).' Grade';
            $gradeColumns[] = count($header);
            $periodGroups[] = ['start' => $periodStart, 'end' => count($header), 'name' => ucfirst($period->name)];
        }
        array_push($header, 'Overall', 'Remarks');

        $rows = [];
        $formulaRows = [];
        $baseGrade = (float) ($classRecord->gradingTemplate?->base_grade ?? 50);
        foreach ($students as $student) {
            $grades = $gradesByStudent[$student->id];
            $row = [$student->student_number, $student->last_name, $student->first_name];
            $formulaRow = [];
            $studentGradeColumns = [];
            foreach ($periods as $period) {
                $periodGrades = $grades['periods'][$period->name] ?? null;
                $periodWeightedColumns = [];
                foreach ($period->gradingComponents as $component) {
                    $rawActivityCells = [];
                    $maximums = [];
                    foreach ($component->assessmentActivities as $activity) {
                        $row[] = $format($scoreMap->get($student->id.'-'.$activity->id)?->value);
                        $activityColumn = Coordinate::stringFromColumnIndex(count($row));
                        if ($activity->include_in_raw) {
                            $rawActivityCells[] = $activityColumn.'{row}';
                        }
                        if ($activity->include_in_maximum) {
                            $maximums[] = (float) $activity->maximum;
                        }
                    }
                    $result = $periodGrades['components'][$component->id] ?? [];
                    $rawColumn = count($row) + 1;
                    $maximumColumn = $rawColumn + 1;
                    $weightedColumn = $rawColumn + 2;
                    array_push($row, $format($result['raw'] ?? null), $format($result['maximum'] ?? null), $format($result['weighted'] ?? null));
                    $periodWeightedColumns[] = $weightedColumn;
                    if (is_numeric($result['raw'] ?? null) && is_numeric($result['maximum'] ?? null) && is_numeric($result['weighted'] ?? null)) {
                        $rawFormula = $rawActivityCells === [] ? '=0' : '=SUM('.implode(',', $rawActivityCells).')';
                        $maximumFormula = '=SUM('.implode(',', array_map(fn (float $maximum): string => $this->trimNumber($maximum), $maximums)).')';

                        $formulaRow[$rawColumn] = $rawFormula;
                        $formulaRow[$maximumColumn] = $maximumFormula;
                        $formulaRow[$weightedColumn] = '='.Coordinate::stringFromColumnIndex($rawColumn).'{row}/'.Coordinate::stringFromColumnIndex($maximumColumn).'{row}*'.$this->trimNumber((float) $component->weight);
                    }
                }
                $gradeColumn = count($row) + 1;
                $row[] = $periodGrades === null ? '' : ($periodGrades['grade'] === null ? $periodGrades['status'] : $format($periodGrades['grade']));
                if ($periodWeightedColumns !== []) {
                    $weightedCells = array_map(
                        fn (int $column): string => Coordinate::stringFromColumnIndex($column).'{row}',
                        $periodWeightedColumns
                    );
                    $gradeFormula = '('.implode('+', $weightedCells).')/2+'.$this->trimNumber($baseGrade);
                    $formulaRow[$gradeColumn] = is_numeric($periodGrades['grade'] ?? null)
                        ? '='.$gradeFormula
                        : '=IF(COUNT('.implode(',', $weightedCells).')='.count($weightedCells).','.$gradeFormula.',"Not configured")';
                } else {
                    $formulaRow[$gradeColumn] = '="Not configured"';
                }
                $studentGradeColumns[$period->name] = $gradeColumn;
            }
            $overallColumn = count($row) + 1;
            array_push($row, $format($grades['overall']['grade']), $grades['overall']['remark']);
            if (isset($studentGradeColumns[GradingPeriod::MIDTERM], $studentGradeColumns[GradingPeriod::FINAL])) {
                $periodGradeCells = array_map(
                    fn (int $column): string => Coordinate::stringFromColumnIndex($column).'{row}',
                    [$studentGradeColumns[GradingPeriod::MIDTERM], $studentGradeColumns[GradingPeriod::FINAL]]
                );
                $overallFormula = '('.implode('+', $periodGradeCells).')/2';
                $formulaRow[$overallColumn] = is_numeric($grades['overall']['grade'])
                    ? '='.$overallFormula
                    : '=IF(COUNT('.implode(',', $periodGradeCells).')=2,'.$overallFormula.',"")';
            } else {
                $formulaRow[$overallColumn] = '=""';
            }
            $overallCell = Coordinate::stringFromColumnIndex($overallColumn).'{row}';
            $formulaRow[$overallColumn + 1] = '=IF(ISNUMBER('.$overallCell.'),IF('.$overallCell.'>=74.5,"Passed",IF('.$overallCell.'<0,"IP","Failed")),"Not configured")';
            $rows[] = $row;
            $formulaRows[] = $formulaRow;
        }

        if ($spreadsheet === null) {
            $spreadsheet = $this->newWorkbook();
            $sheet = $spreadsheet->getActiveSheet();
        } else {
            $sheet = $spreadsheet->createSheet();
        }

        if ($useClassTitle) {
            $subject = str_replace(Worksheet::getInvalidCharacters(), ' ', $classRecord->subject->code);
            $section = str_replace(Worksheet::getInvalidCharacters(), ' ', $classRecord->section->name);
            $subject = trim(preg_replace('/[\x00-\x1F]/u', '', $subject), " \t\n\r\0\x0B'");
            $section = trim(preg_replace('/[\x00-\x1F]/u', '', $section), " \t\n\r\0\x0B'");
            $subject = mb_substr($subject !== '' ? $subject : 'Class', 0, 20);
            $section = mb_substr($section, 0, 28 - mb_strlen($subject));
            $sheet->setTitle(trim($subject.($section !== '' ? ' - '.$section : ''), " \t\n\r\0\x0B'"));
        } else {
            $sheet->setTitle('Class Record');
        }
        $periodRow = $this->writeHeaderBlock($sheet, $classRecord, 'Class Record', count($header));
        $componentRow = $periodRow + 1;
        $headerRow = $periodRow + 2;
        $lastRow = $this->writeTable($sheet, $headerRow, $header, $rows, $gradeColumns, $formulaRows);
        $lastColumn = Coordinate::stringFromColumnIndex(count($header));

        $sheet->getStyle("A{$periodRow}:{$lastColumn}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1F2937']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BORDER_COLOR]]],
        ]);
        $sheet->mergeCells("A{$periodRow}:C{$periodRow}");
        $sheet->setCellValueExplicit("A{$periodRow}", 'Profile details', DataType::TYPE_STRING);
        $sheet->mergeCells("A{$componentRow}:C{$componentRow}");
        $sheet->setCellValueExplicit("A{$componentRow}", 'Student details', DataType::TYPE_STRING);

        foreach ($periodGroups as $group) {
            $start = Coordinate::stringFromColumnIndex($group['start']);
            $end = Coordinate::stringFromColumnIndex($group['end']);
            if ($group['start'] !== $group['end']) {
                $sheet->mergeCells("{$start}{$periodRow}:{$end}{$periodRow}");
            }
            $sheet->setCellValueExplicit("{$start}{$periodRow}", $group['name'], DataType::TYPE_STRING);
        }
        foreach ($gradeColumns as $columnNumber) {
            $column = Coordinate::stringFromColumnIndex($columnNumber);
            $sheet->setCellValueExplicit("{$column}{$componentRow}", 'Period result', DataType::TYPE_STRING);
        }
        $overallColumn = Coordinate::stringFromColumnIndex(count($header) - 1);
        $sheet->mergeCells("{$overallColumn}{$periodRow}:{$lastColumn}{$periodRow}");
        $sheet->setCellValueExplicit("{$overallColumn}{$periodRow}", 'Overall results', DataType::TYPE_STRING);
        $sheet->mergeCells("{$overallColumn}{$componentRow}:{$lastColumn}{$componentRow}");
        $sheet->setCellValueExplicit("{$overallColumn}{$componentRow}", 'Final results', DataType::TYPE_STRING);
        foreach ($componentGroups as $group) {
            $start = Coordinate::stringFromColumnIndex($group['start']);
            $end = Coordinate::stringFromColumnIndex($group['end']);
            $sheet->getStyle("{$start}{$componentRow}:{$end}{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($group['color']);
            $sheet->mergeCells("{$start}{$componentRow}:{$end}{$componentRow}");
            $sheet->setCellValueExplicit("{$start}{$componentRow}", $group['name'], DataType::TYPE_STRING);
            if ($lastRow > $headerRow) {
                $totalsStart = Coordinate::stringFromColumnIndex($group['end'] - 2);
                $sheet->getStyle("{$totalsStart}".($headerRow + 1).":{$end}{$lastRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($group['color']);
            }
        }
        foreach ($activityColumns as $columnNumber) {
            $column = Coordinate::stringFromColumnIndex($columnNumber);
            for ($rowNumber = $headerRow + 1; $rowNumber <= $lastRow; $rowNumber++) {
                $cell = $sheet->getCell("{$column}{$rowNumber}");
                if ($cell->getValue() === null || $cell->getValue() === '') {
                    $cell->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');
                }
            }
        }
        for ($columnNumber = 1; $columnNumber <= count($header); $columnNumber++) {
            $column = Coordinate::stringFromColumnIndex($columnNumber);
            $sheet->getColumnDimension($column)->setAutoSize(false)->setWidth($columnNumber <= 3 ? 18 : 15);
        }
        $sheet->getRowDimension($periodRow)->setRowHeight(22);
        $sheet->getRowDimension($componentRow)->setRowHeight(24);
        $sheet->getRowDimension($headerRow)->setRowHeight(36);
        $sheet->freezePane('D'.($headerRow + 1));
        $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$headerRow}");
        $sheet->setSelectedCell('A1');

        return $spreadsheet;
    }

    private function newWorkbook(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()->setCreator((string) config('app.name'));

        return $spreadsheet;
    }

    private function writeHeaderBlock(Worksheet $sheet, ClassRecord $classRecord, string $title, int $columnCount): int
    {
        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
        $row = 1;

        $sheet->setCellValueExplicit("A{$row}", (string) config('app.name'), DataType::TYPE_STRING);
        $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(16);
        $row++;

        $sheet->setCellValueExplicit("A{$row}", $title, DataType::TYPE_STRING);
        $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
        $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(12);
        $row++;

        $lines = [
            $classRecord->subject->code.' - '.$classRecord->subject->title,
            'Section: '.$classRecord->section->label(),
            'Academic year / semester: '.$classRecord->academicYear->name.' / '.$classRecord->semester->name,
            'Instructor: '.$classRecord->teacher->name,
            'Generated: '.now()->format('F j, Y g:i A'),
        ];
        foreach ($lines as $line) {
            $sheet->setCellValueExplicit("A{$row}", $line, DataType::TYPE_STRING);
            $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
            $row++;
        }

        return $row + 1;
    }

    /**
     * @param  list<string>  $header
     * @param  list<list<mixed>>  $rows
     * @param  list<int>  $gradeColumns  1-based column numbers that may contain grade statuses
     * @param  list<array<int, string>>  $formulaRows  1-based columns mapped to formulas using a {row} placeholder
     */
    private function writeTable(Worksheet $sheet, int $headerRow, array $header, array $rows, array $gradeColumns, array $formulaRows): int
    {
        $columnCount = count($header);
        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);

        foreach ($header as $index => $label) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValueExplicit("{$column}{$headerRow}", $label, DataType::TYPE_STRING);
        }
        $headerRange = "A{$headerRow}:{$lastColumn}{$headerRow}";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_FILL]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(32);

        $rowNumber = $headerRow + 1;
        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $colIndex => $value) {
                $column = Coordinate::stringFromColumnIndex($colIndex + 1);
                $cell = "{$column}{$rowNumber}";
                $formula = $formulaRows[$rowIndex][$colIndex + 1] ?? null;
                if ($formula !== null) {
                    $sheet->setCellValue($cell, str_replace('{row}', (string) $rowNumber, $formula));

                    continue;
                }
                if (is_int($value) || is_float($value)) {
                    $sheet->setCellValue($cell, $value);
                } else {
                    $sheet->setCellValueExplicit($cell, (string) ($value ?? ''), DataType::TYPE_STRING);
                }
            }
            if ($rowIndex % 2 === 1) {
                $sheet->getStyle("A{$rowNumber}:{$lastColumn}{$rowNumber}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BAND_FILL]],
                ]);
            }
            $rowNumber++;
        }
        $lastRow = max($headerRow, $rowNumber - 1);

        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$lastRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BORDER_COLOR]]],
        ]);

        if ($lastRow > $headerRow) {
            foreach ($gradeColumns as $columnNumber) {
                $column = Coordinate::stringFromColumnIndex($columnNumber);
                $firstDataRow = $headerRow + 1;
                $condition = new Conditional;
                $condition->setConditionType(Conditional::CONDITION_EXPRESSION);
                $condition->setConditions(['OR('.$column.$firstDataRow.'="Not configured",'.$column.$firstDataRow.'="INC")']);
                $condition->getStyle()->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::MISSING_FILL], 'endColor' => ['rgb' => self::MISSING_FILL]],
                    'font' => ['color' => ['rgb' => self::MISSING_FONT], 'bold' => true],
                ]);
                $sheet->getStyle("{$column}{$firstDataRow}:{$column}{$lastRow}")->setConditionalStyles([$condition]);
            }
        }

        foreach (range(1, $columnCount) as $columnNumber) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnNumber))->setAutoSize(true);
        }

        return $lastRow;
    }

    private function trimNumber(float $number): string
    {
        return rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');
    }
}
