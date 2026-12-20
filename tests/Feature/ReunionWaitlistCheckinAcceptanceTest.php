<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReunionWaitlistCheckinAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolId;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy', 'city' => 'Delhi', 'email' => 'alpha@reunion.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $this->admin = User::create([
            'name' => 'Admin Alpha', 'email' => 'admin@reunion.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolId, 'status' => 'Active',
        ]);
    }

    public function test_capacity_one_checked_in_counts_as_occupied_waitlists_second_and_blocks_waitlist_checkin(): void
    {
        $slug = 'silver-jubilee-101';
        $eventId = DB::table('reunion_events')->insertGetId([
            'school_id' => $this->schoolId,
            'title' => 'Silver Jubilee',
            'slug' => $slug,
            'event_date' => now()->addMonth()->toDateString(),
            'venue' => 'Main Hall',
            'capacity' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. First attendee RSVPs -> Confirmed
        $this->post(route('public.rsvp.submit', $slug), [
            'name' => 'Alumnus One',
            'email' => 'one@alumni.test',
            'graduation_year' => '2015',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $rsvp1 = DB::table('reunion_rsvps')->where('reunion_event_id', $eventId)->where('email', 'one@alumni.test')->first();
        $this->assertNotNull($rsvp1);
        $this->assertSame('Confirmed', $rsvp1->status);

        // Repeat submission by same email keeps single record and original pass_code
        $this->post(route('public.rsvp.submit', $slug), [
            'name' => 'Alumnus One',
            'email' => 'ONE@alumni.test',
            'graduation_year' => '2015',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('reunion_rsvps')->where('reunion_event_id', $eventId)->count());

        // 2. First attendee checks in -> Checked In
        $this->actingAs($this->admin);
        $this->post(route('suite.reunions.checkin', $rsvp1->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('Checked In', DB::table('reunion_rsvps')->where('id', $rsvp1->id)->value('status'));

        // Repeat check-in is idempotent and does not duplicate audit logs
        $auditCountAfterFirstCheckin = DB::table('erp_activity')->where('school_id', $this->schoolId)->count();
        $this->post(route('suite.reunions.checkin', $rsvp1->id))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($auditCountAfterFirstCheckin, DB::table('erp_activity')->where('school_id', $this->schoolId)->count());

        // 3. Second attendee RSVPs AFTER first attendee checked in -> must be Waitlist (Checked In occupies the 1 seat!)
        $this->post(route('public.rsvp.submit', $slug), [
            'name' => 'Alumnus Two',
            'email' => 'two@alumni.test',
            'graduation_year' => '2016',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $rsvp2 = DB::table('reunion_rsvps')->where('reunion_event_id', $eventId)->where('email', 'two@alumni.test')->first();
        $this->assertNotNull($rsvp2);
        $this->assertSame('Waitlist', $rsvp2->status);

        // 4. Attempting to check in waitlisted RSVP fails and keeps status Waitlist
        $this->post(route('suite.reunions.checkin', $rsvp2->id))
            ->assertRedirect()
            ->assertSessionHasErrors('reunion');
        $this->assertSame('Waitlist', DB::table('reunion_rsvps')->where('id', $rsvp2->id)->value('status'));

        $this->get(route('suite.reunions'))
            ->assertOk()
            ->assertSee('Waitlisted');
    }
}
