<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleSettingsAndSetupAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_setup_idempotent_grants_owner_readonly_transaction_sync_and_inuse_delete(): void
    {
        // 1. Fresh disposable DB: default seed initializes production role catalog only (0 demo users)
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertDatabaseCount('roles', 6);
        $this->assertSame(0, User::count());

        // Opt-in demo users creates the 6 demo accounts
        app(RolesAndPermissionsSeeder::class)->seedDemoUsers();
        $this->assertSame(6, User::count());

        $superAdmin = User::where('email', 'superadmin@example.com')->firstOrFail();
        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $superAdminRoleId = DB::table('roles')->where('slug', 'super-admin')->value('id');
        $studentsPermId = DB::table('permissions')->where('slug', 'module.students')->value('id');
        $feesPermId = DB::table('permissions')->where('slug', 'module.fees')->value('id');

        // 2. Customize Teacher grants, then run a second seed -> customized grants are preserved
        $this->actingAs($superAdmin)->post(route('platform.settings.roles.save'), [
            'role_id' => $teacherRoleId,
            'permissions' => [$studentsPermId, $feesPermId],
        ])->assertRedirect()->assertSessionHas('status');

        $this->seed(RolesAndPermissionsSeeder::class);

        $teacherGrantIds = DB::table('role_permissions')
            ->where('role_id', $teacherRoleId)
            ->pluck('permission_id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();
        $expected = collect([(int) $studentsPermId, (int) $feesPermId])->sort()->values()->all();
        $this->assertSame($expected, $teacherGrantIds);

        // 3. Owner (Super Admin) settings are read-only in UI and server-side
        $this->get(route('platform.settings', ['section' => 'roles']))
            ->assertOk()
            ->assertSee('READ-ONLY')
            ->assertDontSee('Save Super Admin Permissions');

        $ownerCountBefore = DB::table('role_permissions')->where('role_id', $superAdminRoleId)->count();
        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $superAdminRoleId,
            'permissions' => [$studentsPermId],
        ])->assertForbidden();
        $this->assertSame($ownerCountBefore, DB::table('role_permissions')->where('role_id', $superAdminRoleId)->count());

        // 4. Empty selection clears grants cleanly inside transaction
        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $teacherRoleId,
            'permissions' => [],
        ])->assertRedirect()->assertSessionHas('status');
        $this->assertSame(0, DB::table('role_permissions')->where('role_id', $teacherRoleId)->count());

        // 5. Failed save rolls back transaction and preserves existing grants
        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $teacherRoleId,
            'permissions' => [$studentsPermId],
        ])->assertRedirect();

        // Validation failure preserves existing grant
        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $teacherRoleId,
            'permissions' => [999999],
        ])->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $teacherRoleId,
            'permission_id' => $studentsPermId,
        ]);

        // Mid-transaction DB failure rolls back delete and preserves existing grant
        $shouldFail = true;
        DB::listen(function ($query) use (&$shouldFail) {
            if ($shouldFail && str_contains(strtolower($query->sql), 'insert into') && str_contains(strtolower($query->sql), 'role_permissions')) {
                $shouldFail = false;
                throw new \RuntimeException('Simulated DB insert failure');
            }
        });

        try {
            $this->withoutExceptionHandling()->post(route('platform.settings.roles.save'), [
                'role_id' => $teacherRoleId,
                'permissions' => [$feesPermId],
            ]);
            $this->fail('Expected simulated DB exception');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated DB insert failure', $e->getMessage());
        } finally {
            $this->withExceptionHandling();
        }

        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $teacherRoleId,
            'permission_id' => $studentsPermId,
        ]);
        $this->assertDatabaseMissing('role_permissions', [
            'role_id' => $teacherRoleId,
            'permission_id' => $feesPermId,
        ]);

        // 6. Assigned custom role deletion requires reassignment and migrates users atomically
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Setup School', 'city' => 'Pune', 'email' => 'setup@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post(route('platform.settings.roles.create'), [
            'name' => 'Lab Assistant',
            'scope' => 'school',
            'permissions' => [$studentsPermId],
        ])->assertRedirect();

        $labRoleId = DB::table('roles')->where('name', 'Lab Assistant')->value('id');
        $labUser = User::create([
            'name' => 'Lab Staff',
            'email' => 'lab.staff@school.edu',
            'role' => 'Lab Assistant',
            'role_id' => $labRoleId,
            'school_id' => $schoolId,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);

        // Delete without reassignment fails and keeps role + user
        $this->delete(route('platform.settings.roles.delete', $labRoleId))
            ->assertRedirect()
            ->assertSessionHasErrors('roles');
        $this->assertDatabaseHas('roles', ['id' => $labRoleId]);

        // Delete WITH reassignment deletes role and updates user's role_id & role
        $this->delete(route('platform.settings.roles.delete', $labRoleId), [
            'reassign_role_id' => $teacherRoleId,
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseMissing('roles', ['id' => $labRoleId]);
        $labUser->refresh();
        $this->assertSame((int) $teacherRoleId, (int) $labUser->role_id);
        $this->assertSame('Teacher', $labUser->role);
    }
}
