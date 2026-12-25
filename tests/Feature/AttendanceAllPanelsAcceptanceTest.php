<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $classB;
    private int $studentA;
    private int $studentB;
    private int $attendanceB;

    private User $superAdmin;
    private User $branchAdmin;
    private User $schoolAdmin;
    private User $teacher;
    private User $accountant;
    private User $studentUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@att.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@att.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 7-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Class 7-B', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA, 'name' => 'Aarav Kulkarni',
            'admission' => 'ATT-101', 'guardian' => 'Nitin Kulkarni', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Student',
            'admission' => 'ATT-202', 'guardian' => 'Parent B', 'phone' => '9876543211', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->attendanceB = DB::table('attendance')->insertGetId([
            'school_id' => $this->schoolB, 'student_id' => $this->studentB, 'day' => '2026-12-24', 'status' => 'Present',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@att.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@att.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@att.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@att.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@att.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Student', 'email' => 'stu@att.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_teacher_panel_attendance_full_crud_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'attendance'))
            ->assertOk()
            ->assertSee('TOTAL RECORDS')
            ->assertSee('QR &amp; Biometric', false)
            ->assertDontSee('Attendance Trends')
            ->assertDontSee('Beta Student');

        // Create attendance
        $this->post(route('erp.create', 'attendance'), [
            'school_id' => $this->schoolB, // tampered, should be forced to schoolA
            'student_id' => $this->studentA,
            'day' => '2026-12-25',
            'status' => 'Present',
        ])->assertRedirect(route('erp.index', 'attendance'))
            ->assertSessionHasNoErrors();

        $att = DB::table('attendance')->where('student_id', $this->studentA)->where('day', '2026-12-25')->first();
        $this->assertNotNull($att);
        $this->assertSame($this->schoolA, (int) $att->school_id);

        // Duplicate (day, student_id) blocked
        $this->post(route('erp.create', 'attendance'), [
            'student_id' => $this->studentA,
            'day' => '2026-12-25',
            'status' => 'Absent',
        ])->assertSessionHasErrors('day');

        // Cross-school student_id rejected
        $this->post(route('erp.create', 'attendance'), [
            'student_id' => $this->studentB,
            'day' => '2026-12-25',
            'status' => 'Present',
        ])->assertSessionHasErrors('student_id');

        // Filters work (class_id, day, status)
        $this->get(route('erp.index', ['module' => 'attendance', 'class_id' => $this->classA, 'day' => '2026-12-25', 'status' => 'Present']))
            ->assertOk()
            ->assertSee('Aarav Kulkarni');

        $this->get(route('erp.index', ['module' => 'attendance', 'status' => 'Absent']))
            ->assertOk()
            ->assertDontSee('Aarav Kulkarni');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'attendance', 'edit' => $att->id]))->assertOk();
        $this->put(route('erp.update', ['attendance', $att->id]), [
            'student_id' => $this->studentA,
            'day' => '2026-12-25',
            'status' => 'Late',
        ])->assertRedirect(route('erp.index', 'attendance'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendance', ['id' => $att->id, 'status' => 'Late']);

        // Export CSV & Smart Attendance
        $csv = $this->get(route('erp.export', 'attendance'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Aarav Kulkarni', $csv);
        $this->assertStringNotContainsString('Beta Student', $csv);
        $this->get(route('suite.smart-attendance'))->assertOk();

        // Cross-school edit/update/delete blocked
        $this->get(route('erp.index', ['module' => 'attendance', 'edit' => $this->attendanceB]))->assertForbidden();
        $this->put(route('erp.update', ['attendance', $this->attendanceB]), [
            'student_id' => $this->studentA, 'day' => '2026-12-24', 'status' => 'Absent',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['attendance', $this->attendanceB]))->assertForbidden();

        // Delete own school record
        $this->delete(route('erp.delete', ['attendance', $att->id]))
            ->assertRedirect(route('erp.index', 'attendance'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('attendance', ['id' => $att->id]);
    }

    public function test_school_admin_super_admin_and_branch_admin_panels_work_while_unpermitted_roles_are_blocked(): void
    {
        // School Admin sees Attendance Trends & can access smart attendance
        $this->actingAs($this->schoolAdmin)
            ->get(route('erp.index', 'attendance'))
            ->assertOk()
            ->assertSee('Attendance Trends')
            ->assertDontSee('Beta Student');

        // Super Admin sees multi-school & can filter by school
        $this->actingAs($this->superAdmin)
            ->get(route('erp.index', 'attendance'))
            ->assertOk()
            ->assertSee('Beta Student');

        $this->actingAs($this->superAdmin)
            ->get(route('erp.index', ['module' => 'attendance', 'school' => $this->schoolA]))
            ->assertOk()
            ->assertDontSee('Beta Student')
            ->assertDontSee('Class 7-B');

        // Branch Admin works
        $this->actingAs($this->branchAdmin)
            ->get(route('erp.index', 'attendance'))
            ->assertOk()
            ->assertSee('Beta Student');

        // Accountant & Student/Parent blocked
        foreach ([$this->accountant, $this->studentUser] as $blockedUser) {
            $this->actingAs($blockedUser);
            $this->get(route('erp.index', 'attendance'))->assertForbidden();
            $this->get(route('erp.export', 'attendance'))->assertForbidden();
            $this->get(route('suite.smart-attendance'))->assertForbidden();
            $this->post(route('erp.create', 'attendance'), [
                'student_id' => $this->studentA, 'day' => '2026-12-25', 'status' => 'Present',
            ])->assertForbidden();
        }
    }
}
