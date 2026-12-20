<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CsvPreviewImportConsistencyAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolId;
    private User $schoolAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy', 'city' => 'Delhi', 'email' => 'alpha@csv.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $this->schoolAdmin = User::create([
            'name' => 'Admin Alpha', 'email' => 'admin@csv.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolId, 'status' => 'Active',
        ]);
    }

    public function test_duplicate_admission_on_second_row_fails_preview_and_creates_zero_rows(): void
    {
        $this->actingAs($this->schoolAdmin);

        $csv = "name,admission,guardian,phone\nFirst Kid,ADM-101,Parent 1,9876543210\nSecond Kid,ADM-101,Parent 2,9876543211";

        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolId,
            'module' => 'students',
            'csv_data' => $csv,
        ])->assertOk()
            ->assertSee('Row 2')
            ->assertSee('Row 3')
            ->assertSee('Ready')
            ->assertSee('Invalid')
            ->assertSee('Duplicate admission');

        $resp = $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolId,
            'module' => 'students',
            'csv_data' => $csv,
        ])->assertRedirect()->assertSessionHasErrors('csv_data');

        $errText = implode(' ', session('errors')->get('csv_data'));
        $this->assertStringContainsString('Row 3', $errText);
        $this->assertStringContainsString('Duplicate admission', $errText);

        // Zero rows created (including auto-generated Imported Class and import_batches)
        $this->assertSame(0, DB::table('classes')->where('school_id', $this->schoolId)->count());
        $this->assertSame(0, DB::table('students')->where('school_id', $this->schoolId)->count());
        $this->assertSame(0, DB::table('import_batches')->where('school_id', $this->schoolId)->count());
    }

    public function test_invalid_email_and_invalid_header_fail_with_identifiable_row_and_zero_created_rows(): void
    {
        $this->actingAs($this->schoolAdmin);

        // Invalid header
        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolId,
            'module' => 'staff',
            'csv_data' => "wrong,header\nAlice,alice@alpha.test",
        ])->assertOk()->assertSee('Invalid CSV header');

        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolId,
            'module' => 'staff',
            'csv_data' => "wrong,header\nAlice,alice@alpha.test",
        ])->assertRedirect()->assertSessionHasErrors('csv_data');

        // Invalid email on Row 3 (second data row)
        $staffCsv = "name,email,position\nAlice,alice@alpha.test,Teacher\nBob,not-an-email,Clerk";
        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolId,
            'module' => 'staff',
            'csv_data' => $staffCsv,
        ])->assertOk()
            ->assertSee('Row 3')
            ->assertSee('Invalid email');

        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolId,
            'module' => 'staff',
            'csv_data' => $staffCsv,
        ])->assertRedirect()->assertSessionHasErrors('csv_data');

        $errText = implode(' ', session('errors')->get('csv_data'));
        $this->assertStringContainsString('Row 3', $errText);
        $this->assertStringContainsString('Invalid email', $errText);

        $this->assertSame(0, DB::table('staff')->where('school_id', $this->schoolId)->count());
        $this->assertSame(0, DB::table('import_batches')->where('school_id', $this->schoolId)->count());
    }

    public function test_quoted_multiline_values_and_valid_file_import_atomically(): void
    {
        $this->actingAs($this->schoolAdmin);

        $csv = "name,admission,guardian,phone\n\"Riya\nVerma\",IMP-201,\"Suresh\nVerma\",9876543210\nAarav,IMP-202,Rajesh,9876543212";

        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $this->schoolId,
            'module' => 'students',
            'csv_data' => $csv,
        ])->assertOk()
            ->assertSee('Dry Run Preview (2 rows)')
            ->assertDontSee('Invalid');

        $this->post(route('suite.import-hub.run'), [
            'school_id' => $this->schoolId,
            'module' => 'students',
            'csv_data' => $csv,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('classes')->where('school_id', $this->schoolId)->where('name', 'Imported Class')->count());
        $this->assertSame(2, DB::table('students')->where('school_id', $this->schoolId)->count());
        $this->assertDatabaseHas('students', [
            'school_id' => $this->schoolId,
            'admission' => 'IMP-201',
            'name' => "Riya\nVerma",
            'guardian' => "Suresh\nVerma",
        ]);
        $this->assertDatabaseHas('import_batches', [
            'school_id' => $this->schoolId,
            'module' => 'students',
            'rows_count' => 2,
        ]);
    }
}
