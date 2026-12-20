<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchoolSuspensionLoginAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_suspension_blocks_existing_session_and_fresh_login_while_platform_operator_can_manage_and_reactivate(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Suspend Test School',
            'city' => 'Pune',
            'email' => 'suspend@school.edu',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(RolesAndPermissionsSeeder::class)->run(true);

        $superAdmin = User::where('email', 'superadmin@example.com')->firstOrFail();
        $schoolAdmin = User::where('email', 'schooladmin@example.com')->firstOrFail();
        $schoolAdmin->update(['school_id' => $schoolId]);

        // 1. Open school session before suspension works
        $this->post(route('login'), [
            'email' => $schoolAdmin->email,
            'password' => 'Password@1234',
        ])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('erp.index', 'students'))->assertOk();

        // 2. Platform operator suspends the school
        $this->actingAs($superAdmin)
            ->post(route('platform.schools.terminate', $schoolId))
            ->assertRedirect(route('platform.schools'));
        $this->assertDatabaseHas('schools', ['id' => $schoolId, 'status' => 'Suspended']);

        // 3. Previously open school session is invalidated on next authenticated request
        $this->actingAs($schoolAdmin)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 4. Fresh login and quick demo login are blocked while school is suspended
        $this->post(route('login'), [
            'email' => $schoolAdmin->email,
            'password' => 'Password@1234',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->app->instance('env', 'local');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->post(route('quick-login'), ['role' => 'School Admin'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // 5. Explicit demo accounts only: non-demo custom role cannot use quick-login
        $this->post(route('quick-login'), ['role' => 'Custom Librarian'])->assertNotFound();

        // 6. Platform operator can still view, edit, and reactivate the suspended school
        $this->actingAs($superAdmin)
            ->get(route('platform.schools'))
            ->assertOk()
            ->assertSee('Suspend Test School');

        $this->actingAs($superAdmin)
            ->get(route('platform.schools.edit', $schoolId))
            ->assertOk()
            ->assertSee('Suspend Test School');

        $this->actingAs($superAdmin)
            ->put(route('platform.schools.update', $schoolId), [
                'name' => 'Suspend Test School',
                'city' => 'Pune',
                'email' => 'suspend@school.edu',
                'status' => 'Active',
            ])->assertRedirect(route('platform.schools.edit', $schoolId));
        $this->assertDatabaseHas('schools', ['id' => $schoolId, 'status' => 'Active']);

        // 7. After reactivation, school user can log in again
        auth()->logout();
        $this->post(route('login'), [
            'email' => $schoolAdmin->email,
            'password' => 'Password@1234',
        ])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();

        // 8. Suspended user account on an active school is also blocked on login and active session
        $teacher = User::create([
            'name' => 'Suspended Teacher',
            'email' => 'suspended.teacher@example.com',
            'role' => 'Teacher',
            'school_id' => $schoolId,
            'status' => 'Suspended',
            'password' => Hash::make('Password@1234'),
        ]);

        auth()->logout();
        $this->post(route('login'), [
            'email' => $teacher->email,
            'password' => 'Password@1234',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
