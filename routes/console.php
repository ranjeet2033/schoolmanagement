<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('school:backup-restore {path : Local disk relative path to the backup JSON} {--school= : Target school ID (defaults to manifest school_id)}', function (string $path) {
    $schoolOption = $this->option('school');
    $targetSchoolId = $schoolOption !== null && $schoolOption !== '' ? (int) $schoolOption : null;
    $restored = app(\App\Support\SchoolBackupManager::class)->restoreBackup($path, $targetSchoolId);
    $total = array_sum($restored);
    $this->info("Restored {$total} records across " . count($restored) . ' tables.');
})->purpose('Verify checksum and restore a scoped school backup JSON snapshot');
