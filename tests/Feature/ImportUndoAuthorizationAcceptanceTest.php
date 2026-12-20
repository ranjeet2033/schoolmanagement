<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportUndoAuthorizationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $alphaActiveId;
    private int $alphaDeletedId;
    private int $betaDeletedId;
    private int $batchAClassId;
    private int $batchBClassId;
    private int $batchAStaffId;
    private int $historyId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy', 'city' => 'Delhi', 'email' => 'alpha@edu.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Public School', 'city' => 'Pune', 'email' => 'beta@edu.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Class 1', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 1', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->alphaActiveId = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $classA, 'name' => 'Alpha Active Student',
            'admission' => 'ALP-ACT-1', 'guardian' => 'Parent A', 'phone' => '9000000001',
            'status' => 'Graduated', 'deleted_at' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->alphaDeletedId = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $classA, 'name' => 'Alpha Deleted Student',
            'admission' => 'ALP-DEL-1', 'guardian' => 'Parent A2', 'phone' => '9000000002',
            'status' => 'Inactive', 'deleted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->betaDeletedId = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $classB, 'name' => 'Beta Deleted Student',
            'admission' => 'BET-DEL-1', 'guardian' => 'Parent B', 'phone' => '9000000003',
            'status' => 'Inactive', 'deleted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $batchAClassRow = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Batch Alpha Class', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $batchBClassRow = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Batch Beta Class', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $batchAStaffRow = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Batch Alpha Staff', 'email' => 'batchstaff@alpha.test',
            'position' => 'Clerk', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->batchAClassId = DB::table('import_batches')->insertGetId([
            'school_id' => $this->schoolA, 'module' => 'classes', 'file_name' => 'a-classes.csv',
            'rows_count' => 1, 'inserted_ids' => json_encode([$batchAClassRow]), 'created_by' => 'Seeder',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->batchBClassId = DB::table('import_batches')->insertGetId([
            'school_id' => $this->schoolB, 'module' => 'classes', 'file_name' => 'b-classes.csv',
            'rows_count' => 1, 'inserted_ids' => json_encode([$batchBClassRow]), 'created_by' => 'Seeder',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->batchAStaffId = DB::table('import_batches')->insertGetId([
            'school_id' => $this->schoolA, 'module' => 'staff', 'file_name' => 'a-staff.csv',
            'rows_count' => 1, 'inserted_ids' => json_encode([$batchAStaffRow]), 'created_by' => 'Seeder',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('platform_settings')->updateOrInsert(
            ['key' => 'platform_name'],
            ['value' => 'New ERP Name', 'updated_at' => now()]
        );
        $this->historyId = DB::table('settings_history')->insertGetId([
            'setting_key' => 'platform_name', 'old_value' => 'Old ERP Name', 'new_value' => 'New ERP Name',
            'changed_by' => 'Owner', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_import_and_undo_are_scoped_to_own_school_and_permitted_modules(): void
    {
        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $teacher = User::create([
            'name' => 'Teacher A',
            'email' => 'teacher-a@alpha.test',
            'password' => Hash::make('password123'),
            'role' => 'Teacher',
            'role_id' => $teacherRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        $this->actingAs($teacher);

        $this->get(route('suite.import-hub'))
            ->assertOk()
            ->assertSee('Alpha Academy')
            ->assertDontSee('Beta Public School')
            ->assertSee('value="classes"', false)
            ->assertSee('value="students"', false)
            ->assertDontSee('value="staff"', false)
            ->assertSee("<td>#{$this->batchAClassId}</td>", false)
            ->assertDontSee("<td>#{$this->batchBClassId}</td>", false)
            ->assertDontSee("<td>#{$this->batchAStaffId}</td>", false);

        // Allowed preview & execute on School A classes
        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolA,
            'module' => 'classes',
            'csv_data' => "name,year\nTeacher Class 2,2026-27",
        ])->assertOk()->assertSee('Dry Run Preview');

        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolA,
            'module' => 'classes',
            'csv_data' => "name,year\nTeacher Class 2,2026-27",
        ])->assertRedirect();
        $this->assertDatabaseHas('classes', ['school_id' => $this->schoolA, 'name' => 'Teacher Class 2']);

        // Denied: staff module in own school
        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolA,
            'module' => 'staff',
            'csv_data' => "name,email,position\nRogue Staff,rogue@alpha.test,Clerk",
        ])->assertForbidden();
        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolA,
            'module' => 'staff',
            'csv_data' => "name,email,position\nRogue Staff,rogue@alpha.test,Clerk",
        ])->assertForbidden();
        $this->post(route('suite.import-hub.undo', $this->batchAStaffId))->assertForbidden();
        $this->assertDatabaseMissing('staff', ['email' => 'rogue@alpha.test']);
        $this->assertDatabaseHas('staff', ['school_id' => $this->schoolA, 'name' => 'Batch Alpha Staff']);

        // Denied: School B classes
        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolB,
            'module' => 'classes',
            'csv_data' => "name,year\nCross School Class,2026-27",
        ])->assertForbidden();
        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolB,
            'module' => 'classes',
            'csv_data' => "name,year\nCross School Class,2026-27",
        ])->assertForbidden();
        $this->post(route('suite.import-hub.undo', $this->batchBClassId))->assertForbidden();
        $this->assertDatabaseMissing('classes', ['school_id' => $this->schoolB, 'name' => 'Cross School Class']);
        $this->assertDatabaseHas('classes', ['school_id' => $this->schoolB, 'name' => 'Batch Beta Class']);

        // Undo Center: only School A deleted student visible; no settings rollback; active/cross-school restore blocked
        $this->get(route('suite.undo-center'))
            ->assertOk()
            ->assertSee('Alpha Deleted Student')
            ->assertDontSee('Beta Deleted Student')
            ->assertDontSee('Settings Change History');

        $this->post(route('suite.undo-center.setting', $this->historyId))->assertForbidden();
        $this->assertDatabaseHas('platform_settings', ['key' => 'platform_name', 'value' => 'New ERP Name']);

        $this->post(route('suite.undo-center.restore-student', $this->betaDeletedId))->assertForbidden();
        $this->assertNotNull(DB::table('students')->where('id', $this->betaDeletedId)->value('deleted_at'));

        // Active student cannot be modified by restore
        $this->post(route('suite.undo-center.restore-student', $this->alphaActiveId))->assertNotFound();
        $this->assertDatabaseHas('students', ['id' => $this->alphaActiveId, 'status' => 'Graduated', 'deleted_at' => null]);

        // Permitted deleted student in School A can be restored
        $this->post(route('suite.undo-center.restore-student', $this->alphaDeletedId))->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $this->alphaDeletedId, 'status' => 'Enrolled', 'deleted_at' => null]);
    }

    public function test_accountant_is_denied_import_hub_and_undo_center_and_ui_hides_links(): void
    {
        $accountantRoleId = DB::table('roles')->where('slug', 'accountant')->value('id');
        $accountant = User::create([
            'name' => 'Accountant A',
            'email' => 'accountant-a@alpha.test',
            'password' => Hash::make('password123'),
            'role' => 'Accountant',
            'role_id' => $accountantRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        $this->actingAs($accountant);

        $this->get(route('suite.navigator'))
            ->assertOk()
            ->assertDontSee(route('suite.import-hub'))
            ->assertDontSee(route('suite.undo-center'));

        $this->get(route('suite.import-hub'))->assertForbidden();
        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolA, 'module' => 'students', 'csv_data' => "name\nAcc Student",
        ])->assertForbidden();
        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolA, 'module' => 'students', 'csv_data' => "name\nAcc Student",
        ])->assertForbidden();
        $this->post(route('suite.import-hub.undo', $this->batchAClassId))->assertForbidden();

        $this->get(route('suite.undo-center'))->assertForbidden();
        $this->post(route('suite.undo-center.setting', $this->historyId))->assertForbidden();
        $this->post(route('suite.undo-center.restore-student', $this->alphaDeletedId))->assertForbidden();

        $this->assertDatabaseMissing('students', ['name' => 'Acc Student']);
        $this->assertDatabaseHas('classes', ['school_id' => $this->schoolA, 'name' => 'Batch Alpha Class']);
        $this->assertDatabaseHas('platform_settings', ['key' => 'platform_name', 'value' => 'New ERP Name']);
    }

    public function test_custom_staff_writer_can_only_import_and_undo_staff_in_own_school(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'HR Importer',
            'slug' => 'hr-importer',
            'scope' => 'school',
            'is_system' => false,
            'description' => 'Staff import only',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $permIds = DB::table('permissions')->whereIn('slug', ['records.write', 'module.staff'])->pluck('id');
        foreach ($permIds as $pid) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId, 'permission_id' => $pid,
            ]);
        }

        $writer = User::create([
            'name' => 'HR Writer A',
            'email' => 'hr-writer@alpha.test',
            'password' => Hash::make('password123'),
            'role' => 'HR Importer',
            'role_id' => $roleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        $this->actingAs($writer);

        $this->get(route('suite.import-hub'))
            ->assertOk()
            ->assertSee('value="staff"', false)
            ->assertDontSee('value="students"', false)
            ->assertDontSee('value="classes"', false)
            ->assertSee("<td>#{$this->batchAStaffId}</td>", false)
            ->assertDontSee("<td>#{$this->batchAClassId}</td>", false);

        // Allowed: School A staff dry-run, run, and undo
        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolA, 'module' => 'staff', 'csv_data' => "name,email,position\nNew HR,newhr@alpha.test,HR",
        ])->assertOk()->assertSee('Dry Run Preview');

        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolA, 'module' => 'staff', 'csv_data' => "name,email,position\nNew HR,newhr@alpha.test,HR",
        ])->assertRedirect();
        $this->assertDatabaseHas('staff', ['school_id' => $this->schoolA, 'email' => 'newhr@alpha.test']);

        $newBatchId = DB::table('import_batches')->where('school_id', $this->schoolA)->where('module', 'staff')->max('id');
        $this->post(route('suite.import-hub.undo', $newBatchId))->assertRedirect();
        $this->assertDatabaseMissing('staff', ['school_id' => $this->schoolA, 'email' => 'newhr@alpha.test']);

        // Denied: School A students/classes & Undo Center
        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolA, 'module' => 'students', 'csv_data' => "name\nDenied Kid",
        ])->assertForbidden();
        $this->post(route('suite.import-hub.undo', $this->batchAClassId))->assertForbidden();
        $this->get(route('suite.undo-center'))->assertForbidden();
        $this->post(route('suite.undo-center.restore-student', $this->alphaDeletedId))->assertForbidden();
        $this->post(route('suite.undo-center.setting', $this->historyId))->assertForbidden();
    }

    public function test_authorized_platform_operator_can_rollback_settings_but_not_while_impersonating(): void
    {
        $platformRoleId = DB::table('roles')->insertGetId([
            'name' => 'Settings Operator',
            'slug' => 'settings-operator',
            'scope' => 'platform',
            'is_system' => false,
            'description' => 'Platform settings operator',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permId = DB::table('permissions')->where('slug', 'platform.settings')->value('id');
        DB::table('role_permissions')->insert([
            'role_id' => $platformRoleId, 'permission_id' => $permId,
        ]);

        $operator = User::create([
            'name' => 'Platform Ops',
            'email' => 'ops@platform.test',
            'password' => Hash::make('password123'),
            'role' => 'Settings Operator',
            'role_id' => $platformRoleId,
            'school_id' => null,
            'status' => 'Active',
        ]);

        $this->actingAs($operator);

        // Impersonating a school blocks platform settings rollback
        session(['impersonating_school_id' => $this->schoolA]);
        $this->post(route('suite.undo-center.setting', $this->historyId))->assertForbidden();
        $this->assertDatabaseHas('platform_settings', ['key' => 'platform_name', 'value' => 'New ERP Name']);

        // Exit impersonation: settings rollback works; student restore still denied
        session()->forget('impersonating_school_id');
        $this->get(route('suite.undo-center'))
            ->assertOk()
            ->assertSee('Settings Change History')
            ->assertDontSee('Student Recycle Bin');

        $this->post(route('suite.undo-center.restore-student', $this->alphaDeletedId))->assertForbidden();
        $this->assertNotNull(DB::table('students')->where('id', $this->alphaDeletedId)->value('deleted_at'));

        $this->post(route('suite.undo-center.setting', $this->historyId))->assertRedirect();
        $this->assertDatabaseHas('platform_settings', ['key' => 'platform_name', 'value' => 'Old ERP Name']);
        $this->assertNotNull(DB::table('settings_history')->where('id', $this->historyId)->value('reverted_at'));
    }
}
