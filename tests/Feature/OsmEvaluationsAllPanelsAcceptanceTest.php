<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OsmEvaluationsAllPanelsAcceptanceTest extends TestCase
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
    private int $examB;
    private int $osmB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@osm.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@osm.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 9-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 9-B', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 9-Z', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Riya Sen',
            'admission' => 'OSM-101', 'guardian' => 'Amit Sen', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentA2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Karan Rao',
            'admission' => 'OSM-102', 'guardian' => 'Prakash Rao', 'phone' => '9876543211', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Student',
            'admission' => 'OSM-202', 'guardian' => 'Parent B', 'phone' => '9876543212', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->examA1 = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Science Term 1',
            'day' => '2026-12-20', 'maximum' => 80, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->examB = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta History',
            'day' => '2026-12-20', 'maximum' => 100, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->osmB = DB::table('osm_evaluations')->insertGetId([
            'school_id' => $this->schoolB, 'exam_id' => $this->examB, 'student_id' => $this->studentB,
            'name' => 'BETA-SHEET-01', 'marks_awarded' => 85, 'status' => 'Moderated',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@osm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@osm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@osm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@osm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@osm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@osm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_teacher_panel_osm_crud_validation_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'osm_evaluations'))
            ->assertOk()
            ->assertSee('TOTAL SHEETS')
            ->assertSee('Exams')
            ->assertSee('Results')
            ->assertDontSee('BETA-SHEET-01');

        // Reject student from different class than exam
        $this->post(route('erp.create', 'osm_evaluations'), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA2,
            'name' => 'SHEET-BAD-CLS', 'marks_awarded' => 50, 'status' => 'Pending',
        ])->assertSessionHasErrors('student_id');

        // Reject marks > exam maximum (80)
        $this->post(route('erp.create', 'osm_evaluations'), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1,
            'name' => 'SHEET-BAD-MAX', 'marks_awarded' => 95, 'status' => 'Pending',
        ])->assertSessionHasErrors('marks_awarded');

        // Create evaluation (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'osm_evaluations'), [
            'school_id' => $this->schoolB,
            'exam_id' => $this->examA1,
            'student_id' => $this->studentA1,
            'name' => 'SHEET-SCI-01',
            'marks_awarded' => 72,
            'status' => 'Checked',
            'annotations' => 'Good diagrams on Q3.',
        ])->assertRedirect(route('erp.index', 'osm_evaluations'))
            ->assertSessionHasNoErrors();

        $osm = DB::table('osm_evaluations')->where('name', 'SHEET-SCI-01')->first();
        $this->assertNotNull($osm);
        $this->assertSame($this->schoolA, (int) $osm->school_id);

        // Filters work
        $this->get(route('erp.index', ['module' => 'osm_evaluations', 'exam_id' => $this->examA1, 'status' => 'Checked', 'q' => 'SCI-01']))
            ->assertOk()
            ->assertSee('SHEET-SCI-01')
            ->assertSee('90%');

        $this->get(route('erp.index', ['module' => 'osm_evaluations', 'status' => 'Pending']))
            ->assertOk()
            ->assertDontSee('SHEET-SCI-01');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'osm_evaluations', 'edit' => $osm->id]))->assertOk();
        $this->put(route('erp.update', ['osm_evaluations', $osm->id]), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1,
            'name' => 'SHEET-SCI-01', 'marks_awarded' => 76, 'status' => 'Moderated',
        ])->assertRedirect(route('erp.index', 'osm_evaluations'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('osm_evaluations', ['id' => $osm->id, 'marks_awarded' => 76, 'status' => 'Moderated']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'osm_evaluations'))->assertOk()->streamedContent();
        $this->assertStringContainsString('SHEET-SCI-01', $csv);
        $this->assertStringNotContainsString('BETA-SHEET-01', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'osm_evaluations', 'edit' => $this->osmB]))->assertForbidden();
        $this->put(route('erp.update', ['osm_evaluations', $this->osmB]), [
            'exam_id' => $this->examA1, 'student_id' => $this->studentA1,
            'name' => 'Hacked', 'marks_awarded' => 10, 'status' => 'Pending',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['osm_evaluations', $this->osmB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['osm_evaluations', $osm->id]))
            ->assertRedirect(route('erp.index', 'osm_evaluations'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('osm_evaluations', ['id' => $osm->id]);
    }

    public function test_other_panels_on_osm_evaluations_work_or_block_as_expected(): void
    {
        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'osm_evaluations'))->assertOk()->assertDontSee('BETA-SHEET-01');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'osm_evaluations'))->assertOk()->assertSee('BETA-SHEET-01');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'osm_evaluations', 'school' => $this->schoolA]))->assertOk()->assertDontSee('BETA-SHEET-01');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'osm_evaluations'))->assertOk()->assertSee('BETA-SHEET-01');

        foreach ([$this->accountant, $this->studentUser] as $blocked) {
            $this->actingAs($blocked);
            $this->get(route('erp.index', 'osm_evaluations'))->assertForbidden();
            $this->get(route('erp.export', 'osm_evaluations'))->assertForbidden();
            $this->post(route('erp.create', 'osm_evaluations'), [
                'exam_id' => $this->examA1, 'student_id' => $this->studentA1,
                'name' => 'Illegal', 'marks_awarded' => 10, 'status' => 'Pending',
            ])->assertForbidden();
        }
    }
}
