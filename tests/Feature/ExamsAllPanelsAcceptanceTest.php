<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExamsAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $studentA1;
    private int $examB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@ex.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@ex.test', 'status' => 'Active',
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
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Rohan Kale',
            'admission' => 'EX-101', 'guardian' => 'Sunil Kale', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->examB = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Annual Exam',
            'day' => now()->addDays(10)->toDateString(), 'maximum' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@ex.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@ex.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@ex.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@ex.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@ex.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Rohan Kale', 'email' => 'stu@ex.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA1,
            'relationship' => 'Student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_exams_crud_guards_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'exams'))
            ->assertOk()
            ->assertSee('TOTAL EXAMS')
            ->assertSee('Online Exams (CBT)')
            ->assertDontSee('Beta Annual Exam');

        // Create exam (tampered school_id forced to schoolA)
        $upcomingDay = now()->addDays(7)->toDateString();
        $this->post(route('erp.create', 'exams'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classA1,
            'name' => 'Midterm Science',
            'day' => $upcomingDay,
            'maximum' => 100,
        ])->assertRedirect(route('erp.index', 'exams'))
            ->assertSessionHasNoErrors();

        $exam = DB::table('exams')->where('name', 'Midterm Science')->first();
        $this->assertNotNull($exam);
        $this->assertSame($this->schoolA, (int) $exam->school_id);

        // Create a past exam for classA2
        $pastDay = now()->subDays(10)->toDateString();
        $pastExamId = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Unit Test History',
            'day' => $pastDay, 'maximum' => 50, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Filters work
        $this->get(route('erp.index', ['module' => 'exams', 'time_filter' => 'upcoming']))
            ->assertOk()
            ->assertSee('Midterm Science')
            ->assertDontSee('Unit Test History');

        $this->get(route('erp.index', ['module' => 'exams', 'time_filter' => 'past', 'class_id' => $this->classA2]))
            ->assertOk()
            ->assertSee('Unit Test History')
            ->assertDontSee('Midterm Science');

        // Record a result against Midterm Science -> verify update/delete guards
        DB::table('results')->insert([
            'school_id' => $this->schoolA, 'exam_id' => $exam->id, 'student_id' => $this->studentA1,
            'marks' => 88, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Cannot lower maximum below recorded marks (88) or change class_id
        $this->put(route('erp.update', ['exams', $exam->id]), [
            'class_id' => $this->classA1, 'name' => 'Midterm Science', 'day' => $upcomingDay, 'maximum' => 80,
        ])->assertSessionHasErrors('maximum');

        $this->put(route('erp.update', ['exams', $exam->id]), [
            'class_id' => $this->classA2, 'name' => 'Midterm Science', 'day' => $upcomingDay, 'maximum' => 100,
        ])->assertSessionHasErrors('maximum');

        // Cannot delete exam with recorded results
        $this->delete(route('erp.delete', ['exams', $exam->id]))
            ->assertRedirect()
            ->assertSessionHasErrors('record');

        // Can delete exam without results
        $this->delete(route('erp.delete', ['exams', $pastExamId]))
            ->assertRedirect(route('erp.index', 'exams'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('exams', ['id' => $pastExamId]);

        // Export CSV
        $csv = $this->get(route('erp.export', 'exams'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Midterm Science', $csv);
        $this->assertStringNotContainsString('Beta Annual Exam', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'exams', 'edit' => $this->examB]))->assertForbidden();
        $this->put(route('erp.update', ['exams', $this->examB]), [
            'class_id' => $this->classA1, 'name' => 'Hacked', 'day' => $upcomingDay, 'maximum' => 100,
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['exams', $this->examB]))->assertForbidden();
    }

    public function test_all_other_panels_on_exams_work_or_enforce_read_only_and_blocking(): void
    {
        $examA1 = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Class9A Math',
            'day' => now()->addDays(5)->toDateString(), 'maximum' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('exams')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Class9B Art',
            'day' => now()->addDays(5)->toDateString(), 'maximum' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'exams'))->assertOk()->assertSee('Class9A Math')->assertDontSee('Beta Annual Exam');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'exams'))->assertOk()->assertSee('Beta Annual Exam');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'exams'))->assertOk()->assertSee('Beta Annual Exam');

        // Student / Parent: read-only, scoped to linked student's class (classA1)
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'exams'))
            ->assertOk()
            ->assertSee('Class9A Math')
            ->assertDontSee('Class9B Art')
            ->assertDontSee('Beta Annual Exam');
        $this->get(route('erp.index', ['module' => 'exams', 'edit' => $examA1]))->assertForbidden();
        $this->post(route('erp.create', 'exams'), [
            'class_id' => $this->classA1, 'name' => 'Illegal', 'day' => now()->addDays(2)->toDateString(), 'maximum' => 100,
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['exams', $examA1]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'exams'))->assertForbidden();
        $this->get(route('erp.export', 'exams'))->assertForbidden();
        $this->post(route('erp.create', 'exams'), [
            'class_id' => $this->classA1, 'name' => 'Illegal', 'day' => now()->addDays(2)->toDateString(), 'maximum' => 100,
        ])->assertForbidden();
    }
}
