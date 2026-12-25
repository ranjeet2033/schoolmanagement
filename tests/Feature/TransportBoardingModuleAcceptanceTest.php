<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TransportBoardingModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $routeA;
    private int $routeB;
    private int $studentA;
    private int $studentB;
    private User $schoolAdminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Maple Leaf School',
            'city' => 'Pune',
            'email' => 'maple@tb.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Riverdale School',
            'city' => 'Delhi',
            'email' => 'riverdale@tb.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 6-A',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Class 6-B',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $classA,
            'name' => 'Ishaan Verma',
            'admission' => 'MAP-101',
            'guardian' => 'Suresh Verma',
            'phone' => '9800000101',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB,
            'class_id' => $classB,
            'name' => 'Zoya Khan',
            'admission' => 'RIV-201',
            'guardian' => 'Imran Khan',
            'phone' => '9800000201',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->routeA = DB::table('transport')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'East Express',
            'vehicle' => 'MH-12-AB-1010',
            'driver' => 'Ramesh',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->routeB = DB::table('transport')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'West Express',
            'vehicle' => 'DL-01-XY-2020',
            'driver' => 'Mahesh',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $this->schoolAdminA = User::create([
            'name' => 'Maple Admin',
            'email' => 'admin@maple.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_duplicate_guard_filters_csv_and_delete_with_isolation(): void
    {
        $today = now()->toDateString();

        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.transport-boarding.store'), [
                'transport_id' => $this->routeA,
                'student_id' => $this->studentA,
                'direction' => 'Pickup',
                'boarding_date' => $today,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Duplicate same-day Pickup rejected
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.transport-boarding.store'), [
                'transport_id' => $this->routeA,
                'student_id' => $this->studentA,
                'direction' => 'Pickup',
                'boarding_date' => $today,
            ])
            ->assertSessionHasErrors('transport');

        // Drop on same day allowed
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.transport-boarding.store'), [
                'transport_id' => $this->routeA,
                'student_id' => $this->studentA,
                'direction' => 'Drop',
                'boarding_date' => $today,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $pickupId = DB::table('transport_boardings')->where('student_id', $this->studentA)->where('direction', 'Pickup')->value('id');

        $this->actingAs($this->schoolAdminA)
            ->get(route('suite.transport-boarding', ['direction' => 'Drop', 'q' => 'Ishaan']))
            ->assertOk()
            ->assertSee('Ishaan Verma')
            ->assertSee('Drop');

        $csv = $this->actingAs($this->schoolAdminA)
            ->get(route('suite.transport-boarding', ['export' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('East Express', $csv->streamedContent());

        // Cross-school delete forbidden
        $boardingB = DB::table('transport_boardings')->insertGetId([
            'transport_id' => $this->routeB,
            'student_id' => $this->studentB,
            'boarding_date' => $today,
            'direction' => 'Pickup',
            'status' => 'Boarded',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.transport-boarding.destroy', $boardingB))
            ->assertForbidden();

        // Own school delete succeeds
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.transport-boarding.destroy', $pickupId))
            ->assertRedirect();
        $this->assertDatabaseMissing('transport_boardings', ['id' => $pickupId]);
    }
}
