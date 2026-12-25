<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherDashboardAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $classB;
    private int $staffTeacherA;
    private int $studentA;
    private User $teacherA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Sunrise Public School',
            'city' => 'Pune',
            'email' => 'sunrise@school.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Other Branch School',
            'city' => 'Delhi',
            'email' => 'other@school.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Grade 9-A',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Grade 9-B',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA,
            'name' => 'Ananya Verma',
            'admission' => 'SR-101',
            'guardian' => 'Rajesh Verma',
            'phone' => '9876543210',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->staffTeacherA = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Amit Sharma',
            'email' => 'teacher@example.com',
            'position' => 'Teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $this->teacherA = User::create([
            'name' => 'Amit Sharma (Teacher)',
            'email' => 'teacher@example.com',
            'password' => Hash::make('Password@1234'),
            'role' => 'Teacher',
            'role_id' => $teacherRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_teacher_quick_login_and_dashboard_render_correctly_with_school_isolation(): void
    {
        // Friday 2026-12-25 in Asia/Kolkata
        Carbon::setTestNow(Carbon::create(2026, 12, 25, 4, 30, 0, 'UTC'));

        DB::table('timetable')->insert([
            [
                'school_id' => $this->schoolA,
                'class_id' => $this->classA,
                'staff_id' => $this->staffTeacherA,
                'name' => 'Algebra & Geometry',
                'day' => 'Friday',
                'starts' => '09:00',
                'ends' => '09:45',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolB,
                'class_id' => $this->classB,
                'staff_id' => $this->staffTeacherA,
                'name' => 'Leaked Other School Subject',
                'day' => 'Friday',
                'starts' => '10:00',
                'ends' => '10:45',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('homework')->insert([
            [
                'school_id' => $this->schoolA,
                'class_id' => $this->classA,
                'subject' => 'Mathematics',
                'name' => 'Quadratic Equations Sheet',
                'due_date' => '2026-12-27',
                'status' => 'Assigned',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolB,
                'class_id' => $this->classB,
                'subject' => 'Science',
                'name' => 'Other School Homework',
                'due_date' => '2026-12-27',
                'status' => 'Assigned',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('live_classes')->insert([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA,
            'staff_id' => $this->staffTeacherA,
            'name' => 'Doubt Clearing Session',
            'platform' => 'Google Meet',
            'meeting_url' => 'https://meet.google.com/abc-defg-hij',
            'class_date' => '2026-12-25',
            'starts_at' => '14:00',
            'status' => 'Scheduled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $loginRes = $this->post(route('quick-login'), ['role' => 'Teacher']);
        $loginRes->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->teacherA);

        $res = $this->get(route('dashboard'));
        $res->assertOk()
            ->assertSee('TEACHER WORKSPACE')
            ->assertSee('Sunrise Public School')
            ->assertSee('Mark Attendance')
            ->assertSee('Assign Homework')
            ->assertSee('CLASSES')
            ->assertSee('ACTIVE HOMEWORK')
            ->assertSee('UPCOMING PTMS')
            ->assertSee("Today's Schedule", false)
            ->assertSee('Algebra &amp; Geometry', false)
            ->assertSee('Doubt Clearing Session')
            ->assertSee('Quadratic Equations Sheet')
            ->assertSee('Lesson Planner')
            ->assertSee('Online Exams (CBT)')
            ->assertDontSee('Leaked Other School Subject')
            ->assertDontSee('Other School Homework')
            ->assertDontSee('Financial Performance')
            ->assertDontSee('Collect Fees')
            ->assertDontSee('Staff Directory');
    }

    public function test_teacher_dashboard_respects_dynamic_permission_revocation(): void
    {
        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $homeworkPermId = DB::table('permissions')->where('slug', 'module.homework')->value('id');

        DB::table('role_permissions')
            ->where('role_id', $teacherRoleId)
            ->where('permission_id', $homeworkPermId)
            ->delete();

        $this->actingAs($this->teacherA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('TEACHER WORKSPACE')
            ->assertDontSee('ACTIVE HOMEWORK')
            ->assertDontSee('Assign Homework');
    }
}
