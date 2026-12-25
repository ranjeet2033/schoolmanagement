<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoomBookingsModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $roomA;
    private int $roomB;
    private User $schoolAdminA;
    private User $readOnlyUserA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Northridge School',
            'city' => 'Pune',
            'email' => 'northridge@rb.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Southgate School',
            'city' => 'Mumbai',
            'email' => 'southgate@rb.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->roomA = DB::table('rooms')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Seminar Hall A',
            'room_type' => 'Auditorium',
            'capacity' => 100,
            'floor' => '1st',
            'status' => 'Available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->roomB = DB::table('rooms')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Southgate Hall',
            'room_type' => 'Hall',
            'capacity' => 80,
            'floor' => 'Ground',
            'status' => 'Available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $this->schoolAdminA = User::create([
            'name' => 'Northridge Admin',
            'email' => 'admin@northridge.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        $readOnlyRoleId = DB::table('roles')->insertGetId([
            'name' => 'Room Viewer',
            'slug' => 'room-viewer',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permId = DB::table('permissions')->where('slug', 'module.rooms')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $readOnlyRoleId, 'permission_id' => $permId]);

        $this->readOnlyUserA = User::create([
            'name' => 'Room Viewer',
            'email' => 'viewer@northridge.test',
            'password' => Hash::make('password'),
            'role' => 'Room Viewer',
            'role_id' => $readOnlyRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_room_bookings_reject_cancel_filter_csv_and_delete(): void
    {
        $pendingId = DB::table('room_bookings')->insertGetId([
            'room_id' => $this->roomA,
            'requested_by' => 'Prof. Iyer',
            'purpose' => 'Science Quiz',
            'booking_date' => now()->toDateString(),
            'time_slot' => '09:00 - 10:00',
            'booking_type' => 'Booking',
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $approvedId = DB::table('room_bookings')->insertGetId([
            'room_id' => $this->roomA,
            'requested_by' => 'Prof. Nair',
            'purpose' => 'Debate Club',
            'booking_date' => now()->toDateString(),
            'time_slot' => '11:00 - 12:00',
            'booking_type' => 'Booking',
            'status' => 'Approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Reject pending -> Rejected
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.room-bookings.reject', $pendingId))
            ->assertRedirect();
        $this->assertSame('Rejected', DB::table('room_bookings')->where('id', $pendingId)->value('status'));

        // Cancel approved -> Cancelled
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.room-bookings.reject', $approvedId))
            ->assertRedirect();
        $this->assertSame('Cancelled', DB::table('room_bookings')->where('id', $approvedId)->value('status'));

        // Filter & CSV
        $this->actingAs($this->schoolAdminA)
            ->get(route('suite.room-bookings', ['status' => 'Rejected', 'q' => 'Quiz']))
            ->assertOk()
            ->assertSee('Science Quiz')
            ->assertDontSee('Debate Club');

        $csv = $this->actingAs($this->schoolAdminA)
            ->get(route('suite.room-bookings', ['export' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('Science Quiz', $csv->streamedContent());

        // Delete
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.room-bookings.destroy', $pendingId))
            ->assertRedirect();
        $this->assertDatabaseMissing('room_bookings', ['id' => $pendingId]);
    }

    public function test_readonly_and_cross_school_isolation(): void
    {
        $bookingB = DB::table('room_bookings')->insertGetId([
            'room_id' => $this->roomB,
            'requested_by' => 'Southgate Staff',
            'purpose' => 'Assembly',
            'booking_date' => now()->toDateString(),
            'time_slot' => '10:00 - 11:00',
            'booking_type' => 'Booking',
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->readOnlyUserA)
            ->get(route('suite.room-bookings'))
            ->assertOk()
            ->assertSee('Seminar Hall A')
            ->assertDontSee('Submit Request')
            ->assertDontSee('Southgate Hall');

        $this->actingAs($this->readOnlyUserA)
            ->post(route('suite.room-bookings.store'), [
                'room_id' => $this->roomA,
                'requested_by' => 'Viewer',
                'purpose' => 'Blocked',
                'booking_date' => now()->toDateString(),
                'time_slot' => '10:00 - 11:00',
                'booking_type' => 'Booking',
            ])
            ->assertForbidden();

        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.room-bookings.reject', $bookingB))
            ->assertForbidden();
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.room-bookings.destroy', $bookingB))
            ->assertForbidden();
    }
}
