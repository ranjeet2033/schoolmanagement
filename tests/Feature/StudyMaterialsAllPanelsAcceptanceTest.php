<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudyMaterialsAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $studentA1;
    private int $materialB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@sm.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@sm.test', 'status' => 'Active',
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
            'admission' => 'SM-101', 'guardian' => 'Amit Sen', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->materialB = DB::table('study_materials')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'name' => 'Beta Chemistry Notes',
            'material_type' => 'PDF Notes', 'resource_url' => 'https://example.com/beta.pdf',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@sm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@sm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@sm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@sm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@sm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@sm.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA1,
            'relationship' => 'Student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_study_materials_crud_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'study_materials'))
            ->assertOk()
            ->assertSee('TOTAL MATERIALS')
            ->assertSee('Homework')
            ->assertSee('Online Courses')
            ->assertDontSee('Beta Chemistry Notes');

        // Cross-school class_id rejected
        $this->post(route('erp.create', 'study_materials'), [
            'class_id' => $this->classB, 'name' => 'Illegal', 'material_type' => 'PDF Notes',
        ])->assertSessionHasErrors('class_id');

        // Create material (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'study_materials'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classA1,
            'name' => 'Trigonometry Formula Sheet',
            'material_type' => 'PDF Notes',
            'resource_url' => 'https://example.com/trig.pdf',
            'description' => 'All key identities.',
        ])->assertRedirect(route('erp.index', 'study_materials'))
            ->assertSessionHasNoErrors();

        $sm = DB::table('study_materials')->where('name', 'Trigonometry Formula Sheet')->first();
        $this->assertNotNull($sm);
        $this->assertSame($this->schoolA, (int) $sm->school_id);

        // Filters & clickable link
        $this->get(route('erp.index', ['module' => 'study_materials', 'class_id' => $this->classA1, 'material_type' => 'PDF Notes', 'q' => 'Trigonometry']))
            ->assertOk()
            ->assertSee('Trigonometry Formula Sheet')
            ->assertSee('Open Resource');

        $this->get(route('erp.index', ['module' => 'study_materials', 'material_type' => 'Video Link']))
            ->assertOk()
            ->assertDontSee('Trigonometry Formula Sheet');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'study_materials', 'edit' => $sm->id]))->assertOk();
        $this->put(route('erp.update', ['study_materials', $sm->id]), [
            'class_id' => $this->classA1,
            'name' => 'Trigonometry Video Lecture',
            'material_type' => 'Video Link',
            'resource_url' => 'https://example.com/trig-video',
            'description' => 'Recorded session.',
        ])->assertRedirect(route('erp.index', 'study_materials'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('study_materials', ['id' => $sm->id, 'material_type' => 'Video Link']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'study_materials'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Trigonometry Video Lecture', $csv);
        $this->assertStringNotContainsString('Beta Chemistry Notes', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'study_materials', 'edit' => $this->materialB]))->assertForbidden();
        $this->put(route('erp.update', ['study_materials', $this->materialB]), [
            'class_id' => $this->classA1, 'name' => 'Hacked', 'material_type' => 'Syllabus',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['study_materials', $this->materialB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['study_materials', $sm->id]))
            ->assertRedirect(route('erp.index', 'study_materials'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('study_materials', ['id' => $sm->id]);
    }

    public function test_all_other_panels_on_study_materials_work_or_enforce_read_only_and_blocking(): void
    {
        $smA1 = DB::table('study_materials')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Class8A Syllabus',
            'material_type' => 'Syllabus', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('study_materials')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'name' => 'Class8B Q-Bank',
            'material_type' => 'Question Bank', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'study_materials'))->assertOk()->assertSee('Class8A Syllabus')->assertDontSee('Beta Chemistry Notes');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'study_materials'))->assertOk()->assertSee('Beta Chemistry Notes');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'study_materials', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Chemistry Notes');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'study_materials'))->assertOk()->assertSee('Beta Chemistry Notes');

        // Student / Parent: read-only, scoped strictly to linked student's class (classA1)
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'study_materials'))
            ->assertOk()
            ->assertSee('Class8A Syllabus')
            ->assertDontSee('Class8B Q-Bank')
            ->assertDontSee('Beta Chemistry Notes');
        $this->get(route('erp.index', ['module' => 'study_materials', 'edit' => $smA1]))->assertForbidden();
        $this->post(route('erp.create', 'study_materials'), [
            'class_id' => $this->classA1, 'name' => 'Illegal', 'material_type' => 'PDF Notes',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['study_materials', $smA1]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'study_materials'))->assertForbidden();
        $this->get(route('erp.export', 'study_materials'))->assertForbidden();
        $this->post(route('erp.create', 'study_materials'), [
            'class_id' => $this->classA1, 'name' => 'Illegal', 'material_type' => 'PDF Notes',
        ])->assertForbidden();
    }
}
