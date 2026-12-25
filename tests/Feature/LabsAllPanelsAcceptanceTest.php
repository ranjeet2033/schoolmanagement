<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LabsAllPanelsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $labB;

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
            'name' => 'Alpha School', 'city' => 'Pune', 'email' => 'a@lab.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Delhi', 'email' => 'b@lab.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->labB = DB::table('labs')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Robotics Lab', 'lab_type' => 'Robotics Lab',
            'in_charge' => 'Beta Incharge', 'benches' => 15, 'status' => 'Operational',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleId = fn (string $slug) => DB::table('roles')->where('slug', $slug)->value('id');

        $this->superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'sa@lab.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Super Admin', 'role_id' => $roleId('super-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->branchAdmin = User::create([
            'name' => 'Branch Admin', 'email' => 'ba@lab.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Branch Admin', 'role_id' => $roleId('branch-admin'), 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdmin = User::create([
            'name' => 'School Admin', 'email' => 'sca@lab.test', 'password' => Hash::make('Password@1234'),
            'role' => 'School Admin', 'role_id' => $roleId('school-admin'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)', 'email' => 't@lab.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Teacher', 'role_id' => $roleId('teacher'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountant = User::create([
            'name' => 'Accountant', 'email' => 'acc@lab.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Accountant', 'role_id' => $roleId('accountant'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->studentUser = User::create([
            'name' => 'Riya Sen', 'email' => 'stu@lab.test', 'password' => Hash::make('Password@1234'),
            'role' => 'Student / Parent', 'role_id' => $roleId('student-parent'), 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_teacher_panel_labs_crud_validation_filters_lab_desk_export_and_isolation(): void
    {
        $this->actingAs($this->teacher);

        $this->get(route('erp.index', 'labs'))
            ->assertOk()
            ->assertSee('TOTAL LABS')
            ->assertSee('Lab Desk')
            ->assertDontSee('Beta Robotics Lab');

        // Benches < 1 rejected
        $this->post(route('erp.create', 'labs'), [
            'name' => 'Invalid Lab', 'lab_type' => 'Computer Lab',
            'in_charge' => 'Amit', 'benches' => 0, 'status' => 'Operational',
        ])->assertSessionHasErrors('benches');

        // Create lab (tampered school_id forced to schoolA)
        $this->post(route('erp.create', 'labs'), [
            'school_id' => $this->schoolB,
            'name' => 'Senior Computer Lab',
            'lab_type' => 'Computer Lab',
            'in_charge' => 'Amit Sharma',
            'benches' => 30,
            'status' => 'Operational',
        ])->assertRedirect(route('erp.index', 'labs'))
            ->assertSessionHasNoErrors();

        $lab = DB::table('labs')->where('name', 'Senior Computer Lab')->first();
        $this->assertNotNull($lab);
        $this->assertSame($this->schoolA, (int) $lab->school_id);

        // Filters & Lab Desk
        $this->get(route('erp.index', ['module' => 'labs', 'lab_type' => 'Computer Lab', 'status' => 'Operational', 'q' => 'Senior']))
            ->assertOk()
            ->assertSee('Senior Computer Lab');

        $this->get(route('erp.index', ['module' => 'labs', 'status' => 'Maintenance']))
            ->assertOk()
            ->assertDontSee('Senior Computer Lab');

        $this->get(route('suite.lab-desk'))->assertOk();

        // Edit & Update
        $this->get(route('erp.index', ['module' => 'labs', 'edit' => $lab->id]))->assertOk();
        $this->put(route('erp.update', ['labs', $lab->id]), [
            'name' => 'Senior Computer Lab', 'lab_type' => 'Computer Lab',
            'in_charge' => 'Amit Sharma', 'benches' => 32, 'status' => 'Maintenance',
        ])->assertRedirect(route('erp.index', 'labs'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('labs', ['id' => $lab->id, 'benches' => 32, 'status' => 'Maintenance']);

        // Export CSV
        $csv = $this->get(route('erp.export', 'labs'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Senior Computer Lab', $csv);
        $this->assertStringNotContainsString('Beta Robotics Lab', $csv);

        // Cross-school blocked
        $this->get(route('erp.index', ['module' => 'labs', 'edit' => $this->labB]))->assertForbidden();
        $this->put(route('erp.update', ['labs', $this->labB]), [
            'name' => 'Hacked', 'lab_type' => 'Science Lab', 'in_charge' => 'X', 'benches' => 5, 'status' => 'Operational',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['labs', $this->labB]))->assertForbidden();

        // Delete own record
        $this->delete(route('erp.delete', ['labs', $lab->id]))
            ->assertRedirect(route('erp.index', 'labs'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('labs', ['id' => $lab->id]);
    }

    public function test_other_panels_on_labs_work_or_block_as_expected(): void
    {
        $this->actingAs($this->schoolAdmin)->get(route('erp.index', 'labs'))->assertOk()->assertDontSee('Beta Robotics Lab');
        $this->actingAs($this->superAdmin)->get(route('erp.index', 'labs'))->assertOk()->assertSee('Beta Robotics Lab');
        $this->actingAs($this->superAdmin)->get(route('erp.index', ['module' => 'labs', 'school' => $this->schoolA]))->assertOk()->assertDontSee('Beta Robotics Lab');
        $this->actingAs($this->branchAdmin)->get(route('erp.index', 'labs'))->assertOk()->assertSee('Beta Robotics Lab');

        foreach ([$this->accountant, $this->studentUser] as $blocked) {
            $this->actingAs($blocked);
            $this->get(route('erp.index', 'labs'))->assertForbidden();
            $this->get(route('erp.export', 'labs'))->assertForbidden();
            $this->get(route('suite.lab-desk'))->assertForbidden();
            $this->post(route('erp.create', 'labs'), [
                'name' => 'Illegal', 'lab_type' => 'Science Lab', 'in_charge' => 'X', 'benches' => 5, 'status' => 'Operational',
            ])->assertForbidden();
        }
    }
}
