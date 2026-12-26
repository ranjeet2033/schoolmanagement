<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $studentA1;
    private int $homeworkB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@hw.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@hw.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 5-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 5-B', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 5-Z', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Aarav Nair',
            'admission' => 'HW-101', 'guardian' => 'Deepak Nair', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->homeworkB = DB::table('homework')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'subject' => 'Science',
            'name' => 'Beta Photosynthesis Essay', 'due_date' => now()->addDays(3)->toDateString(), 'status' => 'Assigned',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@hw.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@hw.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@hw.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@hw.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@hw.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Aarav Nair', 'email' => 'stu@hw.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA1,
            'relationship' => 'Student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_homework_crud_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'homework'))
            ->assertOk()
            ->assertSee('TOTAL HOMEWORK')
            ->assertSee('Lesson Planner')
            ->assertSee('Study Center')
            ->assertDontSee('Beta Photosynthesis Essay');

        // Cross-school class_id rejected
        $this->post(route('erp.create', 'homework'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classB,
            'subject' => 'Math',
            'name' => 'Illegal Class HW',
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => 'Assigned',
        ])->assertSessionHasErrors('class_id');

        // Create homework (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'homework'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classA1,
            'subject' => 'Mathematics',
            'name' => 'Fractions Practice Set',
            'description' => 'Complete exercises 1 to 10.',
            'due_date' => now()->addDays(4)->toDateString(),
            'status' => 'Assigned',
        ])->assertRedirect(route('erp.index', 'homework'))
            ->assertSessionHasNoErrors();

        $hw = DB::table('homework')->where('name', 'Fractions Practice Set')->first();
        $this->assertNotNull($hw);
        $this->assertSame($this->schoolA, (int) $hw->school_id);

        // Filters work
        $this->get(route('erp.index', ['module' => 'homework', 'class_id' => $this->classA1, 'status' => 'Assigned', 'q' => 'Fractions']))
            ->assertOk()
            ->assertSee('Fractions Practice Set');

        $this->get(route('erp.index', ['module' => 'homework', 'status' => 'Graded']))
            ->assertOk()
            ->assertDontSee('Fractions Practice Set');

        // Overdue filter & badge
        DB::table('homework')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'subject' => 'Science',
            'name' => 'Overdue Lab Sheet', 'due_date' => now()->subDays(2)->toDateString(), 'status' => 'Assigned',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('erp.index', ['module' => 'homework', 'overdue' => 1]))
            ->assertOk()
            ->assertSee(route('erp.export', ['module' => 'homework', 'overdue' => 1]))
            ->assertSee('Overdue Lab Sheet')
            ->assertSee('Overdue')
            ->assertDontSee('Fractions Practice Set');

        $overdueCsv = $this->get(route('erp.export', ['module' => 'homework', 'overdue' => 1]))
            ->assertDownload('homework.csv')->streamedContent();
        $this->assertStringContainsString('Overdue Lab Sheet', $overdueCsv);
        $this->assertStringNotContainsString('Fractions Practice Set', $overdueCsv);

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'homework', 'edit' => $hw->id]))->assertOk();
        $this->put(route('erp.update', ['homework', $hw->id]), [
            'class_id' => $this->classA1,
            'subject' => 'Mathematics',
            'name' => 'Fractions Practice Set',
            'description' => 'Updated instructions.',
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'Graded',
        ])->assertRedirect(route('erp.index', 'homework'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('homework', ['id' => $hw->id, 'status' => 'Graded']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'homework'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Fractions Practice Set', $csv);
        $this->assertStringNotContainsString('Beta Photosynthesis Essay', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'homework', 'edit' => $this->homeworkB]))->assertForbidden();
        $this->put(route('erp.update', ['homework', $this->homeworkB]), [
            'class_id' => $this->classA1, 'subject' => 'Math', 'name' => 'Hacked',
            'due_date' => now()->addDays(2)->toDateString(), 'status' => 'Assigned',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['homework', $this->homeworkB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['homework', $hw->id]))
            ->assertRedirect(route('erp.index', 'homework'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('homework', ['id' => $hw->id]);
    }

    public function test_all_other_panels_on_homework_work_or_enforce_read_only_and_blocking(): void
    {
        $hwA1 = DB::table('homework')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'subject' => 'English',
            'name' => 'Class5A Reading', 'due_date' => now()->addDays(2)->toDateString(), 'status' => 'Assigned',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('homework')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'subject' => 'Art',
            'name' => 'Class5B Sketch', 'due_date' => now()->addDays(2)->toDateString(), 'status' => 'Assigned',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'homework'))->assertOk()->assertSee('Class5A Reading')->assertDontSee('Beta Photosynthesis Essay');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'homework'))->assertOk()->assertSee('Beta Photosynthesis Essay');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'homework', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Photosynthesis Essay');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'homework'))->assertOk()->assertSee('Beta Photosynthesis Essay');

        // Student / Parent: read-only, scoped strictly to linked student's class (classA1)
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'homework'))
            ->assertOk()
            ->assertSee('Class5A Reading')
            ->assertSee('Study Center')
            ->assertDontSee('Lesson Planner')
            ->assertDontSee('Class5B Sketch')
            ->assertDontSee('Beta Photosynthesis Essay');
        $this->get(route('erp.index', ['module' => 'homework', 'edit' => $hwA1]))->assertForbidden();
        $this->post(route('erp.create', 'homework'), [
            'class_id' => $this->classA1, 'subject' => 'Math', 'name' => 'Illegal',
            'due_date' => now()->addDays(2)->toDateString(), 'status' => 'Assigned',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['homework', $hwA1]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'homework'))->assertForbidden();
        $this->get(route('erp.export', 'homework'))->assertForbidden();
        $this->post(route('erp.create', 'homework'), [
            'class_id' => $this->classA1, 'subject' => 'Math', 'name' => 'Illegal',
            'due_date' => now()->addDays(2)->toDateString(), 'status' => 'Assigned',
        ])->assertForbidden();
    }
}

