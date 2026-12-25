<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CompetenciesAllPanelsAcceptanceTest extends TestCase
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
    private int $compB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@cmp.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@cmp.test', 'status' => 'Active',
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

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Aarav Kulkarni',
            'admission' => 'CMP-101', 'guardian' => 'Nitin Kulkarni', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentA2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Meera Nair',
            'admission' => 'CMP-102', 'guardian' => 'Suresh Nair', 'phone' => '9876543211', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Student',
            'admission' => 'CMP-202', 'guardian' => 'Parent B', 'phone' => '9876543212', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->compB = DB::table('competencies')->insertGetId([
            'school_id' => $this->schoolB, 'student_id' => $this->studentB, 'domain' => 'Critical Thinking',
            'name' => 'Beta Logic Rubric', 'level' => 'Exemplary', 'remarks' => 'Strong analysis.',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@cmp.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@cmp.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@cmp.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@cmp.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@cmp.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Aarav Kulkarni', 'email' => 'stu@cmp.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_teacher_panel_competencies_crud_filters_hpc_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'competencies'))
            ->assertOk()
            ->assertSee('TOTAL ASSESSMENTS')
            ->assertSee('HPC')
            ->assertSee('Results')
            ->assertDontSee('Beta Logic Rubric');

        // Cross-school student_id rejected
        $this->post(route('erp.create', 'competencies'), [
            'student_id' => $this->studentB, 'domain' => 'Literacy', 'name' => 'Illegal', 'level' => 'Developing',
        ])->assertSessionHasErrors('student_id');

        // Create assessment (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'competencies'), [
            'school_id' => $this->schoolB,
            'student_id' => $this->studentA1,
            'domain' => 'Numeracy',
            'name' => 'Problem Solving Rubric',
            'level' => 'Proficient',
            'remarks' => 'Consistent accuracy.',
        ])->assertRedirect(route('erp.index', 'competencies'))
            ->assertSessionHasNoErrors();

        $cmp = DB::table('competencies')->where('name', 'Problem Solving Rubric')->first();
        $this->assertNotNull($cmp);
        $this->assertSame($this->schoolA, (int) $cmp->school_id);

        // Filters work (class_id, level, q)
        $this->get(route('erp.index', ['module' => 'competencies', 'class_id' => $this->classA1, 'level' => 'Proficient', 'q' => 'Problem']))
            ->assertOk()
            ->assertSee('Problem Solving Rubric')
            ->assertSee('HPC');

        $this->get(route('erp.index', ['module' => 'competencies', 'class_id' => $this->classA2]))
            ->assertOk()
            ->assertDontSee('Problem Solving Rubric');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'competencies', 'edit' => $cmp->id]))->assertOk();
        $this->put(route('erp.update', ['competencies', $cmp->id]), [
            'student_id' => $this->studentA1, 'domain' => 'Numeracy', 'name' => 'Problem Solving Rubric',
            'level' => 'Exemplary', 'remarks' => 'Top tier.',
        ])->assertRedirect(route('erp.index', 'competencies'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('competencies', ['id' => $cmp->id, 'level' => 'Exemplary']);

        // Export CSV & HPC
        $csv = $this->get(route('erp.export', 'competencies'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Problem Solving Rubric', $csv);
        $this->assertStringNotContainsString('Beta Logic Rubric', $csv);
        $this->get(route('suite.hpc', ['student_id' => $this->studentA1]))->assertOk();

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'competencies', 'edit' => $this->compB]))->assertForbidden();
        $this->put(route('erp.update', ['competencies', $this->compB]), [
            'student_id' => $this->studentA1, 'domain' => 'Numeracy', 'name' => 'Hacked', 'level' => 'Emerging',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['competencies', $this->compB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['competencies', $cmp->id]))
            ->assertRedirect(route('erp.index', 'competencies'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('competencies', ['id' => $cmp->id]);
    }

    public function test_other_panels_on_competencies_work_or_block_as_expected(): void
    {
        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'competencies'))->assertOk()->assertDontSee('Beta Logic Rubric');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'competencies'))->assertOk()->assertSee('Beta Logic Rubric');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'competencies', 'school' => $this->schoolA]))
            ->assertOk()
            ->assertDontSee('Beta Logic Rubric')
            ->assertDontSee('Beta Class 6-Z');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'competencies'))->assertOk()->assertSee('Beta Logic Rubric');

        foreach ([$this->accountant, $this->studentUser] as $blocked) {
            $this->actingAs($blocked);
            $this->get(route('erp.index', 'competencies'))->assertForbidden();
            $this->get(route('erp.export', 'competencies'))->assertForbidden();
            $this->post(route('erp.create', 'competencies'), [
                'student_id' => $this->studentA1, 'domain' => 'Numeracy', 'name' => 'Illegal', 'level' => 'Emerging',
            ])->assertForbidden();
        }
    }
}
