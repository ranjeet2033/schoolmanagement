<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PromotionsModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $classA1;
    private int $classA2;
    private int $student1;
    private int $student2;
    private User $schoolAdminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Beacon Academy',
            'city' => 'Pune',
            'email' => 'beacon@promo.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Grade 5-A',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Grade 6-A',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->student1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA1,
            'name' => 'Aryan Joshi',
            'admission' => 'BEA-101',
            'guardian' => 'Nitin Joshi',
            'phone' => '9800000101',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->student2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA1,
            'name' => 'Diya Kulkarni',
            'admission' => 'BEA-102',
            'guardian' => 'Sanjay Kulkarni',
            'phone' => '9800000102',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $this->schoolAdminA = User::create([
            'name' => 'Beacon Admin',
            'email' => 'admin@beacon.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_selective_promotion_kpis_csv_export_and_undo(): void
    {
        $this->actingAs($this->schoolAdminA)
            ->get(route('suite.promotions'))
            ->assertOk()
            ->assertSee('Grade 5-A (2 students)')
            ->assertSee('Grade 6-A (0 students)');

        // Promote only student1
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.promotions.store'), [
                'school_id' => $this->schoolA,
                'from_class_id' => $this->classA1,
                'to_class_id' => $this->classA2,
                'student_ids' => [$this->student1],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame($this->classA2, (int) DB::table('students')->where('id', $this->student1)->value('class_id'));
        $this->assertSame($this->classA1, (int) DB::table('students')->where('id', $this->student2)->value('class_id'));

        $csv = $this->actingAs($this->schoolAdminA)
            ->get(route('suite.promotions', ['export' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('Grade 5-A', $csv->streamedContent());

        $promoId = DB::table('student_promotions')->value('id');
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.promotions.undo', $promoId))
            ->assertRedirect();

        $this->assertSame($this->classA1, (int) DB::table('students')->where('id', $this->student1)->value('class_id'));
    }
}
