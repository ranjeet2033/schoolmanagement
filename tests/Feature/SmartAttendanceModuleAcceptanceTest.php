<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmartAttendanceModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $studentA;
    private int $studentB;
    private User $schoolAdminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Horizon Public School',
            'city' => 'Pune',
            'email' => 'horizon@sa.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Summit High',
            'city' => 'Delhi',
            'email' => 'summit@sa.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 9-A',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Class 9-B',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $classA,
            'name' => 'Kabir Joshi',
            'admission' => 'HOR-101',
            'guardian' => 'Ramesh Joshi',
            'phone' => '9800000101',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB,
            'class_id' => $classB,
            'name' => 'Ananya Verma',
            'admission' => 'SUM-201',
            'guardian' => 'Sunil Verma',
            'phone' => '9800000201',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $this->schoolAdminA = User::create([
            'name' => 'Horizon Admin',
            'email' => 'admin@horizon-sa.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_qr_checkin_csv_export_and_punch_delete_with_isolation(): void
    {
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.smart-attendance.checkin'), [
                'admission' => 'QR:HOR-101',
                'punch_mode' => 'QR',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $punchId = DB::table('biometric_logs')->where('student_id', $this->studentA)->value('id');
        $this->assertNotNull($punchId);

        $csv = $this->actingAs($this->schoolAdminA)
            ->get(route('suite.smart-attendance', ['export' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('HOR-101', $csv->streamedContent());

        $punchB = DB::table('biometric_logs')->insertGetId([
            'school_id' => $this->schoolB,
            'student_id' => $this->studentB,
            'device_serial' => 'QR-GATE-01',
            'punch_mode' => 'QR',
            'punched_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.smart-attendance.destroy', $punchB))
            ->assertForbidden();

        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.smart-attendance.destroy', $punchId))
            ->assertRedirect();
        $this->assertDatabaseMissing('biometric_logs', ['id' => $punchId]);
    }
}
