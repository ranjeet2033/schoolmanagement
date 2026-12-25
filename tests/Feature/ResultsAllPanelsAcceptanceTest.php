<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResultsAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $studentA1;
    private int $studentA2;
    private int $studentB;
    private int $examA1;
    private int $examA2;
    private int $examB;
    private int $resultB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@res.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@res.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 10-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 10-B', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 10-Z', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Neha Kulkarni',
            'admission' => 'RES-101', 'guardian' => 'Suresh Kulkarni', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentA2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Karan Mehta',
            'admission' => 'RES-102', 'guardian' => 'Ramesh Mehta', 'phone' => '9876543211', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Student',
            'admission' => 'RES-202', 'guardian' => 'Parent B', 'phone' => '9876543212', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->examA1 = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Physics Final',
            'day' => '2026-12-20', 'maximum' => 100, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->examA2 = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Chemistry Final',
            'day' => '2026-12-20', 'maximum' => 100, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->examB = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Math Final',
            'day' => '2026-12-20', 'maximum' => 100, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->resultB = DB::table('results')->insertGetId([
            'school_id' => $this->schoolB, 'exam_id' => $this->examB, 'student_id' => $this->studentB,
            'marks' => 91, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@res.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@res.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@res.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@res.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@res.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Neha Kulkarni', 'email' => 'stu@res.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA1,
            'relationship' => 'Student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_results_crud_validation_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'results'))
            ->assertOk()
            ->assertSee('TOTAL RESULTS')
            ->assertSee('HPC')
            ->assertSee('Certificates')
            ->assertDontSee('Beta Student');

        // Reject marks > exam maximum
        $this->post(route('erp.create', 'results'), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1, 'marks' => 120,
        ])->assertSessionHasErrors('marks');

        // Reject student from different class than exam
        $this->post(route('erp.create', 'results'), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA2, 'marks' => 75,
        ])->assertSessionHasErrors('marks');

        // Create valid result (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'results'), [
            'school_id' => $this->schoolB,
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1, 'marks' => 86,
        ])->assertRedirect(route('erp.index', 'results'))
            ->assertSessionHasNoErrors();

        $res = DB::table('results')->where('exam_id', $this->examA1)->where('student_id', $this->studentA1)->first();
        $this->assertNotNull($res);
        $this->assertSame($this->schoolA, (int) $res->school_id);

        // Duplicate (exam_id, student_id) blocked
        $this->post(route('erp.create', 'results'), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1, 'marks' => 90,
        ])->assertSessionHasErrors('student_id');

        // Filters work (exam_id, class_id)
        $this->get(route('erp.index', ['module' => 'results', 'exam_id' => $this->examA1, 'class_id' => $this->classA1]))
            ->assertOk()
            ->assertSee('Neha Kulkarni');
        $this->get(route('erp.index', ['module' => 'results', 'class_id' => $this->classA2]))
            ->assertOk()
            ->assertDontSee('Neha Kulkarni');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'results', 'edit' => $res->id]))->assertOk();
        $this->put(route('erp.update', ['results', $res->id]), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1, 'marks' => 92,
        ])->assertRedirect(route('erp.index', 'results'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('results', ['id' => $res->id, 'marks' => 92]);

        // Export CSV & HPC & Certificates
        $csv = $this->get(route('erp.export', 'results'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Neha Kulkarni', $csv);
        $this->assertStringNotContainsString('Beta Student', $csv);
        $this->get(route('suite.hpc', ['student_id' => $this->studentA1]))->assertOk();
        $this->get(route('suite.certificates'))->assertOk();

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'results', 'edit' => $this->resultB]))->assertForbidden();
        $this->put(route('erp.update', ['results', $this->resultB]), [
            'exam_id' => $this->examA2, 'student_id' => $this->studentA2, 'marks' => 50,
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['results', $this->resultB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['results', $res->id]))
            ->assertRedirect(route('erp.index', 'results'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('results', ['id' => $res->id]);
    }

    public function test_all_other_panels_on_results_work_or_enforce_read_only_and_blocking(): void
    {
        $resA1 = DB::table('results')->insertGetId([
            'school_id' => $this->schoolA, 'exam_id' => $this->examA1, 'student_id' => $this->studentA1,
            'marks' => 84, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('results')->insert([
            'school_id' => $this->schoolA, 'exam_id' => $this->examA2, 'student_id' => $this->studentA2,
            'marks' => 77, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'results'))->assertOk()->assertSee('Neha Kulkarni')->assertDontSee('Beta Student');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'results'))->assertOk()->assertSee('Beta Student');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'results', 'school' => $this->schoolA]))
            ->assertOk()
            ->assertDontSee('Beta Student')
            ->assertDontSee('Beta Class 10-Z');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'results'))->assertOk()->assertSee('Beta Student');

        // Student / Parent: read-only, scoped strictly to linked student (studentA1)
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'results'))
            ->assertOk()
            ->assertSee('Neha Kulkarni')
            ->assertDontSee('Karan Mehta')
            ->assertDontSee('Beta Student');
        $this->get(route('erp.index', ['module' => 'results', 'edit' => $resA1]))->assertForbidden();
        $this->post(route('erp.create', 'results'), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1, 'marks' => 99,
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['results', $resA1]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'results'))->assertForbidden();
        $this->get(route('erp.export', 'results'))->assertForbidden();
        $this->get(route('suite.hpc'))->assertForbidden();
        $this->post(route('erp.create', 'results'), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1, 'marks' => 99,
        ])->assertForbidden();
    }
}
