<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoomsFinderAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;

    private User $superAdmin;
    private User $branchAdmin;
    private User $schoolAdmin;
    private User $teacher;
    private User $accountant;
    private User $studentUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@rf.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@rf.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('rooms')->insert([
            [
                'school_id' => $this->schoolA, 'name' => 'Room 101', 'room_type' => 'Classroom',
                'capacity' => 40, 'floor' => '1st Floor', 'status' => 'Available',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolA, 'name' => 'Main Auditorium', 'room_type' => 'Auditorium',
                'capacity' => 200, 'floor' => 'Ground', 'status' => 'Available',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolA, 'name' => 'Room 102 Occupied', 'room_type' => 'Classroom',
                'capacity' => 45, 'floor' => '1st Floor', 'status' => 'Occupied',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolA, 'name' => 'Hall Maintenance', 'room_type' => 'Activity Hall',
                'capacity' => 60, 'floor' => '2nd Floor', 'status' => 'Maintenance',
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolB, 'name' => 'Beta Free Room', 'room_type' => 'Classroom',
                'capacity' => 50, 'floor' => '1st Floor', 'status' => 'Available',
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@rf.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@rf.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@rf.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@rf.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@rf.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@rf.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_teacher_and_admin_panels_on_rooms_finder_filter_and_isolate_properly(): void
    {
        $this->actingAs($this->teacher);

        // Sees only Available rooms in schoolA
        $this->get(route('suite.rooms-finder'))
            ->assertOk()
            ->assertSee('Room 101')
            ->assertSee('Main Auditorium')
            ->assertSee('Book Room')
            ->assertSee('Room Bookings')
            ->assertDontSee('Room 102 Occupied')
            ->assertDontSee('Hall Maintenance')
            ->assertDontSee('Beta Free Room');

        // Filter by capacity >= 100
        $this->get(route('suite.rooms-finder', ['capacity' => 100]))
            ->assertOk()
            ->assertSee('Main Auditorium')
            ->assertSee('Reset')
            ->assertDontSee('Room 101');

        // Filter by room_type
        $this->get(route('suite.rooms-finder', ['room_type' => 'Classroom']))
            ->assertOk()
            ->assertSee('Room 101')
            ->assertDontSee('Main Auditorium');

        // School Admin, Super Admin, Branch Admin
        $this->actingAs($this->schoolAdmin)->get(route('suite.rooms-finder'))->assertOk()->assertDontSee('Beta Free Room');
        $this->actingAs($this->superAdmin)->get(route('suite.rooms-finder'))->assertOk()->assertSee('Beta Free Room');
        $this->actingAs($this->branchAdmin)->get(route('suite.rooms-finder'))->assertOk()->assertSee('Beta Free Room');

        // Accountant & Student / Parent blocked
        $this->actingAs($this->accountant)->get(route('suite.rooms-finder'))->assertForbidden();
        $this->actingAs($this->studentUser)->get(route('suite.rooms-finder'))->assertForbidden();
    }
}
