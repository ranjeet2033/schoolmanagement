<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherModulesPermissionsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolId;
    private int $classId;
    private int $studentId;
    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Teacher QA School',
            'city' => 'Pune',
            'email' => 'qa@teacher.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classId = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolId,
            'name' => 'Class 8-A',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentId = DB::table('students')->insertGetId([
            'school_id' => $this->schoolId,
            'class_id' => $this->classId,
            'name' => 'Riya Sen',
            'admission' => 'TQA-101',
            'guardian' => 'Amit Sen',
            'phone' => '9000001111',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $this->teacher = User::create([
            'name' => 'QA Teacher',
            'email' => 'teacher@qa.test',
            'password' => Hash::make('password123'),
            'role' => 'Teacher',
            'role_id' => $teacherRoleId,
            'school_id' => $this->schoolId,
            'status' => 'Active',
        ]);
    }

    public function test_teacher_permitted_modules_work_and_unpermitted_modules_are_blocked(): void
    {
        $this->actingAs($this->teacher);

        $allowedErpModules = [
            'classes', 'students', 'attendance', 'timetable', 'exams', 'results',
            'homework', 'lesson_plans', 'study_materials', 'ptm_meetings', 'chat_messages',
            'online_exams', 'competencies', 'osm_evaluations', 'online_courses', 'live_classes',
            'labs', 'rooms', 'notices',
        ];
        foreach ($allowedErpModules as $module) {
            $this->get(route('erp.index', $module))->assertOk();
        }

        $allowedSuiteRoutes = [
            route('suite.hpc'),
            route('suite.id-cards'),
            route('suite.certificates'),
            route('suite.lab-desk'),
            route('suite.room-bookings'),
            route('suite.rooms-finder'),
            route('suite.promotions'),
            route('suite.smart-attendance'),
            route('suite.navigator'),
            route('suite.apps-center'),
        ];
        foreach ($allowedSuiteRoutes as $url) {
            $this->get($url)->assertOk();
        }

        // UI hides unpermitted links (Staff ID cards tab, Platform Settings link in Apps Center)
        $this->get(route('suite.id-cards'))
            ->assertOk()
            ->assertSee('Riya Sen')
            ->assertDontSee('type=staff');

        $this->get(route('suite.id-cards', ['type' => 'staff']))->assertForbidden();

        $this->get(route('suite.apps-center'))
            ->assertOk()
            ->assertDontSee('Configure &amp; Links', false);

        // Denied ERP modules & suite routes
        $deniedModules = [
            'staff', 'fees', 'library', 'transport', 'leads', 'health_records',
            'accounts_ledger', 'payrolls', 'canteen_wallets', 'hostels', 'alumni',
        ];
        foreach ($deniedModules as $module) {
            $this->get(route('erp.index', $module))->assertForbidden();
        }

        foreach ([
            route('suite.fees.workspace'),
            route('suite.canteen-pos'),
            route('suite.library-issues'),
            route('suite.transport-boarding'),
            route('suite.hostel-allocations'),
            route('suite.reports-360'),
            route('platform.schools'),
            route('platform.settings'),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }

        // Permitted write works (homework)
        $this->post(route('erp.create', 'homework'), [
            'school_id' => $this->schoolId,
            'class_id' => $this->classId,
            'name' => 'Fractions Worksheet',
            'subject' => 'Mathematics',
            'due_date' => '2026-12-28',
            'status' => 'Assigned',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('homework', ['school_id' => $this->schoolId, 'name' => 'Fractions Worksheet']);
    }

    public function test_updating_teacher_permissions_immediately_enforces_changes(): void
    {
        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $writePermId = DB::table('permissions')->where('slug', 'records.write')->value('id');
        $homeworkPermId = DB::table('permissions')->where('slug', 'module.homework')->value('id');

        DB::table('role_permissions')
            ->where('role_id', $teacherRoleId)
            ->whereIn('permission_id', [$writePermId, $homeworkPermId])
            ->delete();

        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'homework'))->assertForbidden();
        $this->get(route('suite.promotions'))->assertForbidden();
        $this->post(route('erp.create', 'notices'), [
            'school_id' => $this->schoolId,
            'name' => 'Blocked Notice',
            'body' => 'Should be 403',
            'day' => '2026-12-24',
        ])->assertForbidden();
        $this->assertDatabaseMissing('notices', ['name' => 'Blocked Notice']);
    }
}
