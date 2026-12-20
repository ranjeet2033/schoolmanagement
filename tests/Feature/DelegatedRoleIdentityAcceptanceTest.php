<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DelegatedRoleIdentityAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_role_rename_cannot_escalate_and_delegated_manager_rules_and_owner_access(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Delegation Campus',
            'city' => 'Pune',
            'email' => 'delegation@school.edu',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(RolesAndPermissionsSeeder::class)->run(true);

        $superAdmin = User::where('email', 'superadmin@example.com')->firstOrFail();
        $libPermId = DB::table('permissions')->where('slug', 'module.library')->value('id');
        $feesPermId = DB::table('permissions')->where('slug', 'module.fees')->value('id');
        $teamPermId = DB::table('permissions')->where('slug', 'platform.team')->value('id');
        $settingsPermId = DB::table('permissions')->where('slug', 'platform.settings')->value('id');

        // 1. Custom role renamed to "Super Admin" / "Root" must NOT gain system privilege
        $this->actingAs($superAdmin)->post(route('platform.settings.roles.create'), [
            'name' => 'Library Clerk',
            'scope' => 'school',
            'description' => 'Read library only',
            'permissions' => [$libPermId],
        ])->assertRedirect();

        $clerkRole = DB::table('roles')->where('name', 'Library Clerk')->first();
        $this->assertNotNull($clerkRole);
        $this->assertFalse((bool) $clerkRole->is_system);

        $this->post(route('platform.team.save'), [
            'name' => 'Clerk User',
            'email' => 'clerk@school.edu',
            'role' => 'Library Clerk',
            'school_id' => $schoolId,
            'password' => 'Password@1234',
        ])->assertRedirect();

        $clerkUser = User::where('email', 'clerk@school.edu')->firstOrFail();
        $this->assertSame((int) $clerkRole->id, (int) $clerkUser->role_id);

        // Mutate the custom role's display name to "Root" (simulating rename attack)
        DB::table('roles')->where('id', $clerkRole->id)->update(['name' => 'Root']);
        $clerkUser->update(['role' => 'Root']);

        $this->assertFalse($clerkUser->fresh()->isSuperAdmin());
        $this->assertFalse($clerkUser->fresh()->hasPermission('platform.settings'));
        $this->actingAs($clerkUser->fresh())->get(route('platform.settings'))->assertForbidden();
        $this->actingAs($clerkUser->fresh())->get(route('erp.index', 'library'))->assertOk();

        // 2. Legacy alias resolution for legitimate Root / Platform Owner
        $legacyOwner = User::create([
            'name' => 'Legacy Root Owner',
            'email' => 'legacy.root@example.com',
            'role' => 'Root',
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);
        $this->assertTrue($legacyOwner->isSuperAdmin());

        // 3. Delegated manager (has platform.team, platform.settings, module.library — NOT module.fees)
        $this->actingAs($superAdmin)->post(route('platform.settings.roles.create'), [
            'name' => 'Campus Delegated Manager',
            'scope' => 'platform',
            'description' => 'Delegated manager for school roles',
            'permissions' => [$teamPermId, $settingsPermId, $libPermId],
        ])->assertRedirect();

        $delegatedRole = DB::table('roles')->where('name', 'Campus Delegated Manager')->first();
        $delegatedUser = User::create([
            'name' => 'Delegated Manager',
            'email' => 'delegated@example.com',
            'role' => 'Campus Delegated Manager',
            'role_id' => $delegatedRole->id,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);

        $this->actingAs($delegatedUser);

        // Delegated manager CAN create & assign an approved school-scoped role within their own permissions
        $this->post(route('platform.settings.roles.create'), [
            'name' => 'Assistant Librarian',
            'scope' => 'school',
            'description' => 'Approved school role',
            'permissions' => [$libPermId],
        ])->assertRedirect()->assertSessionHas('status');

        $assistantRoleId = DB::table('roles')->where('name', 'Assistant Librarian')->value('id');
        $this->assertNotNull($assistantRoleId);

        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $assistantRoleId,
            'permissions' => [$libPermId],
        ])->assertRedirect()->assertSessionHas('status');

        $this->post(route('platform.team.save'), [
            'name' => 'Sub Librarian',
            'email' => 'sub.lib@school.edu',
            'role' => 'Assistant Librarian',
            'school_id' => $schoolId,
            'password' => 'Password@1234',
        ])->assertRedirect()->assertSessionHas('status');

        // Delegated manager CANNOT escalate: platform role, reserved name, unheld permissions, or Super Admin user/role
        $this->post(route('platform.settings.roles.create'), [
            'name' => 'Rogue Platform Role',
            'scope' => 'platform',
            'permissions' => [$libPermId],
        ])->assertForbidden();

        $this->post(route('platform.settings.roles.create'), [
            'name' => 'Platform Owner',
            'scope' => 'school',
            'permissions' => [$libPermId],
        ])->assertSessionHasErrors('name');

        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $assistantRoleId,
            'permissions' => [$libPermId, $feesPermId], // module.fees not held by delegated manager
        ])->assertForbidden();

        $superAdminRoleId = DB::table('roles')->where('slug', 'super-admin')->value('id');
        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $superAdminRoleId,
            'permissions' => [$libPermId],
        ])->assertForbidden();

        $this->post(route('platform.team.save'), [
            'name' => 'Fake Super',
            'email' => 'fake.super@example.com',
            'role' => 'Super Admin',
            'password' => 'Password@1234',
        ])->assertForbidden();

        $this->put(route('platform.team.role', $superAdmin->id), [
            'role' => 'Assistant Librarian',
            'school_id' => $schoolId,
        ])->assertForbidden();

        // 4. Existing legitimate owner (Super Admin) access is preserved
        $this->actingAs($superAdmin);
        $this->post(route('platform.settings.roles.save'), [
            'role_id' => $assistantRoleId,
            'permissions' => [$libPermId, $feesPermId],
        ])->assertRedirect()->assertSessionHas('status');
    }
}
