<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LabDeskModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $labA;
    private int $labInactiveA;
    private int $labB;
    private User $schoolAdminA;
    private User $readOnlyUserA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Apex Science High',
            'city' => 'Pune',
            'email' => 'apex@lab.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beacon Academy',
            'city' => 'Delhi',
            'email' => 'beacon@lab.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->labA = DB::table('labs')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Physics Lab 1',
            'lab_type' => 'Physics',
            'in_charge' => 'Dr. Verma',
            'benches' => 24,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->labInactiveA = DB::table('labs')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Old Bio Lab',
            'lab_type' => 'Biology',
            'in_charge' => 'Mrs. Nair',
            'status' => 'Inactive',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->labB = DB::table('labs')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Beacon Chem Lab',
            'lab_type' => 'Chemistry',
            'in_charge' => 'Mr. Roy',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $this->schoolAdminA = User::create([
            'name' => 'Apex Admin',
            'email' => 'admin@apex.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        $readOnlyRoleId = DB::table('roles')->insertGetId([
            'name' => 'Lab Viewer',
            'slug' => 'lab-viewer',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $labPermId = DB::table('permissions')->where('slug', 'module.labs')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $readOnlyRoleId, 'permission_id' => $labPermId]);

        $this->readOnlyUserA = User::create([
            'name' => 'Lab Viewer',
            'email' => 'viewer@apex.test',
            'password' => Hash::make('password'),
            'role' => 'Lab Viewer',
            'role_id' => $readOnlyRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_lab_desk_workflows_filters_csv_and_incident_resolution(): void
    {
        // Log Apparatus Issue
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.lab-desk.store'), [
                'lab_id' => $this->labA,
                'log_type' => 'Apparatus Issue',
                'title' => 'Optical Bench #3',
                'person_name' => 'Rohan Das',
                'log_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $issueId = DB::table('lab_logs')->where('title', 'Optical Bench #3')->value('id');
        $this->assertSame('Issued', DB::table('lab_logs')->where('id', $issueId)->value('status'));

        // Log Incident
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.lab-desk.store'), [
                'lab_id' => $this->labA,
                'log_type' => 'Incident',
                'title' => 'Fuse Blown Bench 4',
                'person_name' => 'Dr. Verma',
                'log_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $incidentId = DB::table('lab_logs')->where('title', 'Fuse Blown Bench 4')->value('id');
        $this->assertSame('Open', DB::table('lab_logs')->where('id', $incidentId)->value('status'));

        // Return apparatus -> Returned; Resolve incident -> Resolved
        $this->actingAs($this->schoolAdminA)->post(route('suite.lab-desk.return', $issueId))->assertRedirect();
        $this->assertSame('Returned', DB::table('lab_logs')->where('id', $issueId)->value('status'));

        $this->actingAs($this->schoolAdminA)->post(route('suite.lab-desk.return', $incidentId))->assertRedirect();
        $this->assertSame('Resolved', DB::table('lab_logs')->where('id', $incidentId)->value('status'));

        // Inactive lab rejected
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.lab-desk.store'), [
                'lab_id' => $this->labInactiveA,
                'log_type' => 'Practical',
                'title' => 'Slide Study',
                'person_name' => 'Meera',
                'log_date' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('lab_id');

        // Filter & CSV export
        $this->actingAs($this->schoolAdminA)
            ->get(route('suite.lab-desk', ['log_type' => 'Incident', 'q' => 'Fuse']))
            ->assertOk()
            ->assertSee('Fuse Blown Bench 4')
            ->assertDontSee('Optical Bench #3');

        $csvResp = $this->actingAs($this->schoolAdminA)
            ->get(route('suite.lab-desk', ['export' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResp->headers->get('Content-Type'));
        $this->assertStringContainsString('Optical Bench #3', $csvResp->streamedContent());

        // Delete log entry
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.lab-desk.destroy', $issueId))
            ->assertRedirect();
        $this->assertDatabaseMissing('lab_logs', ['id' => $issueId]);
    }

    public function test_readonly_and_cross_school_isolation(): void
    {
        // Maintenance lab blocks Practical & Apparatus Issue, but allows Incident
        $maintLabId = DB::table('labs')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Chem Lab Maintenance',
            'lab_type' => 'Science Lab',
            'in_charge' => 'Dr. Rao',
            'benches' => 12,
            'status' => 'Maintenance',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.lab-desk.store'), [
                'lab_id' => $maintLabId,
                'log_type' => 'Practical',
                'title' => 'Acid Titration',
                'person_name' => 'Class 10-A',
                'log_date' => now()->toDateString(),
            ])->assertSessionHasErrors('lab_id');

        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.lab-desk.store'), [
                'lab_id' => $maintLabId,
                'log_type' => 'Incident',
                'title' => 'Fume hood repair note',
                'person_name' => 'Dr. Rao',
                'log_date' => now()->toDateString(),
            ])->assertSessionHasNoErrors();
        $logB = DB::table('lab_logs')->insertGetId([
            'lab_id' => $this->labB,
            'log_type' => 'Apparatus Issue',
            'title' => 'Beacon Titration Kit',
            'person_name' => 'Beacon Staff',
            'status' => 'Issued',
            'log_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Read-only user sees page without write form/buttons
        $this->actingAs($this->readOnlyUserA)
            ->get(route('suite.lab-desk'))
            ->assertOk()
            ->assertSee('Physics Lab 1')
            ->assertDontSee('Save Entry')
            ->assertDontSee('Beacon Chem Lab');

        $this->actingAs($this->readOnlyUserA)
            ->post(route('suite.lab-desk.store'), [
                'lab_id' => $this->labA,
                'log_type' => 'Practical',
                'title' => 'Blocked',
                'person_name' => 'Viewer',
                'log_date' => now()->toDateString(),
            ])
            ->assertForbidden();

        // Cross-school delete forbidden
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.lab-desk.destroy', $logB))
            ->assertForbidden();
        $this->assertDatabaseHas('lab_logs', ['id' => $logB]);
    }
}
