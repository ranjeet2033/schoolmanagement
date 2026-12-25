<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TimetableAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $staffA1;
    private int $staffA2;
    private int $staffB;
    private int $studentA1;
    private int $timetableB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@tt.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@tt.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 6-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 6-B', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 6-Z', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->staffA1 = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Amit Sharma', 'email' => 't@tt.test', 'position' => 'Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->staffA2 = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Neha Verma', 'email' => 'neha@tt.test', 'position' => 'Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->staffB = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Teacher', 'email' => 'bt@tt.test', 'position' => 'Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Riya Sen',
            'admission' => 'TT-101', 'guardian' => 'Amit Sen', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->timetableB = DB::table('timetable')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'staff_id' => $this->staffB,
            'name' => 'Beta Physics', 'day' => 'Monday', 'starts' => '09:00', 'ends' => '09:45',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@tt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@tt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@tt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@tt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@tt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@tt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA1,
            'relationship' => 'Student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_timetable_crud_conflict_checks_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'timetable'))
            ->assertOk()
            ->assertSee('TOTAL PERIODS')
            ->assertSee('Live Classes')
            ->assertDontSee('Beta Physics');

        // End time before start time rejected
        $this->post(route('erp.create', 'timetable'), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA1,
            'name' => 'Mathematics', 'day' => 'Monday', 'starts' => '10:00', 'ends' => '09:30',
        ])->assertSessionHasErrors('ends');

        // Valid creation (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'timetable'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classA1, 'staff_id' => $this->staffA1,
            'name' => 'Mathematics', 'day' => 'Monday', 'starts' => '09:00', 'ends' => '09:45',
        ])->assertRedirect(route('erp.index', 'timetable'))
            ->assertSessionHasNoErrors();

        $tt = DB::table('timetable')->where('name', 'Mathematics')->first();
        $this->assertNotNull($tt);
        $this->assertSame($this->schoolA, (int) $tt->school_id);

        // Class overlap blocked
        $this->post(route('erp.create', 'timetable'), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA2,
            'name' => 'Science', 'day' => 'Monday', 'starts' => '09:15', 'ends' => '10:00',
        ])->assertSessionHasErrors('starts');

        // Teacher overlap blocked
        $this->post(route('erp.create', 'timetable'), [
            'class_id' => $this->classA2, 'staff_id' => $this->staffA1,
            'name' => 'Algebra', 'day' => 'Monday', 'starts' => '09:15', 'ends' => '10:00',
        ])->assertSessionHasErrors('staff_id');

        // Filters work
        $this->get(route('erp.index', ['module' => 'timetable', 'class_id' => $this->classA1, 'staff_id' => $this->staffA1, 'day' => 'Monday']))
            ->assertOk()
            ->assertSee('Mathematics');
        $this->get(route('erp.index', ['module' => 'timetable', 'day' => 'Tuesday']))
            ->assertOk()
            ->assertDontSee('Mathematics');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'timetable', 'edit' => $tt->id]))->assertOk();
        $this->put(route('erp.update', ['timetable', $tt->id]), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA1,
            'name' => 'Mathematics Honors', 'day' => 'Monday', 'starts' => '09:00', 'ends' => '09:50',
        ])->assertRedirect(route('erp.index', 'timetable'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('timetable', ['id' => $tt->id, 'name' => 'Mathematics Honors']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'timetable'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Mathematics Honors', $csv);
        $this->assertStringNotContainsString('Beta Physics', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'timetable', 'edit' => $this->timetableB]))->assertForbidden();
        $this->put(route('erp.update', ['timetable', $this->timetableB]), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA1,
            'name' => 'Hacked', 'day' => 'Monday', 'starts' => '11:00', 'ends' => '11:45',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['timetable', $this->timetableB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['timetable', $tt->id]))
            ->assertRedirect(route('erp.index', 'timetable'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('timetable', ['id' => $tt->id]);
    }

    public function test_all_other_panels_on_timetable_work_or_enforce_read_only_and_blocking(): void
    {
        // Seed one period for classA1 and one for classA2
        $ttA1 = DB::table('timetable')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'staff_id' => $this->staffA1,
            'name' => 'Class6A English', 'day' => 'Tuesday', 'starts' => '10:00', 'ends' => '10:45',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('timetable')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'staff_id' => $this->staffA2,
            'name' => 'Class6B History', 'day' => 'Tuesday', 'starts' => '10:00', 'ends' => '10:45',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // School Admin, Super Admin, Branch Admin
        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'timetable'))->assertOk()->assertSee('Class6A English')->assertDontSee('Beta Physics');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'timetable'))->assertOk()->assertSee('Beta Physics');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'timetable'))->assertOk()->assertSee('Beta Physics');

        // Student / Parent: read-only, scoped to linked student's class (classA1)
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'timetable'))
            ->assertOk()
            ->assertSee('Class6A English')
            ->assertDontSee('Class6B History')
            ->assertDontSee('Beta Physics');
        $this->get(route('erp.index', ['module' => 'timetable', 'edit' => $ttA1]))->assertForbidden();
        $this->post(route('erp.create', 'timetable'), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA1,
            'name' => 'Illegal', 'day' => 'Wednesday', 'starts' => '09:00', 'ends' => '09:45',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['timetable', $ttA1]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'timetable'))->assertForbidden();
        $this->get(route('erp.export', 'timetable'))->assertForbidden();
        $this->post(route('erp.create', 'timetable'), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA1,
            'name' => 'Illegal', 'day' => 'Wednesday', 'starts' => '09:00', 'ends' => '09:45',
        ])->assertForbidden();
    }
}
