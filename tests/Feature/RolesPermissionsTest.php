<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RolesPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_six_roles_are_seeded_and_enforce_permissions(): void
    {
        DB::table('schools')->insert([
            'name' => 'Test Campus', 'city' => 'Pune', 'email' => 'campus@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        app(RolesAndPermissionsSeeder::class)->run(true);

        $this->assertDatabaseCount('roles', 6);
        foreach (['Super Admin', 'School Admin', 'Branch Admin', 'Teacher', 'Accountant', 'Student / Parent'] as $role) {
            $this->assertDatabaseHas('roles', ['name' => $role]);
        }

        $branch = User::where('role', 'Branch Admin')->firstOrFail();
        $dashboard = $this->actingAs($branch)->get(route('dashboard'))->assertOk();
        $dashboard->assertSee(route('platform.schools'))->assertSee(route('platform.billing'));
        foreach (['team', 'plans', 'addons', 'comms', 'templates', 'settings', 'api-docs'] as $page) {
            $dashboard->assertDontSee(route('platform.'.$page));
        }

        // Teacher can access students & attendance, but NOT platform.plans or fees
        $teacher = User::where('role', 'Teacher')->firstOrFail();
        $this->actingAs($teacher);
        $this->get(route('erp.index', 'students'))->assertOk();
        $this->get(route('erp.index', 'attendance'))->assertOk();
        $this->get(route('platform.plans'))->assertForbidden();
        $this->get(route('erp.index', 'fees'))->assertForbidden();

        // Accountant can access fees & fee-collections report, but NOT students or platform.settings
        $accountant = User::where('role', 'Accountant')->firstOrFail();
        $this->actingAs($accountant);
        $this->get(route('erp.index', 'fees'))->assertOk();
        $this->get(route('platform.reports.fee-collections'))->assertOk();
        $this->get(route('erp.index', 'students'))->assertForbidden();
        $this->get(route('platform.settings'))->assertForbidden();

        // Student / Parent can view timetable & notices, but cannot write records
        $student = User::where('role', 'Student / Parent')->firstOrFail();
        $this->actingAs($student);
        $this->get(route('erp.index', 'timetable'))->assertOk();
        $this->get(route('erp.index', 'notices'))->assertOk();
        $this->post(route('erp.create', 'notices'), ['name' => 'Test'])->assertForbidden();

        // Branch Admin can view schools & billing, but NOT platform.settings
        $branchAdmin = User::where('role', 'Branch Admin')->firstOrFail();
        $this->actingAs($branchAdmin);
        $this->get(route('platform.schools'))->assertOk();
        $this->get(route('platform.billing'))->assertOk();
        $this->get(route('platform.settings'))->assertForbidden();

        // Super Admin can edit role permissions in Settings -> Platform Roles
        $superAdmin = User::where('role', 'Super Admin')->firstOrFail();
        $this->actingAs($superAdmin);
        $this->get(route('platform.settings', ['section' => 'roles']))->assertOk()->assertSee('Save Teacher Permissions');

        $teacherRoleId = DB::table('roles')->where('name', 'Teacher')->value('id');
        $feesPermId = DB::table('permissions')->where('slug', 'module.fees')->value('id');
        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $teacherRoleId,
            'permissions' => [$feesPermId],
        ])->assertRedirect();

        $this->actingAs($teacher);
        $this->get(route('erp.index', 'fees'))->assertOk();
    }

    public function test_quick_demo_login_works_in_local_environment(): void
    {
        $this->app->instance('env', 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        app(RolesAndPermissionsSeeder::class)->run(true);

        $this->get(route('login'))->assertOk()->assertSee('Quick Demo Login')->assertSee('School Admin');
        $this->post(route('quick-login'), ['role' => 'Accountant'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertSame('Accountant', auth()->user()->role);
    }

    public function test_custom_role_creation_and_strict_module_permission_enforcement(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Custom Role School', 'city' => 'Pune', 'email' => 'custom@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        app(RolesAndPermissionsSeeder::class)->run(true);
        $superAdmin = User::where('role', 'Super Admin')->firstOrFail();
        $libraryPermId = DB::table('permissions')->where('slug', 'module.library')->value('id');
        $writePermId = DB::table('permissions')->where('slug', 'records.write')->value('id');

        $this->actingAs($superAdmin);

        // 1. Create custom role "Librarian" with only module.library (read-only)
        $this->post(route('platform.settings.roles.create'), [
            'name' => 'Librarian',
            'scope' => 'school',
            'description' => 'Manages library books and issues only',
            'permissions' => [$libraryPermId],
        ])->assertRedirect();

        $this->assertDatabaseHas('roles', ['name' => 'Librarian', 'slug' => 'librarian']);

        // 2. Assign custom role to a new team member
        $this->post(route('platform.team.save'), [
            'name' => 'Maya Librarian',
            'email' => 'maya.lib@school.edu',
            'role' => 'Librarian',
            'school_id' => $schoolId,
            'password' => 'SecretPass123!',
        ])->assertRedirect();

        $librarian = User::where('email', 'maya.lib@school.edu')->firstOrFail();

        // 3. Verify Librarian can ONLY access library module & library-issues suite
        $this->actingAs($librarian);
        $this->get(route('erp.index', 'library'))->assertOk()->assertDontSee('Add record');
        $this->get(route('suite.library-issues'))->assertOk();

        // Blocked from other modules, suite endpoints, platform pages, and write operations
        $this->get(route('erp.index', 'students'))->assertForbidden();
        $this->get(route('erp.index', 'fees'))->assertForbidden();
        $this->get(route('suite.canteen-pos'))->assertForbidden();
        $this->get(route('suite.hostel-allocations'))->assertForbidden();
        $this->get(route('suite.import-hub'))->assertForbidden();
        $this->get(route('platform.schools'))->assertForbidden();
        $this->get(route('platform.settings'))->assertForbidden();
        $this->post(route('erp.create', 'library'), ['name' => 'Book 1'])->assertForbidden();
        $this->post(route('suite.library-issues.store'), [])->assertForbidden();

        // 4. Grant records.write to Librarian and verify write access unlocks
        $this->actingAs($superAdmin);
        $librarianRoleId = DB::table('roles')->where('name', 'Librarian')->value('id');
        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $librarianRoleId,
            'permissions' => [$libraryPermId, $writePermId],
        ])->assertRedirect();

        $this->actingAs($librarian);
        $this->get(route('erp.index', 'library'))->assertOk()->assertSee('Add record');

        // 5. Core role cannot be deleted, custom role can be deleted
        $this->actingAs($superAdmin);
        $superRoleId = DB::table('roles')->where('slug', 'super-admin')->value('id');
        $this->delete(route('platform.settings.roles.delete', $superRoleId))->assertRedirect();
        $this->assertDatabaseHas('roles', ['id' => $superRoleId]);

        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $this->delete(route('platform.settings.roles.delete', $librarianRoleId), ['reassign_role_id' => $teacherRoleId])->assertRedirect();
        $this->assertDatabaseMissing('roles', ['id' => $librarianRoleId]);
    }

    public function test_school_admin_sees_school_workspace_dashboard(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Test Campus', 'city' => 'Delhi', 'email' => 'campus@test.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classId = DB::table('classes')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Class 10', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('students')->insert([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'ADM-101',
            'name' => 'Rohan Verma', 'guardian' => 'Suresh Verma', 'phone' => '9876543210',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('notices')->insert([
            'school_id' => $schoolId, 'name' => 'Annual Sports Day', 'body' => 'Scheduled next week.', 'day' => now()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('exams')->insert([
            'school_id' => $schoolId, 'class_id' => $classId, 'name' => 'Mid Term', 'day' => now()->addDays(5)->toDateString(), 'maximum' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        app(RolesAndPermissionsSeeder::class)->run(true);
        $schoolAdmin = User::where('role', 'School Admin')->firstOrFail();

        $this->actingAs($schoolAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('SCHOOL WORKSPACE')
            ->assertDontSee('Rohan Verma')
            ->assertSee('Student dates of birth are not recorded yet.')
            ->assertSee('Annual Sports Day')
            ->assertSee('Mid Term')
            ->assertSee('Financial Performance')
            ->assertSee('Live Protocol')
            ->assertSee('Quick Actions')
            ->assertSee('Official Notices')
            ->assertDontSee('Platform Hub');
    }

    public function test_school_isolation_and_module_overrides_are_strictly_enforced(): void
    {
        $schoolAId = DB::table('schools')->insertGetId([
            'name' => 'School A Academy',
            'city' => 'Delhi',
            'email' => 'a@school.edu',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        app(RolesAndPermissionsSeeder::class)->run(true);
        $schoolBId = DB::table('schools')->insertGetId([
            'name' => 'School B Academy',
            'city' => 'Mumbai',
            'email' => 'b@school.edu',
            'status' => 'Active',
            'module_overrides' => json_encode(['students' => true, 'classes' => true]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId(['school_id' => $schoolAId, 'name' => 'Class 1A', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now()]);
        $classB = DB::table('classes')->insertGetId(['school_id' => $schoolBId, 'name' => 'Class 1B', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now()]);

        DB::table('students')->insert([
            'school_id' => $schoolAId, 'class_id' => $classA, 'admission' => 'ADM-A1',
            'name' => 'Alice School A', 'guardian' => 'Parent A', 'phone' => '9999999991',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $studentB = DB::table('students')->insertGetId([
            'school_id' => $schoolBId, 'class_id' => $classB, 'admission' => 'ADM-B1',
            'name' => 'Bob School B', 'guardian' => 'Parent B', 'phone' => '9999999992',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $schoolAdminA = User::where('role', 'School Admin')->firstOrFail();
        $this->actingAs($schoolAdminA);

        // Sees School A student, never School B student
        $this->get(route('erp.index', 'students'))
            ->assertOk()
            ->assertSee('Alice School A')
            ->assertDontSee('Bob School B');

        // Cannot edit or delete School B's student
        $this->get(route('erp.index', ['module' => 'students', 'edit' => $studentB]))->assertForbidden();
        $this->delete(route('erp.delete', ['module' => 'students', 'id' => $studentB]))->assertForbidden();

        // Disable 'library' in School A module_overrides -> School Admin A is blocked from library
        DB::table('schools')->where('id', $schoolAId)->update([
            'module_overrides' => json_encode(['students' => true, 'library' => false]),
        ]);

        $this->get(route('erp.index', 'library'))->assertForbidden();
        $this->get(route('suite.library-issues'))->assertForbidden();
    }

    public function test_finance_and_fees_workspace_assign_and_collect_flow(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Fee School', 'city' => 'Pune', 'email' => 'fee@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classId = DB::table('classes')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Class 5', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $studentId = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'ADM-501',
            'name' => 'Kabir Yadav', 'guardian' => 'Ramesh Yadav', 'phone' => '9876500001',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        app(RolesAndPermissionsSeeder::class)->run(true);
        $accountant = User::where('role', 'Accountant')->firstOrFail();
        $teacher = User::where('role', 'Teacher')->firstOrFail();

        // Teacher cannot access Finance & Fees Workspace
        $this->actingAs($teacher)->get(route('suite.fees.workspace'))->assertForbidden();

        // Accountant can view Dashboard, Assign Fees, and Collect Fees
        $this->actingAs($accountant);
        $this->get(route('suite.fees.workspace'))->assertOk()->assertSee('Overall Collection Progress');

        $this->post(route('suite.fees.assign'), [
            'name' => 'Tuition Fee Q1',
            'amount' => 12000,
            'day' => now()->toDateString(),
            'class_id' => $classId,
        ])->assertRedirect();

        $feeId = DB::table('fees')->where('student_id', $studentId)->value('id');
        $this->assertNotNull($feeId);

        $this->get(route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $studentId]))
            ->assertOk()
            ->assertSee('Kabir Yadav')
            ->assertSee('Tuition Fee Q1');

        $this->post(route('suite.fees.collect'), [
            'student_id' => $studentId,
            'fee_ids' => [$feeId],
        ])->assertRedirect();

        $this->assertDatabaseHas('fees', ['id' => $feeId, 'status' => 'Paid']);

        // Student Profile renders all tabs for own school, blocks cross-school access
        $schoolAdmin = User::where('role', 'School Admin')->firstOrFail();
        $this->actingAs($schoolAdmin)
            ->get(route('suite.students.profile', $studentId))
            ->assertOk()
            ->assertSee('Kabir Yadav')
            ->assertSee('Academic Information')
            ->assertSee('Parent & Guardian Details');

        foreach (['fees', 'exams', 'attendance', 'health', 'library', 'hostel'] as $t) {
            $this->get(route('suite.students.profile', ['id' => $studentId, 'tab' => $t]))->assertOk();
        }

        $otherSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Other School', 'city' => 'Delhi', 'email' => 'other@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherClassId = DB::table('classes')->insertGetId([
            'school_id' => $otherSchoolId, 'name' => 'Class 9', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherStudentId = DB::table('students')->insertGetId([
            'school_id' => $otherSchoolId, 'class_id' => $otherClassId, 'admission' => 'ADM-999',
            'name' => 'Other Student', 'guardian' => 'Other Parent', 'phone' => '9999988888',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('suite.students.profile', $otherStudentId))->assertForbidden();
    }

    public function test_student_parent_only_sees_own_records_and_cannot_access_write_tabs(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Self Scope School', 'city' => 'Pune', 'email' => 'self@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classId = DB::table('classes')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Class 8', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $ownStudentId = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'ADM-101',
            'name' => 'Aarav Sharma', 'guardian' => 'Parent Sharma', 'phone' => '9876500101',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherStudentId = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $classId, 'admission' => 'ADM-102',
            'name' => 'Rohan Patel', 'guardian' => 'Parent Patel', 'phone' => '9876500102',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('fees')->insert([
            [
                'school_id' => $schoolId, 'student_id' => $ownStudentId, 'name' => 'Own Tuition Fee',
                'amount' => 15000, 'day' => now()->toDateString(), 'status' => 'Pending',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId, 'student_id' => $otherStudentId, 'name' => 'Other Tuition Fee',
                'amount' => 25000, 'day' => now()->toDateString(), 'status' => 'Pending',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        app(RolesAndPermissionsSeeder::class)->run(true);
        $studentUser = User::where('role', 'Student / Parent')->firstOrFail();
        $studentUser->update(['school_id' => $schoolId]);
        DB::table('student_user_links')->insert([
            'school_id' => $schoolId,
            'user_id' => $studentUser->id,
            'student_id' => $ownStudentId,
            'relationship' => 'student',
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($studentUser);

        $this->get(route('suite.fees.workspace'))
            ->assertOk()
            ->assertSee('Aarav Sharma')
            ->assertDontSee('Rohan Patel')
            ->assertDontSee('Collect Fees');

        $this->get(route('suite.fees.workspace', ['tab' => 'due']))
            ->assertOk()
            ->assertSee('Aarav Sharma')
            ->assertDontSee('Rohan Patel');

        $this->get(route('suite.fees.workspace', ['tab' => 'collect']))->assertForbidden();
        $this->get(route('suite.fees.workspace', ['tab' => 'assign']))->assertForbidden();

        $this->get(route('erp.index', 'fees'))
            ->assertOk()
            ->assertSee('Own Tuition Fee')
            ->assertDontSee('Other Tuition Fee');
    }
}

