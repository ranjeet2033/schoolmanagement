<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OnlineExamsAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $studentA1;
    private int $cbtB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@cbt.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@cbt.test', 'status' => 'Active',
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
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Riya Sen',
            'admission' => 'CBT-101', 'guardian' => 'Amit Sen', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->cbtB = DB::table('online_exams')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Science CBT',
            'question_type' => 'MCQ', 'duration_minutes' => 30, 'maximum' => 50,
            'exam_date' => now()->addDays(5)->toDateString(), 'status' => 'Published',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@cbt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@cbt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@cbt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@cbt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@cbt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@cbt.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA1,
            'relationship' => 'Student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_online_exams_crud_questions_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'online_exams'))
            ->assertOk()
            ->assertSee('TOTAL CBT EXAMS')
            ->assertSee('Exams')
            ->assertDontSee('Beta Science CBT');

        // Duration < 1 rejected
        $this->post(route('erp.create', 'online_exams'), [
            'class_id' => $this->classA1, 'name' => 'Invalid CBT', 'question_type' => 'MCQ',
            'duration_minutes' => 0, 'maximum' => 50, 'exam_date' => now()->addDays(2)->toDateString(), 'status' => 'Draft',
        ])->assertSessionHasErrors('duration_minutes');

        // Create CBT exam (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'online_exams'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classA1,
            'name' => 'Algebra Mock CBT',
            'question_type' => 'MCQ',
            'duration_minutes' => 45,
            'maximum' => 40,
            'exam_date' => now()->addDays(3)->toDateString(),
            'status' => 'Published',
        ])->assertRedirect(route('erp.index', 'online_exams'))
            ->assertSessionHasNoErrors();

        $cbt = DB::table('online_exams')->where('name', 'Algebra Mock CBT')->first();
        $this->assertNotNull($cbt);
        $this->assertSame($this->schoolA, (int) $cbt->school_id);

        // Questions bank page works for Teacher
        $this->get(route('suite.exams.questions', $cbt->id))->assertOk();

        // Filters work
        $this->get(route('erp.index', ['module' => 'online_exams', 'class_id' => $this->classA1, 'question_type' => 'MCQ', 'status' => 'Published']))
            ->assertOk()
            ->assertSee('Algebra Mock CBT')
            ->assertSee('Questions');

        $this->get(route('erp.index', ['module' => 'online_exams', 'status' => 'Draft']))
            ->assertOk()
            ->assertDontSee('Algebra Mock CBT');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'online_exams', 'edit' => $cbt->id]))->assertOk();
        $this->put(route('erp.update', ['online_exams', $cbt->id]), [
            'class_id' => $this->classA1, 'name' => 'Algebra Mock CBT v2', 'question_type' => 'Mixed',
            'duration_minutes' => 60, 'maximum' => 50, 'exam_date' => now()->addDays(3)->toDateString(), 'status' => 'Published',
        ])->assertRedirect(route('erp.index', 'online_exams'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('online_exams', ['id' => $cbt->id, 'name' => 'Algebra Mock CBT v2', 'duration_minutes' => 60]);

        // Export CSV
        $csv = $this->get(route('erp.export', 'online_exams'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Algebra Mock CBT v2', $csv);
        $this->assertStringNotContainsString('Beta Science CBT', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'online_exams', 'edit' => $this->cbtB]))->assertForbidden();
        $this->put(route('erp.update', ['online_exams', $this->cbtB]), [
            'class_id' => $this->classA1, 'name' => 'Hacked', 'question_type' => 'MCQ',
            'duration_minutes' => 30, 'maximum' => 20, 'exam_date' => now()->addDays(3)->toDateString(), 'status' => 'Draft',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['online_exams', $this->cbtB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['online_exams', $cbt->id]))
            ->assertRedirect(route('erp.index', 'online_exams'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('online_exams', ['id' => $cbt->id]);
    }

    public function test_all_other_panels_on_online_exams_work_or_enforce_read_only_and_blocking(): void
    {
        $pubA1 = DB::table('online_exams')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Published Class10A CBT',
            'question_type' => 'MCQ', 'duration_minutes' => 30, 'maximum' => 20,
            'exam_date' => now()->addDays(2)->toDateString(), 'status' => 'Published',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('online_exams')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Draft Secret CBT',
            'question_type' => 'MCQ', 'duration_minutes' => 30, 'maximum' => 20,
            'exam_date' => now()->addDays(2)->toDateString(), 'status' => 'Draft',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('online_exams')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Class10B CBT',
            'question_type' => 'MCQ', 'duration_minutes' => 30, 'maximum' => 20,
            'exam_date' => now()->addDays(2)->toDateString(), 'status' => 'Published',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'online_exams'))->assertOk()->assertSee('Draft Secret CBT')->assertDontSee('Beta Science CBT');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'online_exams'))->assertOk()->assertSee('Beta Science CBT');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'online_exams', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Science CBT');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'online_exams'))->assertOk()->assertSee('Beta Science CBT');

        // Student / Parent: read-only, sees Published for linked class (classA1), hides Draft & classA2, can open Attempt
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'online_exams'))
            ->assertOk()
            ->assertSee('Published Class10A CBT')
            ->assertSee('Attempt')
            ->assertDontSee('Draft Secret CBT')
            ->assertDontSee('Class10B CBT')
            ->assertDontSee('Beta Science CBT');
        $this->get(route('suite.exams.attempt', $pubA1))->assertOk();
        $this->get(route('erp.index', ['module' => 'online_exams', 'edit' => $pubA1]))->assertForbidden();
        $this->post(route('erp.create', 'online_exams'), [
            'class_id' => $this->classA1, 'name' => 'Illegal', 'question_type' => 'MCQ',
            'duration_minutes' => 30, 'maximum' => 20, 'exam_date' => now()->addDays(2)->toDateString(), 'status' => 'Published',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['online_exams', $pubA1]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'online_exams'))->assertForbidden();
        $this->get(route('erp.export', 'online_exams'))->assertForbidden();
        $this->post(route('erp.create', 'online_exams'), [
            'class_id' => $this->classA1, 'name' => 'Illegal', 'question_type' => 'MCQ',
            'duration_minutes' => 30, 'maximum' => 20, 'exam_date' => now()->addDays(2)->toDateString(), 'status' => 'Published',
        ])->assertForbidden();
    }
}
