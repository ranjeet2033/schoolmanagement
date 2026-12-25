<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OnlineCoursesAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $studentA1;
    private int $courseB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@lms.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@lms.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 8-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 8-B', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 8-Z', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Riya Sen',
            'admission' => 'LMS-101', 'guardian' => 'Amit Sen', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->courseB = DB::table('online_courses')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Robotics Course',
            'instructor' => 'Beta Prof', 'price' => 499.00, 'status' => 'Published',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@lms.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@lms.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@lms.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@lms.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@lms.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@lms.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA1,
            'relationship' => 'Student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_online_courses_crud_lessons_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'online_courses'))
            ->assertOk()
            ->assertSee('TOTAL COURSES')
            ->assertSee('Study Center')
            ->assertSee('Live Classes')
            ->assertDontSee('Beta Robotics Course');

        // Create course (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'online_courses'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classA1,
            'name' => 'Python Fundamentals',
            'instructor' => 'Amit Sharma',
            'price' => 0,
            'due_date' => now()->addDays(14)->toDateString(),
            'status' => 'Published',
            'description' => 'Intro to Python.',
        ])->assertRedirect(route('erp.index', 'online_courses'))
            ->assertSessionHasNoErrors();

        $course = DB::table('online_courses')->where('name', 'Python Fundamentals')->first();
        $this->assertNotNull($course);
        $this->assertSame($this->schoolA, (int) $course->school_id);

        // Course manage (lessons & enrollments) works for Teacher
        $this->get(route('suite.courses.manage', $course->id))->assertOk()->assertSee('Python Fundamentals');

        // Filters work
        $this->get(route('erp.index', ['module' => 'online_courses', 'class_id' => $this->classA1, 'status' => 'Published', 'q' => 'Python']))
            ->assertOk()
            ->assertSee('Python Fundamentals')
            ->assertSee('Lessons');

        $this->get(route('erp.index', ['module' => 'online_courses', 'status' => 'Draft']))
            ->assertOk()
            ->assertDontSee('Python Fundamentals');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'online_courses', 'edit' => $course->id]))->assertOk();
        $this->put(route('erp.update', ['online_courses', $course->id]), [
            'class_id' => '',
            'name' => 'Python Fundamentals All-School',
            'instructor' => 'Amit Sharma',
            'price' => 250,
            'status' => 'Published',
        ])->assertRedirect(route('erp.index', 'online_courses'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('online_courses', ['id' => $course->id, 'name' => 'Python Fundamentals All-School', 'class_id' => null]);

        // Export CSV
        $csv = $this->get(route('erp.export', 'online_courses'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Python Fundamentals All-School', $csv);
        $this->assertStringNotContainsString('Beta Robotics Course', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'online_courses', 'edit' => $this->courseB]))->assertForbidden();
        $this->put(route('erp.update', ['online_courses', $this->courseB]), [
            'name' => 'Hacked', 'instructor' => 'X', 'price' => 0, 'status' => 'Draft',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['online_courses', $this->courseB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['online_courses', $course->id]))
            ->assertRedirect(route('erp.index', 'online_courses'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('online_courses', ['id' => $course->id]);
    }

    public function test_all_other_panels_on_online_courses_work_or_enforce_read_only_and_blocking(): void
    {
        $pubA1 = DB::table('online_courses')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Published Class8A Course',
            'instructor' => 'Amit Sharma', 'price' => 0, 'status' => 'Published',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('online_courses')->insert([
            'school_id' => $this->schoolA, 'class_id' => null, 'name' => 'Open Campus Course',
            'instructor' => 'Amit Sharma', 'price' => 0, 'status' => 'Published',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('online_courses')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Draft Secret Course',
            'instructor' => 'Amit Sharma', 'price' => 0, 'status' => 'Draft',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('online_courses')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Class8B Only Course',
            'instructor' => 'Amit Sharma', 'price' => 0, 'status' => 'Published',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'online_courses'))->assertOk()->assertSee('Draft Secret Course')->assertDontSee('Beta Robotics Course');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'online_courses'))->assertOk()->assertSee('Beta Robotics Course');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'online_courses', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Robotics Course');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'online_courses'))->assertOk()->assertSee('Beta Robotics Course');

        // Student / Parent: read-only, sees Published for linked class or null class, hides Draft & classA2
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'online_courses'))
            ->assertOk()
            ->assertSee('Published Class8A Course')
            ->assertSee('Open Campus Course')
            ->assertDontSee('Draft Secret Course')
            ->assertDontSee('Class8B Only Course')
            ->assertDontSee('Beta Robotics Course');
        $this->get(route('suite.courses.manage', $pubA1))->assertOk();
        $this->get(route('erp.index', ['module' => 'online_courses', 'edit' => $pubA1]))->assertForbidden();
        $this->post(route('erp.create', 'online_courses'), [
            'name' => 'Illegal', 'instructor' => 'X', 'price' => 0, 'status' => 'Published',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['online_courses', $pubA1]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'online_courses'))->assertForbidden();
        $this->get(route('erp.export', 'online_courses'))->assertForbidden();
        $this->get(route('suite.courses.manage', $pubA1))->assertForbidden();
        $this->post(route('erp.create', 'online_courses'), [
            'name' => 'Illegal', 'instructor' => 'X', 'price' => 0, 'status' => 'Published',
        ])->assertForbidden();
    }
}
