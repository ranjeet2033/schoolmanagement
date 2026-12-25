<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LiveClassesAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $staffA;
    private int $staffB;
    private int $studentA1;
    private int $liveB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@lc.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@lc.test', 'status' => 'Active',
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

        $this->staffA = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Amit Sharma', 'email' => 't@lc.test', 'position' => 'Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->staffB = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Teacher', 'email' => 'bt@lc.test', 'position' => 'Teacher',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Riya Sen',
            'admission' => 'LC-101', 'guardian' => 'Amit Sen', 'phone' => '9876543210', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->liveB = DB::table('live_classes')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB, 'staff_id' => $this->staffB,
            'name' => 'Beta Chemistry Live', 'platform' => 'Zoom', 'meeting_url' => 'https://zoom.us/j/123456',
            'class_date' => now()->addDays(2)->toDateString(), 'starts_at' => '10:00', 'status' => 'Scheduled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@lc.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@lc.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@lc.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@lc.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@lc.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@lc.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA, 'user_id' => $this->studentUser->id, 'student_id' => $this->studentA1,
            'relationship' => 'Student', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_panel_live_classes_crud_url_validation_filters_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'live_classes'))
            ->assertOk()
            ->assertSee('TOTAL SESSIONS')
            ->assertSee('Timetable')
            ->assertSee('Online Courses')
            ->assertDontSee('Beta Chemistry Live');

        // Reject invalid/non-http meeting_url
        $this->post(route('erp.create', 'live_classes'), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA, 'name' => 'Bad URL Session',
            'platform' => 'Google Meet', 'meeting_url' => 'javascript:alert(1)',
            'class_date' => now()->addDays(1)->toDateString(), 'starts_at' => '11:00', 'status' => 'Scheduled',
        ])->assertSessionHasErrors('meeting_url');

        // Create live class (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'live_classes'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classA1, 'staff_id' => $this->staffA, 'name' => 'Trigonometry Live Revision',
            'platform' => 'Google Meet', 'meeting_url' => 'https://meet.google.com/xyz-abcd-efg',
            'class_date' => now()->addDays(1)->toDateString(), 'starts_at' => '11:00', 'status' => 'Live',
        ])->assertRedirect(route('erp.index', 'live_classes'))
            ->assertSessionHasNoErrors();

        $lc = DB::table('live_classes')->where('name', 'Trigonometry Live Revision')->first();
        $this->assertNotNull($lc);
        $this->assertSame($this->schoolA, (int) $lc->school_id);

        // Filters & Join Session link
        $this->get(route('erp.index', ['module' => 'live_classes', 'class_id' => $this->classA1, 'staff_id' => $this->staffA, 'platform' => 'Google Meet', 'status' => 'Live']))
            ->assertOk()
            ->assertSee('Trigonometry Live Revision')
            ->assertSee('Join Session');

        $this->get(route('erp.index', ['module' => 'live_classes', 'platform' => 'Zoom']))
            ->assertOk()
            ->assertDontSee('Trigonometry Live Revision');

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'live_classes', 'edit' => $lc->id]))->assertOk();
        $this->put(route('erp.update', ['live_classes', $lc->id]), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA, 'name' => 'Trigonometry Live Revision',
            'platform' => 'Google Meet', 'meeting_url' => 'https://meet.google.com/xyz-abcd-efg',
            'class_date' => now()->addDays(1)->toDateString(), 'starts_at' => '11:00', 'status' => 'Completed',
        ])->assertRedirect(route('erp.index', 'live_classes'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('live_classes', ['id' => $lc->id, 'status' => 'Completed']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'live_classes'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Trigonometry Live Revision', $csv);
        $this->assertStringNotContainsString('Beta Chemistry Live', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'live_classes', 'edit' => $this->liveB]))->assertForbidden();
        $this->put(route('erp.update', ['live_classes', $this->liveB]), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA, 'name' => 'Hacked',
            'platform' => 'Zoom', 'meeting_url' => 'https://zoom.us/j/1',
            'class_date' => now()->addDays(1)->toDateString(), 'starts_at' => '11:00', 'status' => 'Scheduled',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['live_classes', $this->liveB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['live_classes', $lc->id]))
            ->assertRedirect(route('erp.index', 'live_classes'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('live_classes', ['id' => $lc->id]);
    }

    public function test_all_other_panels_on_live_classes_work_or_enforce_read_only_and_blocking(): void
    {
        $lcA1 = DB::table('live_classes')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'staff_id' => $this->staffA,
            'name' => 'Class9A Live Math', 'platform' => 'Zoom', 'meeting_url' => 'https://zoom.us/j/999',
            'class_date' => now()->addDays(1)->toDateString(), 'starts_at' => '09:00', 'status' => 'Scheduled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('live_classes')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA2, 'staff_id' => $this->staffA,
            'name' => 'Class9B Live Art', 'platform' => 'Zoom', 'meeting_url' => 'https://zoom.us/j/888',
            'class_date' => now()->addDays(1)->toDateString(), 'starts_at' => '10:00', 'status' => 'Scheduled',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'live_classes'))->assertOk()->assertSee('Class9A Live Math')->assertDontSee('Beta Chemistry Live');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'live_classes'))->assertOk()->assertSee('Beta Chemistry Live');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'live_classes', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Chemistry Live');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'live_classes'))->assertOk()->assertSee('Beta Chemistry Live');

        // Student / Parent: read-only, scoped strictly to linked student's class (classA1)
        $this->actingAs($this->studentUser);
        $this->get(route('erp.index', 'live_classes'))
            ->assertOk()
            ->assertSee('Class9A Live Math')
            ->assertSee('Join Session')
            ->assertDontSee('Class9B Live Art')
            ->assertDontSee('Beta Chemistry Live');
        $this->get(route('erp.index', ['module' => 'live_classes', 'edit' => $lcA1]))->assertForbidden();
        $this->post(route('erp.create', 'live_classes'), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA, 'name' => 'Illegal',
            'platform' => 'Zoom', 'meeting_url' => 'https://zoom.us/j/1',
            'class_date' => now()->addDays(1)->toDateString(), 'starts_at' => '11:00', 'status' => 'Scheduled',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['live_classes', $lcA1]))->assertForbidden();

        // Accountant: completely blocked
        $this->actingAs($this->accountant);
        $this->get(route('erp.index', 'live_classes'))->assertForbidden();
        $this->get(route('erp.export', 'live_classes'))->assertForbidden();
        $this->post(route('erp.create', 'live_classes'), [
            'class_id' => $this->classA1, 'staff_id' => $this->staffA, 'name' => 'Illegal',
            'platform' => 'Zoom', 'meeting_url' => 'https://zoom.us/j/1',
            'class_date' => now()->addDays(1)->toDateString(), 'starts_at' => '11:00', 'status' => 'Scheduled',
        ])->assertForbidden();
    }
}
