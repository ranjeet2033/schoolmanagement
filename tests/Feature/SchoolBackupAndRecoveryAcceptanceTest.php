<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SchoolBackupManager;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SchoolBackupAndRecoveryAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private int $sourceSchoolId;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RolesAndPermissionsSeeder::class);

        $superRoleId = DB::table('roles')->where('slug', 'super-admin')->value('id');
        $this->superAdmin = User::create([
            'name' => 'Platform Owner',
            'email' => 'owner@backup.test',
            'password' => Hash::make('password123'),
            'role' => 'Super Admin',
            'role_id' => $superRoleId,
            'school_id' => null,
            'status' => 'Active',
        ]);

        $this->sourceSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Source Academy',
            'city' => 'Jaipur',
            'email' => 'source@backup.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_two_rapid_backups_create_distinct_verified_artifacts_with_manifest(): void
    {
        $this->actingAs($this->superAdmin);

        $this->post(route('platform.schools.backups.create', $this->sourceSchoolId))->assertRedirect();
        $this->post(route('platform.schools.backups.create', $this->sourceSchoolId))->assertRedirect();

        $backups = DB::table('school_backups')
            ->where('school_id', $this->sourceSchoolId)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $backups);
        $this->assertNotSame($backups[0]->file_name, $backups[1]->file_name);
        $this->assertNotSame($backups[0]->file_path, $backups[1]->file_path);

        foreach ($backups as $backup) {
            Storage::disk('local')->assertExists($backup->file_path);
            $decoded = json_decode(Storage::disk('local')->get($backup->file_path), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame(SchoolBackupManager::FORMAT_VERSION, $decoded['manifest']['format_version']);
            $this->assertSame($this->sourceSchoolId, $decoded['manifest']['school_id']);
            $this->assertNotEmpty($decoded['manifest']['checksum_sha256']);
            $this->assertSame(SchoolBackupManager::INCLUDED_TABLES, $decoded['manifest']['restore_order']);
            $this->assertFalse($decoded['recovery_contract']['full_database_recovery']);
            $this->assertFalse($decoded['recovery_contract']['offsite_replication']);
        }
    }

    public function test_sample_school_records_and_dependencies_round_trip_to_disposable_school(): void
    {
        $classId = DB::table('classes')->insertGetId([
            'school_id' => $this->sourceSchoolId, 'name' => 'Grade 8', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $studentId = DB::table('students')->insertGetId([
            'school_id' => $this->sourceSchoolId, 'class_id' => $classId, 'name' => 'Kavya Rao',
            'admission' => 'SRC-101', 'guardian' => 'Meera Rao', 'phone' => '9811111111',
            'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $staffId = DB::table('staff')->insertGetId([
            'school_id' => $this->sourceSchoolId, 'name' => 'Anil Verma',
            'email' => 'anil@backup.test', 'position' => 'Math Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('attendance')->insert([
            'school_id' => $this->sourceSchoolId, 'student_id' => $studentId,
            'day' => '2026-12-18', 'status' => 'Present',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('timetable')->insert([
            'school_id' => $this->sourceSchoolId, 'class_id' => $classId, 'staff_id' => $staffId,
            'name' => 'Algebra', 'day' => 'Monday', 'starts' => '09:00:00', 'ends' => '09:45:00',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $examId = DB::table('exams')->insertGetId([
            'school_id' => $this->sourceSchoolId, 'class_id' => $classId,
            'name' => 'Unit Test 1', 'day' => '2026-12-22', 'maximum' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('results')->insert([
            'school_id' => $this->sourceSchoolId, 'exam_id' => $examId, 'student_id' => $studentId,
            'marks' => 92, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('fees')->insert([
            'school_id' => $this->sourceSchoolId, 'student_id' => $studentId,
            'name' => 'Term Fee', 'amount' => 4500.00, 'day' => '2026-12-15', 'status' => 'Paid',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('library')->insert([
            'school_id' => $this->sourceSchoolId, 'name' => 'Physics Vol 1', 'author' => 'H.C. Verma', 'copies' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('transport')->insert([
            'school_id' => $this->sourceSchoolId, 'name' => 'Route North', 'vehicle' => 'RJ-14-1001', 'driver' => 'Ramesh',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('notices')->insert([
            'school_id' => $this->sourceSchoolId, 'name' => 'Winter Break', 'body' => 'Starts Dec 25', 'day' => '2026-12-19',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        // Unsupported/excluded table record should NOT be backed up or restored
        DB::table('invoices')->insert([
            'school_id' => $this->sourceSchoolId,
            'invoice_number' => 'INV-EXCL-1',
            'description' => 'Excluded Platform Invoice',
            'amount' => 1200.00,
            'total_amount' => 1200.00,
            'status' => 'Paid',
            'issued_at' => '2026-12-01',
            'due_at' => '2026-12-15',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('platform.schools.backups.create', $this->sourceSchoolId))
            ->assertRedirect();

        $backup = DB::table('school_backups')->where('school_id', $this->sourceSchoolId)->first();
        $this->assertNotNull($backup);

        $disposableSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Disposable Recovery School',
            'city' => 'Jaipur',
            'email' => 'disposable@backup.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('school:backup-restore', [
            'path' => $backup->file_path,
            '--school' => $disposableSchoolId,
        ])->assertExitCode(0);

        $restoredClass = DB::table('classes')->where('school_id', $disposableSchoolId)->first();
        $restoredStudent = DB::table('students')->where('school_id', $disposableSchoolId)->first();
        $restoredStaff = DB::table('staff')->where('school_id', $disposableSchoolId)->first();
        $restoredAttendance = DB::table('attendance')->where('school_id', $disposableSchoolId)->first();
        $restoredTimetable = DB::table('timetable')->where('school_id', $disposableSchoolId)->first();
        $restoredExam = DB::table('exams')->where('school_id', $disposableSchoolId)->first();
        $restoredResult = DB::table('results')->where('school_id', $disposableSchoolId)->first();
        $restoredFee = DB::table('fees')->where('school_id', $disposableSchoolId)->first();

        $this->assertSame('Grade 8', $restoredClass->name);
        $this->assertSame('Kavya Rao', $restoredStudent->name);
        $this->assertSame($restoredClass->id, $restoredStudent->class_id);
        $this->assertSame($restoredStudent->id, $restoredAttendance->student_id);
        $this->assertSame($restoredClass->id, $restoredTimetable->class_id);
        $this->assertSame($restoredStaff->id, $restoredTimetable->staff_id);
        $this->assertSame($restoredClass->id, $restoredExam->class_id);
        $this->assertSame($restoredExam->id, $restoredResult->exam_id);
        $this->assertSame($restoredStudent->id, $restoredResult->student_id);
        $this->assertSame(92, (int) $restoredResult->marks);
        $this->assertSame($restoredStudent->id, $restoredFee->student_id);
        $this->assertSame('4500.00', number_format((float) $restoredFee->amount, 2, '.', ''));
        $this->assertDatabaseHas('library', ['school_id' => $disposableSchoolId, 'name' => 'Physics Vol 1']);
        $this->assertDatabaseHas('transport', ['school_id' => $disposableSchoolId, 'name' => 'Route North']);
        $this->assertDatabaseHas('notices', ['school_id' => $disposableSchoolId, 'name' => 'Winter Break']);
        $this->assertDatabaseMissing('invoices', ['school_id' => $disposableSchoolId, 'invoice_number' => 'INV-EXCL-1']);

        // Tampered checksum must fail cleanly
        $tampered = json_decode(Storage::disk('local')->get($backup->file_path), true);
        $tampered['tables']['notices'][0]['name'] = 'Tampered Notice';
        Storage::disk('local')->put($backup->file_path, json_encode($tampered));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('checksum');
        app(SchoolBackupManager::class)->restoreBackup($backup->file_path, $disposableSchoolId);
    }

    public function test_backups_ui_displays_accurate_coverage_unsupported_data_and_tested_recovery_steps(): void
    {
        $res = $this->actingAs($this->superAdmin)
            ->get(route('platform.schools.backups', $this->sourceSchoolId));

        $res->assertOk();
        $res->assertSee('Local Storage Only');
        $res->assertSee('Included Tables (Verified Round-Trip)');
        $res->assertSee('Unsupported / Excluded Data (Not Backed Up)');
        $res->assertSee('invoices, payment receipts');
        $res->assertSee('Tested Recovery Instructions');
        $res->assertSee('php artisan school:backup-restore');
        $res->assertDontSee('Cloudflare R2');
        $res->assertDontSee('Backblaze B2');
        $res->assertDontSee('Local + Off-site Ready');
    }
}
