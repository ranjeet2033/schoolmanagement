<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PtmMeetingsAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $classB;
    private int $staffA;
    private int $staffB;
    private int $studentA;
    private int $studentB;
    private int $ptmB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@ptm.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@ptm.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 7-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 7-Z', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->staffA = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Amit Sharma', 'email' => 't@ptm.test', 'position' => 'Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->staffB = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Teacher', 'email' => 'bt@ptm.test', 'position' => 'Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA, 'name' => 'Aarav Joshi',
            'admission' => 'PTM-101', 'guardian' => 'Meera Joshi', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Student',
            'admission' => 'PTM-202', 'guardian' => 'Parent B', 'phone' => '9876543211', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->ptmB = DB::table('ptm_meetings')->insertGetId([
            'school_id' => $this->schoolB, 'student_id' => $this->studentB, 'staff_id' => $this->staffB,
            'meeting_date' => '2026-12-28', 'slot_time' => '10:00 AM', 'status' => 'Scheduled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@ptm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@ptm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@ptm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@ptm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@ptm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Aarav Joshi', 'email' => 'stu@ptm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_teacher_panel_ptm_crud_conflict_guard_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'ptm_meetings'))
            ->assertOk()
            ->assertSee('TOTAL MEETINGS')
            ->assertSee('Students')
            ->assertSee('Student-Teacher Chat')
            ->assertDontSee('Beta Student');

        // Cross-school student_id rejected
        $this->post(route('erp.create', 'ptm_meetings'), [
            'student_id' => $this->studentB, 'staff_id' => $this->staffA,
            'meeting_date' => '2026-12-28', 'slot_time' => '11:00 AM', 'status' => 'Scheduled',
        ])->assertSessionHasErrors('student_id');

        // Create PTM (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'ptm_meetings'), [
            'school_id' => $this->schoolB,
            'student_id' => $this->studentA,
            'staff_id' => $this->staffA,
            'meeting_date' => '2026-12-28',
            'slot_time' => '11:00 AM',
            'status' => 'Scheduled',
            'notes' => 'Discuss math progress.',
        ])->assertRedirect(route('erp.index', 'ptm_meetings'))
            ->assertSessionHasNoErrors();

        $ptm = DB::table('ptm_meetings')->where('student_id', $this->studentA)->first();
        $this->assertNotNull($ptm);
        $this->assertSame($this->schoolA, (int) $ptm->school_id);

        // Double-booking same teacher/date/slot_time blocked (case-insensitive)
        $this->post(route('erp.create', 'ptm_meetings'), [
            'student_id' => $this->studentA,
            'staff_id' => $this->staffA,
            'meeting_date' => '2026-12-28',
            'slot_time' => '11:00 am',
            'status' => 'Scheduled',
        ])->assertSessionHasErrors('slot_time');

        // Filters work
        $this->get(route('erp.index', ['module' => 'ptm_meetings', 'staff_id' => $this->staffA, 'meeting_date' => '2026-12-28', 'status' => 'Scheduled']))
            ->assertOk()
            ->assertSee('Aarav Joshi')
            ->assertSee('Profile');

        $this->get(route('erp.index', ['module' => 'ptm_meetings', 'status' => 'Completed']))
            ->assertOk()
            ->assertDontSee('Aarav Joshi');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'ptm_meetings', 'edit' => $ptm->id]))->assertOk();
        $this->put(route('erp.update', ['ptm_meetings', $ptm->id]), [
            'student_id' => $this->studentA,
            'staff_id' => $this->staffA,
            'meeting_date' => '2026-12-28',
            'slot_time' => '11:00 AM',
            'status' => 'Completed',
            'notes' => 'Parent attended.',
        ])->assertRedirect(route('erp.index', 'ptm_meetings'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('ptm_meetings', ['id' => $ptm->id, 'status' => 'Completed']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'ptm_meetings'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Aarav Joshi', $csv);
        $this->assertStringNotContainsString('Beta Student', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'ptm_meetings', 'edit' => $this->ptmB]))->assertForbidden();
        $this->put(route('erp.update', ['ptm_meetings', $this->ptmB]), [
            'student_id' => $this->studentA, 'staff_id' => $this->staffA,
            'meeting_date' => '2026-12-28', 'slot_time' => '12:00 PM', 'status' => 'Scheduled',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['ptm_meetings', $this->ptmB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['ptm_meetings', $ptm->id]))
            ->assertRedirect(route('erp.index', 'ptm_meetings'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('ptm_meetings', ['id' => $ptm->id]);
    }

    public function test_other_panels_on_ptm_meetings_work_or_block_as_expected(): void
    {
        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'ptm_meetings'))->assertOk()->assertDontSee('Beta Student');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'ptm_meetings'))->assertOk()->assertSee('Beta Student');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'ptm_meetings', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Student');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'ptm_meetings'))->assertOk()->assertSee('Beta Student');

        foreach ([$this->accountant, $this->studentUser] as $blocked) {
            $this->actingAs($blocked);
            $this->get(route('erp.index', 'ptm_meetings'))->assertForbidden();
            $this->get(route('erp.export', 'ptm_meetings'))->assertForbidden();
            $this->post(route('erp.create', 'ptm_meetings'), [
                'student_id' => $this->studentA, 'staff_id' => $this->staffA,
                'meeting_date' => '2026-12-28', 'slot_time' => '02:00 PM', 'status' => 'Scheduled',
            ])->assertForbidden();
        }
    }
}
