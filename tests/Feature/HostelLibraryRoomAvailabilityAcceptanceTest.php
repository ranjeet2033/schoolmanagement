<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HostelLibraryRoomAvailabilityAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolId;
    private int $student1;
    private int $student2;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy', 'city' => 'Delhi', 'email' => 'alpha@avail.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classId = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Class 9', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->student1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolId, 'class_id' => $classId, 'name' => 'Student One',
            'admission' => 'AV-1', 'guardian' => 'Parent 1', 'phone' => '9000000701',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->student2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolId, 'class_id' => $classId, 'name' => 'Student Two',
            'admission' => 'AV-2', 'guardian' => 'Parent 2', 'phone' => '9000000702',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $this->admin = User::create([
            'name' => 'Admin Alpha', 'email' => 'admin@avail.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolId, 'status' => 'Active',
        ]);
    }

    public function test_one_bed_hostel_enforces_capacity_and_prevents_duplicate_allocations(): void
    {
        $hostelOneBed = DB::table('hostels')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Single Bed Wing', 'capacity' => 1, 'occupied' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $hostelSpare = DB::table('hostels')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Spare Wing', 'capacity' => 2, 'occupied' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin);

        // First allocation succeeds
        $this->post(route('suite.hostel-allocations.store'), [
            'hostel_id' => $hostelOneBed,
            'student_id' => $this->student1,
            'bed_number' => 'B-1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, (int) DB::table('hostels')->where('id', $hostelOneBed)->value('occupied'));
        $this->assertSame(1, DB::table('hostel_allocations')->where('hostel_id', $hostelOneBed)->count());

        // Second student on full 1-bed hostel rejected; occupied stays 1
        $this->post(route('suite.hostel-allocations.store'), [
            'hostel_id' => $hostelOneBed,
            'student_id' => $this->student2,
            'bed_number' => 'B-2',
        ])->assertRedirect()->assertSessionHasErrors('hostel');

        $this->assertSame(1, (int) DB::table('hostels')->where('id', $hostelOneBed)->value('occupied'));
        $this->assertSame(1, DB::table('hostel_allocations')->where('hostel_id', $hostelOneBed)->count());

        // Repeat allocation for already-allocated student1 on spare hostel rejected; spare occupied stays 0
        $this->post(route('suite.hostel-allocations.store'), [
            'hostel_id' => $hostelSpare,
            'student_id' => $this->student1,
            'bed_number' => 'S-1',
        ])->assertRedirect()->assertSessionHasErrors('hostel');

        $this->assertSame(0, (int) DB::table('hostels')->where('id', $hostelSpare)->value('occupied'));
        $this->assertSame(0, DB::table('hostel_allocations')->where('hostel_id', $hostelSpare)->count());
    }

    public function test_one_copy_library_book_enforces_copies_and_predictable_repeat_return(): void
    {
        $bookId = DB::table('library')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Rare Physics Book', 'author' => 'Dr. Sen', 'copies' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin);

        // First issue succeeds
        $this->post(route('suite.library-issues.store'), [
            'library_id' => $bookId,
            'student_id' => $this->student1,
            'due_at' => now()->addWeek()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $issueId = DB::table('library_issues')->where('library_id', $bookId)->value('id');
        $this->assertSame(1, DB::table('library_issues')->where('library_id', $bookId)->whereNull('returned_at')->count());

        // Conflicting second issue while copy is out is rejected
        $this->post(route('suite.library-issues.store'), [
            'library_id' => $bookId,
            'student_id' => $this->student2,
            'due_at' => now()->addWeek()->toDateString(),
        ])->assertRedirect()->assertSessionHasErrors('library');
        $this->assertSame(1, DB::table('library_issues')->where('library_id', $bookId)->count());

        // Return succeeds
        $this->post(route('suite.library-issues.return', $issueId))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $firstReturnedAt = DB::table('library_issues')->where('id', $issueId)->value('returned_at');
        $this->assertNotNull($firstReturnedAt);

        // Repeat return fails predictably and does not overwrite returned_at
        $this->post(route('suite.library-issues.return', $issueId))
            ->assertRedirect()
            ->assertSessionHasErrors('library');
        $this->assertSame($firstReturnedAt, DB::table('library_issues')->where('id', $issueId)->value('returned_at'));

        // Now student2 can borrow the returned copy
        $this->post(route('suite.library-issues.store'), [
            'library_id' => $bookId,
            'student_id' => $this->student2,
            'due_at' => now()->addWeek()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('library_issues')->where('library_id', $bookId)->whereNull('returned_at')->count());
    }

    public function test_one_room_slot_prevents_conflicting_approval_and_repeat_approval(): void
    {
        $roomId = DB::table('rooms')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Seminar Hall', 'room_type' => 'Hall', 'capacity' => 60,
            'status' => 'Available', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $date = '2026-08-15';
        $booking1 = DB::table('room_bookings')->insertGetId([
            'room_id' => $roomId, 'requested_by' => 'Dept A', 'purpose' => 'Quiz',
            'booking_date' => $date, 'time_slot' => '10:00-11:00', 'booking_type' => 'Booking',
            'status' => 'Pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $booking2Conflict = DB::table('room_bookings')->insertGetId([
            'room_id' => $roomId, 'requested_by' => 'Dept B', 'purpose' => 'Drama',
            'booking_date' => $date, 'time_slot' => '10:00-11:00', 'booking_type' => 'Booking',
            'status' => 'Pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $booking3DifferentSlot = DB::table('room_bookings')->insertGetId([
            'room_id' => $roomId, 'requested_by' => 'Dept C', 'purpose' => 'Music',
            'booking_date' => $date, 'time_slot' => '11:00-12:00', 'booking_type' => 'Booking',
            'status' => 'Pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin);

        // First approval succeeds
        $this->post(route('suite.room-bookings.approve', $booking1))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('room_bookings', ['id' => $booking1, 'status' => 'Approved']);

        // Conflicting slot approval rejected; stays Pending
        $this->post(route('suite.room-bookings.approve', $booking2Conflict))
            ->assertRedirect()
            ->assertSessionHasErrors('room');
        $this->assertDatabaseHas('room_bookings', ['id' => $booking2Conflict, 'status' => 'Pending']);

        // Repeat approval on already-approved booking rejected
        $this->post(route('suite.room-bookings.approve', $booking1))
            ->assertRedirect()
            ->assertSessionHasErrors('room');

        // Different slot approval succeeds
        $this->post(route('suite.room-bookings.approve', $booking3DifferentSlot))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('room_bookings', ['id' => $booking3DifferentSlot, 'status' => 'Approved']);
    }
}
