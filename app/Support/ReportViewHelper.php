<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class ReportViewHelper
{
    public const TAB_PERMISSIONS = [
        'fees' => ['Fees 360', 'module.fees'],
        'attendance' => ['Attendance 360', 'module.attendance'],
        'transport' => ['Transport 360', 'module.transport'],
        'staff' => ['Staff 360', 'module.staff'],
        'marksheet' => ['Marksheet Register', 'module.results'],
    ];

    public const ALLOWED_STATUSES = [
        'Paid',
        'Pending',
        'Present',
        'Absent',
        'Late',
    ];

    /**
     * @param array<string, mixed> $raw
     * @return array{q?: string, status?: string, from?: string, to?: string}
     */
    public static function sanitizeFilters(array $raw): array
    {
        $clean = [];

        $q = trim((string) ($raw['q'] ?? ''));
        if ($q !== '') {
            $clean['q'] = mb_substr($q, 0, 120);
        }

        $status = trim((string) ($raw['status'] ?? ''));
        if ($status !== '' && in_array($status, self::ALLOWED_STATUSES, true)) {
            $clean['status'] = $status;
        }

        foreach (['from', 'to'] as $dateKey) {
            $val = trim((string) ($raw[$dateKey] ?? ''));
            if ($val !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
                try {
                    $parsed = Carbon::createFromFormat('Y-m-d', $val);
                    if ($parsed && $parsed->format('Y-m-d') === $val) {
                        $clean[$dateKey] = $val;
                    }
                } catch (\Throwable) {
                }
            }
        }

        return $clean;
    }

    /**
     * @return array{q?: string, status?: string, from?: string, to?: string}
     */
    public static function parseFiltersQuery(?string $query): array
    {
        if (!$query) {
            return [];
        }

        $parsed = [];
        parse_str(ltrim($query, '?'), $parsed);

        return is_array($parsed) ? self::sanitizeFilters($parsed) : [];
    }
}
