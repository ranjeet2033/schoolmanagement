<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReunionsModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $eventA;
    private int $eventB;
    private User $schoolAdminA;
    private User $readOnlyUserA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Heritage High',
            'city' => 'Pune',
            'email' => 'heritage@reunion.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Crescent Academy',
            'city' => 'Delhi',
            'email' => 'crescent@reunion.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->eventA = DB::table('reunion_events')->insertGetId([
            'school_id' => $this->schoolA,
            'title' => 'Golden Batch 2001',
            'slug' => 'golden-batch-2001-101',
            'event_date' => now()->addDays(15)->toDateString(),
            'venue' => 'Main Lawn',
            'capacity' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->eventB = DB::table('reunion_events')->insertGetId([
            'school_id' => $this->schoolB,
            'title' => 'Crescent Gala',
            'slug' => 'crescent-gala-202',
            'event_date' => now()->addDays(20)->toDateString(),
            'venue' => 'Auditorium',
            'capacity' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $this->schoolAdminA = User::create([
            'name' => 'Heritage Admin',
            'email' => 'admin@heritage.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        $readOnlyRoleId = DB::table('roles')->insertGetId([
            'name' => 'Alumni Viewer',
            'slug' => 'alumni-viewer',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permId = DB::table('permissions')->where('slug', 'module.alumni')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $readOnlyRoleId, 'permission_id' => $permId]);

        $this->readOnlyUserA = User::create([
            'name' => 'Alumni Viewer',
            'email' => 'viewer@heritage.test',
            'password' => Hash::make('password'),
            'role' => 'Alumni Viewer',
            'role_id' => $readOnlyRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_reunion_promote_filter_csv_and_delete_workflows(): void
    {
        $confirmedId = DB::table('reunion_rsvps')->insertGetId([
            'reunion_event_id' => $this->eventA,
            'name' => 'Ananya Rao',
            'email' => 'ananya@alumni.test',
            'graduation_year' => '2001',
            'status' => 'Confirmed',
            'pass_code' => 'PASS-1001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $waitlistId = DB::table('reunion_rsvps')->insertGetId([
            'reunion_event_id' => $this->eventA,
            'name' => 'Vikram Joshi',
            'email' => 'vikram@alumni.test',
            'graduation_year' => '2001',
            'status' => 'Waitlist',
            'pass_code' => 'PASS-1002',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // At capacity=1, promoting waitlist fails with error
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.reunions.promote', $waitlistId))
            ->assertSessionHasErrors('reunion');
        $this->assertSame('Waitlist', DB::table('reunion_rsvps')->where('id', $waitlistId)->value('status'));

        // Delete confirmed RSVP -> slot opens -> promote succeeds
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.reunions.rsvp.destroy', $confirmedId))
            ->assertRedirect();
        $this->assertDatabaseMissing('reunion_rsvps', ['id' => $confirmedId]);

        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.reunions.promote', $waitlistId))
            ->assertSessionHasNoErrors();
        $this->assertSame('Confirmed', DB::table('reunion_rsvps')->where('id', $waitlistId)->value('status'));

        // Filter & CSV
        $this->actingAs($this->schoolAdminA)
            ->get(route('suite.reunions', ['status' => 'Confirmed', 'q' => 'PASS-1002']))
            ->assertOk()
            ->assertSee('Vikram Joshi');

        $csv = $this->actingAs($this->schoolAdminA)
            ->get(route('suite.reunions', ['export' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('Vikram Joshi', $csv->streamedContent());

        // Delete event cascades RSVPs
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.reunions.destroy', $this->eventA))
            ->assertRedirect();
        $this->assertDatabaseMissing('reunion_events', ['id' => $this->eventA]);
        $this->assertDatabaseMissing('reunion_rsvps', ['id' => $waitlistId]);
    }

    public function test_readonly_and_cross_school_isolation(): void
    {
        $rsvpB = DB::table('reunion_rsvps')->insertGetId([
            'reunion_event_id' => $this->eventB,
            'name' => 'Crescent Alum',
            'email' => 'alum@crescent.test',
            'graduation_year' => '2010',
            'status' => 'Waitlist',
            'pass_code' => 'PASS-9999',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->readOnlyUserA)
            ->get(route('suite.reunions'))
            ->assertOk()
            ->assertSee('Golden Batch 2001')
            ->assertDontSee('Create Event')
            ->assertDontSee('Crescent Gala');

        $this->actingAs($this->readOnlyUserA)
            ->post(route('suite.reunions.store'), [
                'school_id' => $this->schoolA,
                'title' => 'Blocked Meet',
                'event_date' => now()->addDays(10)->toDateString(),
                'venue' => 'Hall',
                'capacity' => 20,
            ])
            ->assertForbidden();

        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.reunions.promote', $rsvpB))
            ->assertForbidden();
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.reunions.destroy', $this->eventB))
            ->assertForbidden();
    }
}
