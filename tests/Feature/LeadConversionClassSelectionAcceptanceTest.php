<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LeadConversionClassSelectionAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB1;
    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Delhi', 'email' => 'alpha@lead.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Pune', 'email' => 'beta@lead.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 1 - A', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 2 - B', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 1', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $this->adminA = User::create([
            'name' => 'Admin A', 'email' => 'admina@lead.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_second_class_resolution_converted_student_persistence_and_repeat_conversion(): void
    {
        $leadByTarget = DB::table('leads')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Meera Nair', 'phone' => '9876500011',
            'target_class' => 'Class 2 - B', 'status' => 'New', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $leadByParam = DB::table('leads')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Kabir Joshi', 'phone' => '9876500022',
            'target_class' => 'Class 1 - A', 'status' => 'New', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->adminA);

        // 1. Target second class via lead.target_class
        $this->post(route('suite.leads.convert', $leadByTarget))->assertRedirect()->assertSessionHasNoErrors();

        $student1 = DB::table('students')->where('school_id', $this->schoolA)->where('name', 'Meera Nair')->first();
        $this->assertNotNull($student1);
        $this->assertSame($this->classA2, (int) $student1->class_id);

        $leadRow1 = DB::table('leads')->find($leadByTarget);
        $this->assertSame('Converted', $leadRow1->status);
        $this->assertSame((int) $student1->id, (int) $leadRow1->converted_student_id);
        $this->assertNotNull($leadRow1->converted_at);

        // Repeat conversion keeps original student and creates zero duplicate students
        $this->post(route('suite.leads.convert', $leadByTarget), ['class_id' => $this->classA1])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('students')->where('school_id', $this->schoolA)->where('name', 'Meera Nair')->count());
        $this->assertSame((int) $student1->id, (int) DB::table('leads')->where('id', $leadByTarget)->value('converted_student_id'));

        // 2. Target second class via explicit class_id request parameter
        $this->post(route('suite.leads.convert', $leadByParam), ['class_id' => $this->classA2])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $student2 = DB::table('students')->where('school_id', $this->schoolA)->where('name', 'Kabir Joshi')->first();
        $this->assertNotNull($student2);
        $this->assertSame($this->classA2, (int) $student2->class_id);
        $this->assertSame((int) $student2->id, (int) DB::table('leads')->where('id', $leadByParam)->value('converted_student_id'));

        // Leads listing shows View Student link
        $this->get(route('erp.index', 'leads'))
            ->assertOk()
            ->assertSee('View Student');
    }

    public function test_missing_or_cross_school_class_and_cross_school_lead_fail_consistently(): void
    {
        $leadMissingTarget = DB::table('leads')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Rohan Missing', 'phone' => '9876500033',
            'target_class' => 'NonExistent Grade 99', 'status' => 'New', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $leadPlain = DB::table('leads')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Sana Plain', 'phone' => '9876500044',
            'target_class' => null, 'status' => 'New', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $leadSchoolB = DB::table('leads')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Lead', 'phone' => '9876500055',
            'target_class' => 'Beta Class 1', 'status' => 'New', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->adminA);

        // Missing requested class_id -> explicit validation error, lead untouched
        $this->post(route('suite.leads.convert', $leadPlain), ['class_id' => 99999])
            ->assertRedirect()
            ->assertSessionHasErrors('class_id');

        // Missing target_class -> explicit validation error, lead untouched
        $this->post(route('suite.leads.convert', $leadMissingTarget))
            ->assertRedirect()
            ->assertSessionHasErrors('class_id');

        // Cross-school class_id -> 403, lead untouched
        $this->post(route('suite.leads.convert', $leadPlain), ['class_id' => $this->classB1])
            ->assertForbidden();

        // Cross-school lead -> 403, lead untouched
        $this->post(route('suite.leads.convert', $leadSchoolB))
            ->assertForbidden();

        $this->assertSame(0, DB::table('students')->count());
        $this->assertDatabaseHas('leads', ['id' => $leadMissingTarget, 'status' => 'New', 'converted_student_id' => null]);
        $this->assertDatabaseHas('leads', ['id' => $leadPlain, 'status' => 'New', 'converted_student_id' => null]);
        $this->assertDatabaseHas('leads', ['id' => $leadSchoolB, 'status' => 'New', 'converted_student_id' => null]);
    }
}
