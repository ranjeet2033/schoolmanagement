<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LibraryIssuesModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $bookA;
    private int $bookB;
    private int $studentA;
    private int $studentB;
    private User $schoolAdminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Oakwood School',
            'city' => 'Pune',
            'email' => 'oakwood@lib.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Pinecrest School',
            'city' => 'Delhi',
            'email' => 'pinecrest@lib.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 8-A',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Class 8-B',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $classA,
            'name' => 'Riya Sen',
            'admission' => 'OAK-101',
            'guardian' => 'Amit Sen',
            'phone' => '9800000101',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB,
            'class_id' => $classB,
            'name' => 'Dev Patel',
            'admission' => 'PIN-201',
            'guardian' => 'Kiran Patel',
            'phone' => '9800000201',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->bookA = DB::table('library')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Physics Volume 1',
            'author' => 'H.C. Verma',
            'copies' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->bookB = DB::table('library')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Chemistry Basics',
            'author' => 'O.P. Tandon',
            'copies' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $this->schoolAdminA = User::create([
            'name' => 'Oakwood Admin',
            'email' => 'admin@oakwood.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_overdue_filter_csv_export_and_delete_work_with_isolation(): void
    {
        $overdueId = DB::table('library_issues')->insertGetId([
            'library_id' => $this->bookA,
            'student_id' => $this->studentA,
            'isbn' => '978-8177091878',
            'issued_at' => now()->subDays(20)->toDateString(),
            'due_at' => now()->subDays(5)->toDateString(),
            'returned_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $issueB = DB::table('library_issues')->insertGetId([
            'library_id' => $this->bookB,
            'student_id' => $this->studentB,
            'isbn' => '978-0000000001',
            'issued_at' => now()->toDateString(),
            'due_at' => now()->addDays(10)->toDateString(),
            'returned_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->schoolAdminA)
            ->get(route('suite.library-issues', ['status' => 'Overdue', 'q' => 'Riya']))
            ->assertOk()
            ->assertSee('Physics Volume 1')
            ->assertSee('Overdue')
            ->assertDontSee('Chemistry Basics');

        $csv = $this->actingAs($this->schoolAdminA)
            ->get(route('suite.library-issues', ['export' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('Physics Volume 1', $csv->streamedContent());

        // Cross-school delete forbidden
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.library-issues.destroy', $issueB))
            ->assertForbidden();

        // Own school delete succeeds
        $this->actingAs($this->schoolAdminA)
            ->delete(route('suite.library-issues.destroy', $overdueId))
            ->assertRedirect();
        $this->assertDatabaseMissing('library_issues', ['id' => $overdueId]);
    }
}
