<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class CsvImportValidator
{
    public const EXPECTED_HEADERS = [
        'students' => [
            ['name', 'admission', 'guardian', 'phone'],
            ['name', 'admission'],
        ],
        'staff' => [
            ['name', 'email', 'position'],
            ['name', 'email'],
        ],
        'classes' => [
            ['name', 'year'],
            ['name'],
        ],
    ];

    /**
     * Parse RFC 4180 CSV (supporting quoted multiline values) and validate header + rows.
     *
     * @return array{
     *     headerValid: bool,
     *     headerError: ?string,
     *     hasErrors: bool,
     *     rows: list<array{row_number: int, cols: list<string>, normalized: array<string, string>, valid: bool, errors: list<string>}>
     * }
     */
    public static function parseAndValidate(string $csvData, string $module, int $schoolId): array
    {
        $rawRows = self::parseCsv($csvData);
        if (empty($rawRows)) {
            return [
                'headerValid' => false,
                'headerError' => 'CSV input is empty.',
                'hasErrors' => true,
                'rows' => [],
            ];
        }

        $header = array_map(
            fn ($h) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))),
            $rawRows[0]
        );
        $allowedHeaders = self::EXPECTED_HEADERS[$module] ?? [];
        $headerValid = false;
        foreach ($allowedHeaders as $candidate) {
            if ($header === $candidate) {
                $headerValid = true;
                break;
            }
        }

        if (!$headerValid) {
            $expectedLabel = implode(',', $allowedHeaders[0] ?? []);
            return [
                'headerValid' => false,
                'headerError' => "Invalid CSV header for '{$module}'. Expected exact header: {$expectedLabel}",
                'hasErrors' => true,
                'rows' => [],
            ];
        }

        $dataRows = array_slice($rawRows, 1);
        if (empty($dataRows)) {
            return [
                'headerValid' => true,
                'headerError' => 'CSV contains header only and no data rows.',
                'hasErrors' => true,
                'rows' => [],
            ];
        }

        $existingAdmissions = $module === 'students'
            ? array_flip(
                DB::table('students')
                    ->where('school_id', $schoolId)
                    ->pluck('admission')
                    ->map(fn ($v) => strtolower(trim((string) $v)))
                    ->all()
            )
            : [];
        $seenAdmissions = [];

        $existingEmails = $module === 'staff'
            ? array_flip(
                DB::table('staff')
                    ->where('school_id', $schoolId)
                    ->pluck('email')
                    ->map(fn ($v) => strtolower(trim((string) $v)))
                    ->all()
            )
            : [];
        $seenEmails = [];

        $validatedRows = [];
        $hasErrors = false;

        foreach ($dataRows as $idx => $cols) {
            $rowNum = $idx + 2; // 1-based CSV row number (row 1 is header)
            $trimmedCols = array_map(fn ($c) => trim((string) $c), $cols);
            $errors = [];

            if ($module === 'classes') {
                $name = $trimmedCols[0] ?? '';
                $year = ($trimmedCols[1] ?? '') !== '' ? $trimmedCols[1] : '2026-27';
                if ($name === '') {
                    $errors[] = 'Class name is required.';
                }
                $normalized = ['name' => $name, 'year' => $year];
            } elseif ($module === 'staff') {
                $name = $trimmedCols[0] ?? '';
                $email = $trimmedCols[1] ?? '';
                $position = ($trimmedCols[2] ?? '') !== '' ? $trimmedCols[2] : 'Teacher';
                if ($name === '') {
                    $errors[] = 'Staff name is required.';
                }
                if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $errors[] = "Invalid email '{$email}'.";
                } else {
                    $emailKey = strtolower($email);
                    if (isset($seenEmails[$emailKey])) {
                        $errors[] = "Duplicate email '{$email}' in CSV.";
                    } elseif (isset($existingEmails[$emailKey])) {
                        $errors[] = "Email '{$email}' already exists in this school.";
                    }
                    $seenEmails[$emailKey] = true;
                }
                $normalized = ['name' => $name, 'email' => $email, 'position' => $position];
            } else {
                $name = $trimmedCols[0] ?? '';
                $admission = $trimmedCols[1] ?? '';
                $guardian = ($trimmedCols[2] ?? '') !== '' ? $trimmedCols[2] : 'Parent';
                $phone = ($trimmedCols[3] ?? '') !== '' ? $trimmedCols[3] : '9999999999';
                if ($name === '') {
                    $errors[] = 'Student name is required.';
                }
                if ($admission === '') {
                    $errors[] = 'Admission number is required.';
                } else {
                    $admKey = strtolower($admission);
                    if (isset($seenAdmissions[$admKey])) {
                        $errors[] = "Duplicate admission '{$admission}' in CSV.";
                    } elseif (isset($existingAdmissions[$admKey])) {
                        $errors[] = "Admission '{$admission}' already exists in this school.";
                    }
                    $seenAdmissions[$admKey] = true;
                }
                $normalized = [
                    'name' => $name,
                    'admission' => $admission,
                    'guardian' => $guardian,
                    'phone' => $phone,
                ];
            }

            $valid = empty($errors);
            if (!$valid) {
                $hasErrors = true;
            }

            $validatedRows[] = [
                'row_number' => $rowNum,
                'cols' => $trimmedCols,
                'normalized' => $normalized,
                'valid' => $valid,
                'errors' => $errors,
            ];
        }

        return [
            'headerValid' => true,
            'headerError' => null,
            'hasErrors' => $hasErrors,
            'rows' => $validatedRows,
        ];
    }

    /**
     * @return list<list<string>>
     */
    private static function parseCsv(string $csvData): array
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, str_replace(["\r\n", "\r"], "\n", $csvData));
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream)) !== false) {
            if ($row === [null] || (count($row) === 1 && trim((string) $row[0]) === '')) {
                continue;
            }
            $rows[] = array_map(fn ($v) => (string) $v, $row);
        }
        fclose($stream);

        return $rows;
    }
}
