<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchoolAssignmentAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_assignment_validation_shared_context_team_review_and_impersonation(): void
    {
        app(RolesAndPermissionsSeeder::class)->run(true);

        $schoolA = DB::table('schools')->insertGetId([
            'name' => 'School Alpha', 'city' => 'Pune', 'email' => 'alpha@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $schoolB = DB::table('schools')->insertGetId([
            'name' => 'School Beta', 'city' => 'Mumbai', 'email' => 'beta@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $bookA = DB::table('library')->insertGetId([
            'school_id' => $schoolA, 'name' => 'Alpha Physics', 'author' => 'Dr. Alpha', 'copies' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $bookB = DB::table('library')->insertGetId([
            'school_id' => $schoolB, 'name' => 'Beta Chemistry', 'author' => 'Dr. Beta', 'copies' => 7,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $superAdmin = User::where('role', 'Super Admin')->firstOrFail();
        $libPermId = DB::table('permissions')->where('slug', 'module.library')->value('id');

        // 1. Create custom school-scoped role "Librarian"
        $this->actingAs($superAdmin)->post(route('platform.settings.roles.create'), [
            'name' => 'Librarian',
            'scope' => 'school',
            'description' => 'Manages school library books only',
            'permissions' => [$libPermId],
        ])->assertRedirect();

        // 2. Role-scope validation on Team create: school role without school_id must fail
        $this->post(route('platform.team.save'), [
            'name' => 'No School Librarian',
            'email' => 'noschool.lib@example.com',
            'role' => 'Librarian',
            'school_id' => '',
            'password' => 'Password@1234',
        ])->assertSessionHasErrors('school_id');

        // Creating Librarian WITH school_id succeeds
        $this->post(route('platform.team.save'), [
            'name' => 'Alpha Librarian',
            'email' => 'alpha.lib@example.com',
            'role' => 'Librarian',
            'school_id' => $schoolA,
            'password' => 'Password@1234',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $assignedLibrarian = User::where('email', 'alpha.lib@example.com')->firstOrFail();
        $this->assertSame($schoolA, (int) $assignedLibrarian->school_id);

        // 3. Existing incomplete account (school-scoped Librarian without school_id) appears in Team review
        $unassignedLibrarian = User::create([
            'name' => 'Unassigned Librarian',
            'email' => 'unassigned.lib@example.com',
            'role' => 'Librarian',
            'school_id' => null,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('platform.team'))
            ->assertOk()
            ->assertSee('NEEDS SCHOOL ASSIGNMENT')
            ->assertSee('Unassigned Librarian')
            ->assertSee('School Alpha');

        // 4. Unassigned Librarian is blocked by shared SchoolContext (403)
        $this->actingAs($unassignedLibrarian)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($unassignedLibrarian)->get(route('erp.index', 'library'))->assertForbidden();
        $this->actingAs($unassignedLibrarian)->get(route('suite.navigator'))->assertForbidden();

        // 5. Assigned Librarian sees ONLY School Alpha's rows (and cannot edit School Beta's row)
        $this->actingAs($assignedLibrarian)
            ->get(route('erp.index', 'library'))
            ->assertOk()
            ->assertSee('Alpha Physics')
            ->assertDontSee('Beta Chemistry');
        $this->actingAs($assignedLibrarian)
            ->get(route('erp.index', ['module' => 'library', 'edit' => $bookB]))
            ->assertForbidden();

        // 6. Platform user preserves full oversight (sees both schools' rows)
        $this->actingAs($superAdmin)
            ->get(route('erp.index', 'library'))
            ->assertOk()
            ->assertSee('Alpha Physics')
            ->assertSee('Beta Chemistry');

        // 7. Impersonation scopes platform user to School Beta only, then exit restores oversight
        $this->actingAs($superAdmin)
            ->post(route('platform.schools.impersonate', $schoolB))
            ->assertRedirect(route('platform.schools.analytics', $schoolB));

        $this->get(route('erp.index', 'library'))
            ->assertOk()
            ->assertSee('Beta Chemistry')
            ->assertDontSee('Alpha Physics');

        $this->post(route('platform.impersonate.exit'))->assertRedirect(route('platform.schools'));

        $this->get(route('erp.index', 'library'))
            ->assertOk()
            ->assertSee('Alpha Physics')
            ->assertSee('Beta Chemistry');

        // 8. Team edit validates school_id for school-scoped roles and allows assigning incomplete user
        $this->put(route('platform.team.role', $unassignedLibrarian->id), [
            'role' => 'Librarian',
            'school_id' => '',
        ])->assertSessionHasErrors('school_id');

        $this->put(route('platform.team.role', $unassignedLibrarian->id), [
            'role' => 'Librarian',
            'school_id' => $schoolB,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($unassignedLibrarian->fresh())
            ->get(route('erp.index', 'library'))
            ->assertOk()
            ->assertSee('Beta Chemistry')
            ->assertDontSee('Alpha Physics');
    }
}
