<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SchoolBackupManager
{
    public const FORMAT_VERSION = '1.0';

    /**
     * Ordered for foreign-key safe restoration.
     */
    public const INCLUDED_TABLES = [
        'classes',
        'students',
        'staff',
        'attendance',
        'timetable',
        'exams',
        'results',
        'fees',
        'library',
        'transport',
        'notices',
    ];

    /**
     * Reverse dependency order for cleanup before restoration.
     */
    public const DELETE_ORDER = [
        'results',
        'attendance',
        'timetable',
        'fees',
        'exams',
        'students',
        'staff',
        'classes',
        'library',
        'transport',
        'notices',
    ];

    public const EXCLUDED_DATA = [
        'users & authentication credentials (accounts, passwords, roles, permissions, sessions)',
        'invoices, payment receipts & platform billing records',
        'support_tickets & erp_activity audit logs',
        'uploaded files, school logos & media attachments',
        'extended suite/portal tables outside the 11 core school tables',
        'off-site cloud replication (snapshots are stored on local disk only)',
    ];

    public static function recoveryContract(int $schoolId, ?string $filePath = null): array
    {
        $examplePath = $filePath ?? "backups/school_backups/school_{$schoolId}/<backup-file>.json";

        return [
            'scope' => 'selected_core_school_tables',
            'full_database_recovery' => false,
            'offsite_replication' => false,
            'storage_disk' => 'local',
            'restore_command' => "php artisan school:backup-restore {$examplePath} --school={$schoolId}",
            'manual_steps_required' => [
                'Ensure database migrations are applied before running restore.',
                'Download the JSON snapshot manually for off-site storage.',
                'Re-create or re-link user login accounts, uploaded media/logos, and billing/extended module records separately.',
            ],
        ];
    }

    public function createBackup(int $schoolId, string $createdBy): object
    {
        $school = DB::table('schools')->find($schoolId);
        if (!$school) {
            throw new RuntimeException("School #{$schoolId} not found.");
        }

        $tables = [];
        $tableCounts = [];
        foreach (self::INCLUDED_TABLES as $table) {
            $rows = DB::table($table)->where('school_id', $schoolId)->orderBy('id')->get()->toArray();
            $tables[$table] = $rows;
            $tableCounts[$table] = count($rows);
        }

        $tablesJson = json_encode($tables, JSON_THROW_ON_ERROR);
        $checksum = hash('sha256', $tablesJson);

        $dir = "backups/school_backups/school_{$schoolId}";
        $fileName = 'backup-' . now()->format('Y-m-d-His') . '-' . Str::lower(Str::random(8)) . '.json';
        $filePath = "{$dir}/{$fileName}";

        $snapshot = [
            'manifest' => [
                'format_version' => self::FORMAT_VERSION,
                'school_id' => $schoolId,
                'school_name' => $school->name,
                'exported_at' => now()->toIso8601String(),
                'checksum_sha256' => $checksum,
                'included_tables' => $tableCounts,
                'excluded_data' => self::EXCLUDED_DATA,
                'restore_order' => self::INCLUDED_TABLES,
            ],
            'recovery_contract' => self::recoveryContract($schoolId, $filePath),
            'school' => $school,
            'exported_at' => now()->toIso8601String(),
            'tables' => $tables,
        ];

        $content = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        $expectedBytes = strlen($content);

        $disk = Storage::disk('local');
        if (!$disk->put($filePath, $content)) {
            throw new RuntimeException("Failed to write backup file to {$filePath}.");
        }

        if (!$disk->exists($filePath) || $disk->size($filePath) !== $expectedBytes) {
            $disk->delete($filePath);
            throw new RuntimeException("Backup write verification failed for {$filePath}.");
        }

        $readBack = $disk->get($filePath);
        if (!is_string($readBack) || hash('sha256', $readBack) !== hash('sha256', $content)) {
            $disk->delete($filePath);
            throw new RuntimeException("Backup content verification failed for {$filePath}.");
        }

        $backupId = DB::table('school_backups')->insertGetId([
            'school_id' => $schoolId,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'size_bytes' => $expectedBytes,
            'storage_type' => 'local',
            'created_by' => $createdBy,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('school_backups')->find($backupId);
    }

    /**
     * Restore a verified backup JSON snapshot into the target school (or manifest school_id)
     * inside a single transaction, remapping dependent foreign keys cleanly.
     *
     * @return array<string, int> Restored row counts per table
     */
    public function restoreBackup(string $diskPath, ?int $targetSchoolId = null): array
    {
        $disk = Storage::disk('local');
        if (!$disk->exists($diskPath)) {
            throw new RuntimeException("Backup file not found: {$diskPath}");
        }

        $decoded = json_decode((string) $disk->get($diskPath), true, 512, JSON_THROW_ON_ERROR);
        $manifest = $decoded['manifest'] ?? null;
        $tables = $decoded['tables'] ?? null;

        if (!is_array($manifest) || !is_array($tables)) {
            throw new RuntimeException('Invalid backup snapshot: missing manifest or tables payload.');
        }

        if (($manifest['format_version'] ?? null) !== self::FORMAT_VERSION) {
            throw new RuntimeException('Unsupported backup format version.');
        }

        $expectedChecksum = (string) ($manifest['checksum_sha256'] ?? '');
        $actualChecksum = hash('sha256', json_encode($tables, JSON_THROW_ON_ERROR));
        if ($expectedChecksum === '' || !hash_equals($expectedChecksum, $actualChecksum)) {
            throw new RuntimeException('Backup checksum verification failed.');
        }

        $schoolId = $targetSchoolId ?? (int) ($manifest['school_id'] ?? 0);
        if ($schoolId <= 0 || !DB::table('schools')->where('id', $schoolId)->exists()) {
            throw new RuntimeException("Target school #{$schoolId} does not exist.");
        }

        return DB::transaction(function () use ($schoolId, $tables) {
            foreach (self::DELETE_ORDER as $table) {
                DB::table($table)->where('school_id', $schoolId)->delete();
            }

            $classMap = [];
            $studentMap = [];
            $staffMap = [];
            $examMap = [];
            $restored = [];

            foreach (self::INCLUDED_TABLES as $table) {
                $rows = $tables[$table] ?? [];
                if (!is_array($rows)) {
                    throw new RuntimeException("Invalid table payload for {$table}.");
                }

                $validColumns = array_flip(Schema::getColumnListing($table));
                $count = 0;

                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }

                    $oldId = $row['id'] ?? null;
                    unset($row['id']);
                    $row['school_id'] = $schoolId;

                    if (isset($row['class_id']) && isset($classMap[$row['class_id']])) {
                        $row['class_id'] = $classMap[$row['class_id']];
                    }
                    if (isset($row['student_id']) && isset($studentMap[$row['student_id']])) {
                        $row['student_id'] = $studentMap[$row['student_id']];
                    }
                    if (isset($row['staff_id']) && isset($staffMap[$row['staff_id']])) {
                        $row['staff_id'] = $staffMap[$row['staff_id']];
                    }
                    if (isset($row['exam_id']) && isset($examMap[$row['exam_id']])) {
                        $row['exam_id'] = $examMap[$row['exam_id']];
                    }

                    if ($table === 'fees') {
                        if (array_key_exists('discount_id', $row) && $row['discount_id'] !== null && !DB::table('fee_discounts')->where('id', $row['discount_id'])->where('school_id', $schoolId)->exists()) {
                            $row['discount_id'] = null;
                        }
                        if (array_key_exists('batch_id', $row) && $row['batch_id'] !== null && !DB::table('fee_assignment_batches')->where('id', $row['batch_id'])->where('school_id', $schoolId)->exists()) {
                            $row['batch_id'] = null;
                        }
                    }

                    $payload = array_intersect_key($row, $validColumns);
                    $newId = DB::table($table)->insertGetId($payload);

                    if ($oldId !== null) {
                        match ($table) {
                            'classes' => $classMap[$oldId] = $newId,
                            'students' => $studentMap[$oldId] = $newId,
                            'staff' => $staffMap[$oldId] = $newId,
                            'exams' => $examMap[$oldId] = $newId,
                            default => null,
                        };
                    }

                    $count++;
                }

                $restored[$table] = $count;
            }

            return $restored;
        });
    }
}
