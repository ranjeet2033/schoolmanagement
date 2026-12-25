<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HostelAllocationsModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $hostelA;
    private int $hostelB;
    private int $studentA1;
    private int $studentA2;
    private int $studentB;
    private User $schoolAdminA;
    private User $readOnlyUserA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Cedar Hostel School',
            'city' => 'Pune',
            'email' => 'cedar@ha.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Oak Hostel School',
            'city' => 'Delhi',
            'email' => 'oak@ha.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 11-A',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Class 11-B',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $classA,
            'name' => 'Arjun Mehta',
            'admission' => 'CED-101',
            'guardian' => 'Rajesh Mehta',
            'phone' => '9800000101',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->studentA2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $classA,
            'name' => 'Karan Malhotra',
            'admission' => 'CED-102',
            'guardian' => 'Sanjay Malhotra',
            'phone' => '9800000102',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB,
            'class_id' => $classB,
            'name' => 'Neha Verma',
            'admission' => 'OAK-201',
            'guardian' => 'Anil Verma',
            'phone' => '9800000201',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->hostelA = DB::table('hostels')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Cedar Block A',
            'room_type' => 'Single',
            'capacity' => 1,
            'occupied' => 0,
            'warden' => 'Mr. Kapoor',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->hostelB = DB::table('hostels')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Oak Block B',
            'room_type' => 'Dorm',
            'capacity' => 4,
            'occupied' => 0,
            'warden' => 'Mrs. Iyer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $this->schoolAdminA = User::create([
            'name' => 'Cedar Admin',
            'email' => 'admin@cedar.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        $readOnlyRoleId = DB::table('roles')->insertGetId([
            'name' => 'Hostel Viewer',
            'slug' => 'hostel-viewer',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permId = DB::table('permissions')->where('slug', 'module.hostels')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $readOnlyRoleId, 'permission_id' => $permId]);

        $this->readOnlyUserA = User::create([
            'name' => 'Hostel Viewer',
            'email' => 'viewer@cedar.test',
            'password' => Hash::make('password'),
            'role' => 'Hostel Viewer',
            'role_id' => $readOnlyRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_allocate_vacate_reallocate_filter_csv_and_delete(): void
    {
        // Allocate bed
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.hostel-allocations.store'), [
                'hostel_id' => $this->hostelA,
                'student_id' => $this->studentA1,
                'bed_number' => 'B-101',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, (int) DB::table('hostels')->where('id', $this->hostelA)->value('occupied'));
        $allocId = DB::table('hostel_allocations')->where('student_id', $this->studentA1)->value('id');

        // Vacate frees bed & decrements occupied
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.hostel-allocations.vacate', $allocId))
            ->assertRedirect();

        $this->assertSame('Vacated', DB::table('hostel_allocations')->where('id', $allocId)->value('status'));
        $this->assertSame(0, (int) DB::table('hostels')->where('id', $this->hostelA)->value('occupied'));

        // Re-allocate same bed to second student succeeds
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.hostel-allocations.store'), [
                'hostel_id' => $this->hostelA,
                'student_id' => $this->studentA2,
                'bed_number' => 'B-101',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame(1, (int) DB::table('hostels')->where('id', $this->hostelA)->value('occupied'));

        // Filter & CSV
        $this->actingAs($this->schoolAdminA)
            ->get(route('suite.hostel-allocations', ['status' => 'Vacated', 'q' => 'Arjun']))
            ->assertOk()
            ->assertSee('Arjun Mehta')
            ->assertSee('Showing 1 allocation');

        $csv = $this->actingAs($this->schoolAdminA)
            ->get(route('suite.hostel-allocations', ['export' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('B-101', $csv->streamedContent());

        // Delete active allocation decrements occupied back to 0
        $alloc2Id = DB::table('hostel_allocations')->where('student_id', $this->studentA2)->value('id');
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.hostel-allocations.destroy', $alloc2Id))
            ->assertRedirect();
        $this->assertSame(0, (int) DB::table('hostels')->where('id', $this->hostelA)->value('occupied'));
    }

    public function test_readonly_and_cross_school_isolation(): void
    {
        $allocB = DB::table('hostel_allocations')->insertGetId([
            'hostel_id' => $this->hostelB,
            'student_id' => $this->studentB,
            'bed_number' => 'O-1',
            'allocated_at' => now()->toDateString(),
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->readOnlyUserA)
            ->get(route('suite.hostel-allocations'))
            ->assertOk()
            ->assertSee('Cedar Block A')
            ->assertDontSee('Allocate Bed')
            ->assertDontSee('Oak Block B');

        $this->actingAs($this->readOnlyUserA)
            ->post(route('suite.hostel-allocations.store'), [
                'hostel_id' => $this->hostelA,
                'student_id' => $this->studentA1,
                'bed_number' => 'B-1',
            ])
            ->assertForbidden();

        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.hostel-allocations.vacate', $allocB))
            ->assertForbidden();
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.hostel-allocations.destroy', $allocB))
            ->assertForbidden();
    }
}
