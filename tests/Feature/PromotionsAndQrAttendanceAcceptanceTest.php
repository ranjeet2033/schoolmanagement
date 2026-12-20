<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PromotionsAndQrAttendanceAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $classB;
    private int $classC;
    private int $studentA;
    private int $studentB;
    private User $adminA;
    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Delhi', 'email' => 'alpha@promo.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Pune', 'email' => 'beta@promo.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Grade A', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Grade B', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classC = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Grade C', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $betaClass = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Grade 1', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA, 'name' => 'Alpha Kid',
            'admission' => 'SHARED-101', 'guardian' => 'Parent A', 'phone' => '9000000601',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $betaClass, 'name' => 'Beta Kid',
            'admission' => 'SHARED-101', 'guardian' => 'Parent B', 'phone' => '9000000602',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $this->adminA = User::create([
            'name' => 'Admin A', 'email' => 'admina@promo.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->adminB = User::create([
            'name' => 'Admin B', 'email' => 'adminb@promo.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolB, 'status' => 'Active',
        ]);
    }

    public function test_successive_a_to_b_to_c_promotions_block_stale_undo_and_allow_latest_first(): void
    {
        $this->actingAs($this->adminA);

        // Promote A -> B
        $this->post(route('suite.promotions.store'), [
            'school_id' => $this->schoolA,
            'from_class_id' => $this->classA,
            'to_class_id' => $this->classB,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $promoAB = DB::table('student_promotions')->where('to_class_id', $this->classB)->value('id');
        $this->assertDatabaseHas('students', ['id' => $this->studentA, 'class_id' => $this->classB]);

        // Promote B -> C
        $this->post(route('suite.promotions.store'), [
            'school_id' => $this->schoolA,
            'from_class_id' => $this->classB,
            'to_class_id' => $this->classC,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $promoBC = DB::table('student_promotions')->where('to_class_id', $this->classC)->value('id');
        $this->assertDatabaseHas('students', ['id' => $this->studentA, 'class_id' => $this->classC]);

        // Attempt to undo old A -> B while student is in C -> must fail and keep student in C
        $this->post(route('suite.promotions.undo', $promoAB))
            ->assertRedirect()
            ->assertSessionHasErrors('promotion');
        $this->assertDatabaseHas('students', ['id' => $this->studentA, 'class_id' => $this->classC]);
        $this->assertNull(DB::table('student_promotions')->where('id', $promoAB)->value('undone_at'));

        // Undo latest B -> C -> succeeds, student moves back to B
        $this->post(route('suite.promotions.undo', $promoBC))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('students', ['id' => $this->studentA, 'class_id' => $this->classB]);
        $this->assertNotNull(DB::table('student_promotions')->where('id', $promoBC)->value('undone_at'));

        // Now A -> B is the latest active transition -> undo succeeds, student moves back to A
        $this->post(route('suite.promotions.undo', $promoAB))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('students', ['id' => $this->studentA, 'class_id' => $this->classA]);
        $this->assertNotNull(DB::table('student_promotions')->where('id', $promoAB)->value('undone_at'));
    }

    public function test_qr_attendance_resolves_shared_admission_in_current_school_and_writes_atomically(): void
    {
        // School B scans SHARED-101 -> marks ONLY School B student Present
        $this->actingAs($this->adminB);
        $this->post(route('suite.smart-attendance.checkin'), [
            'admission' => 'SHARED-101',
            'punch_mode' => 'QR',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('biometric_logs')->where('school_id', $this->schoolB)->where('student_id', $this->studentB)->count());
        $this->assertSame(1, DB::table('attendance')->where('school_id', $this->schoolB)->where('student_id', $this->studentB)->where('status', 'Present')->count());
        $this->assertSame(0, DB::table('biometric_logs')->where('school_id', $this->schoolA)->count());
        $this->assertSame(0, DB::table('attendance')->where('school_id', $this->schoolA)->count());

        // Atomic rollback: if attendance write fails, biometric_logs must also roll back
        $this->actingAs($this->adminA);
        DB::unprepared("CREATE TRIGGER fail_attendance_write BEFORE INSERT ON attendance BEGIN SELECT RAISE(ABORT, 'Simulated attendance failure'); END;");
        try {
            $this->withoutExceptionHandling();
            $this->expectException(QueryException::class);
            $this->post(route('suite.smart-attendance.checkin'), [
                'admission' => 'SHARED-101',
                'punch_mode' => 'QR',
            ]);
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS fail_attendance_write');
        }

        $this->assertSame(0, DB::table('biometric_logs')->where('school_id', $this->schoolA)->count());
        $this->assertSame(0, DB::table('attendance')->where('school_id', $this->schoolA)->count());
    }
}
