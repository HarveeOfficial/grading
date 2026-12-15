<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 30px 32px;
        }

        body {
            color: #000;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        .heading {
            margin-bottom: 12px;
            text-align: center;
        }

        .organization {
            font-size: 12px;
            font-weight: bold;
        }

        h1 {
            font-size: 12px;
            margin: 12px 0 2px;
            text-transform: uppercase;
        }

        .details {
            margin-bottom: 8px;
            width: 100%;
        }

        .details td {
            padding: 1px 5px 1px 0;
            vertical-align: top;
        }

        .details .label {
            white-space: nowrap;
            width: 16%;
        }

        .details .value {
            font-weight: bold;
            width: 34%;
        }

        .results {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        .results thead {
            display: table-header-group;
        }

        .results th,
        .results td {
            border: 1px solid #000;
            overflow-wrap: break-word;
            padding: 3px;
        }

        .results th {
            font-size: 9px;
            text-align: center;
        }

        .results tr {
            page-break-inside: avoid;
        }

        .number,
        .grade {
            text-align: center;
        }

    </style>
</head>
<body>
    @php($displayGrade = fn ($grade) => $grade === null ? '-' : rtrim(rtrim(number_format($grade, 6, '.', ''), '0'), '.'))

    <div class="heading">
        <div class="organization">{{ config('app.name') }}</div>
        <h1>{{ __('Grade Report') }}</h1>
        <strong>{{ __('Final Grade') }}</strong>
    </div>

    <table class="details">
        <tr>
            <td class="label">{{ __('Instructor') }}:</td>
            <td class="value">{{ $classRecord->teacher->name }}</td>
            <td class="label">{{ __('Period') }}:</td>
            <td class="value">{{ $classRecord->semester->name }} / {{ $classRecord->academicYear->name }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Subject code') }}:</td>
            <td class="value">{{ $classRecord->subject->code }}</td>
            <td class="label">{{ __('Date') }}:</td>
            <td class="value">{{ now()->format('F j, Y') }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Description') }}:</td>
            <td class="value">{{ $classRecord->subject->title }}</td>
            <td class="label">{{ __('Class / Section') }}:</td>
            <td class="value">{{ $classRecord->section->label() }}</td>
        </tr>
    </table>

    <table class="results">
        <colgroup>
            <col style="width: 5%">
            <col style="width: 15%">
            <col style="width: 33%">
            <col style="width: 11%">
            <col style="width: 12%">
            <col style="width: 12%">
            <col style="width: 12%">
        </colgroup>
        <thead>
            <tr>
                <th>{{ __('No.') }}</th>
                <th>{{ __('ID No.') }}</th>
                <th>{{ __('Name') }}</th>
                <th>{{ __('Course') }}</th>
                <th>{{ __('Midterm') }}</th>
                <th>{{ __('Final') }}</th>
                <th>{{ __('Final Grade') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $student)
                @php($studentGrades = $gradesByStudent[$student->id])
                <tr>
                    <td class="number">{{ $loop->iteration }}</td>
                    <td>{{ $student->student_number }}</td>
                    <td>{{ $student->last_name }}, {{ $student->first_name }} {{ $student->middle_name }}</td>
                    <td>{{ $classRecord->section->course->code }}</td>
                    @foreach (['midterm', 'final'] as $periodName)
                        <td class="grade">
                            {{ $studentGrades['periods'][$periodName]['grade'] === null ? $studentGrades['periods'][$periodName]['status'] : $displayGrade($studentGrades['periods'][$periodName]['grade']) }}
                        </td>
                    @endforeach
                    <td class="grade">
                        {{ $displayGrade($studentGrades['overall']['grade']) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="number">{{ __('No students enrolled.') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
