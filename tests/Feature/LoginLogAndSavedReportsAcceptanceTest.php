<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginLogAndSavedReportsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private User $superAdmin;
    private User $auditor;
    private User $adminA;
    private User $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Delhi', 'email' => 'alpha@log.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Pune', 'email' => 'beta@log.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $superRoleId = DB::table('roles')->where('slug', 'super-admin')->value('id');
        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');

        $auditorRoleId = DB::table('roles')->insertGetId([
            'name' => 'Login Auditor', 'slug' => 'login-auditor', 'scope' => 'platform',
            'is_system' => false, 'description' => 'View login logs only',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $viewLogPermId = DB::table('permissions')->where('slug', 'reports.login-logs')->value('id');
        DB::table('role_permissions')->insert([
            'role_id' => $auditorRoleId, 'permission_id' => $viewLogPermId,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Super Owner', 'email' => 'super@log.test', 'password' => Hash::make('password123'),
            'role' => 'Super Admin', 'role_id' => $superRoleId, 'school_id' => null, 'status' => 'Active',
        ]);
        $this->auditor = User::create([
            'name' => 'View Auditor', 'email' => 'auditor@log.test', 'password' => Hash::make('password123'),
            'role' => 'Login Auditor', 'role_id' => $auditorRoleId, 'school_id' => null, 'status' => 'Active',
        ]);
        $this->adminA = User::create([
            'name' => 'Admin Alpha', 'email' => 'admina@log.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->adminB = User::create([
            'name' => 'Admin Beta', 'email' => 'adminb@log.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolB, 'status' => 'Active',
        ]);
    }

    public function test_fresh_login_writes_canonical_log_once_and_view_only_auditor_cannot_clear(): void
    {
        $this->post('/login', [
            'email' => 'admina@log.test',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame(1, DB::table('login_logs')->where('user_email', 'admina@log.test')->count());
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $this->adminA->id,
            'school_id' => $this->schoolA,
            'user_email' => 'admina@log.test',
            'role' => 'SCHOOL ADMIN',
        ]);

        // View-only auditor sees the fresh login in report, but Clear button is hidden and DELETE returns 403
        $this->actingAs($this->auditor);
        $this->get(route('platform.reports.login-logs'))
            ->assertOk()
            ->assertSee('admina@log.test')
            ->assertDontSee('Clear Logs');

        $this->delete(route('platform.reports.login-logs.clear'))->assertForbidden();
        $this->assertSame(1, DB::table('login_logs')->where('user_email', 'admina@log.test')->count());

        // Super Admin with distinct privilege can clear logs
        $this->actingAs($this->superAdmin);
        $this->get(route('platform.reports.login-logs'))->assertOk()->assertSee('Clear Logs');
        $this->delete(route('platform.reports.login-logs.clear'))->assertRedirect();
        $this->assertSame(0, DB::table('login_logs')->count());
    }

    public function test_saved_report_view_scopes_by_owner_and_school_and_restores_validated_filters(): void
    {
        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 1', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $classA, 'name' => 'Aarav Rao',
            'admission' => 'LOG-1', 'guardian' => 'Parent', 'phone' => '9000000999',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('fees')->insert([
            ['school_id' => $this->schoolA, 'student_id' => $studentA, 'name' => 'Paid Tuition', 'amount' => 5000, 'day' => '2026-07-01', 'status' => 'Paid', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $this->schoolA, 'student_id' => $studentA, 'name' => 'Pending Lab', 'amount' => 1200, 'day' => '2026-07-05', 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($this->adminA);

        $this->post(route('suite.reports-360.save-view'), [
            'name' => 'Pending Lab Filter',
            'report_tab' => 'fees',
            'filters_query' => 'status=Pending&q=Lab&evil=hack',
        ])->assertRedirect();

        $view = DB::table('saved_report_views')->where('name', 'Pending Lab Filter')->first();
        $this->assertNotNull($view);
        $this->assertSame($this->schoolA, (int) $view->school_id);
        $this->assertSame($this->adminA->id, (int) $view->user_id);
        $this->assertStringNotContainsString('evil', (string) $view->filters_query);

        // Reopen saved view restores tab + validated filters
        $this->get(route('suite.reports-360', ['view' => $view->id]))
            ->assertOk()
            ->assertSee('Pending Lab Filter')
            ->assertSee('Pending Lab')
            ->assertDontSee('Paid Tuition');

        // Another school admin cannot see or reopen School A's saved view
        $this->actingAs($this->adminB);
        $this->get(route('suite.reports-360'))->assertOk()->assertDontSee('Pending Lab Filter');
        $this->get(route('suite.reports-360', ['view' => $view->id]))->assertForbidden();

        // Accountant without module.attendance cannot save a view for attendance tab
        $accRoleId = DB::table('roles')->where('slug', 'accountant')->value('id');
        $accountant = User::create([
            'name' => 'Accountant A', 'email' => 'acca@log.test', 'password' => Hash::make('password123'),
            'role' => 'Accountant', 'role_id' => $accRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->actingAs($accountant);
        $this->post(route('suite.reports-360.save-view'), [
            'name' => 'Forbidden Attendance',
            'report_tab' => 'attendance',
        ])->assertForbidden();
    }
}
