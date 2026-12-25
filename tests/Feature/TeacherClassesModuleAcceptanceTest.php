<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherClassesModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classWithStudent;
    private int $emptyClass;
    private int $otherSchoolClass;
    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy',
            'city' => 'Pune',
            'email' => 'alpha@cls.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Academy',
            'city' => 'Delhi',
            'email' => 'beta@cls.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classWithStudent = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 10-A',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->emptyClass = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 10-B',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->otherSchoolClass = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Beta Class 9-Z',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('students')->insert([
            'school_id' => $this->schoolA,
            'class_id' => $this->classWithStudent,
            'name' => 'Rohan Patil',
            'admission' => 'CLS-101',
            'guardian' => 'Suresh Patil',
            'phone' => '9876543210',
            'status' => 'Enrolled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)',
            'email' => 'teacher@cls.test',
            'password' => Hash::make('Password@1234'),
            'role' => 'Teacher',
            'role_id' => $teacherRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_classes_module_full_workflow_works_in_teacher_login(): void
    {
        $this->actingAs($this->teacher);

        // 1. Index view: KPIs, class rows, student count badge, permitted actions, no Assign Fees
        $this->get(route('erp.index', 'classes'))
            ->assertOk()
            ->assertSee('Classes')
            ->assertSee('TOTAL CLASSES')
            ->assertSee('ACTIVE STUDENTS')
            ->assertSee('Class 10-A')
            ->assertSee('1 student')
            ->assertSee('Class 10-B')
            ->assertSee('0 students')
            ->assertSee('Import CSV')
            ->assertSee('Promotions')
            ->assertDontSee('Beta Class 9-Z')
            ->assertDontSee('Assign Fees');

        // 2. Search filter works
        $this->get(route('erp.index', ['module' => 'classes', 'q' => '10-B']))
            ->assertOk()
            ->assertSee('Class 10-B')
            ->assertDontSee('Class 10-A');

        // 3. Create class (even if school_id is tampered, server scopes to teacher's school)
        $this->post(route('erp.create', 'classes'), [
            'school_id' => $this->schoolB,
            'name' => 'Class 11-Science',
            'year' => '2026',
        ])->assertRedirect(route('erp.index', 'classes'))
            ->assertSessionHasNoErrors();

        $created = DB::table('classes')->where('name', 'Class 11-Science')->first();
        $this->assertNotNull($created);
        $this->assertSame($this->schoolA, (int) $created->school_id);

        // 4. Edit & Update class
        $this->get(route('erp.index', ['module' => 'classes', 'edit' => $created->id]))
            ->assertOk()
            ->assertSee('Class 11-Science');

        $this->put(route('erp.update', ['classes', $created->id]), [
            'school_id' => $this->schoolA,
            'name' => 'Class 11-PCM',
            'year' => '2026-27',
        ])->assertRedirect(route('erp.index', 'classes'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('classes', [
            'id' => $created->id,
            'school_id' => $this->schoolA,
            'name' => 'Class 11-PCM',
            'year' => '2026-27',
        ]);

        // 5. Delete class with active students is blocked
        $this->delete(route('erp.delete', ['classes', $this->classWithStudent]))
            ->assertRedirect()
            ->assertSessionHasErrors('record');
        $this->assertDatabaseHas('classes', ['id' => $this->classWithStudent]);

        // 6. Delete empty class succeeds
        $this->delete(route('erp.delete', ['classes', $created->id]))
            ->assertRedirect(route('erp.index', 'classes'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('classes', ['id' => $created->id]);

        // 7. Export CSV works and only contains teacher's school classes
        $export = $this->get(route('erp.export', 'classes'));
        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Class 10-A', $csv);
        $this->assertStringNotContainsString('Beta Class 9-Z', $csv);

        // 8. Cross-school edit/update/delete are blocked with 403
        $this->get(route('erp.index', ['module' => 'classes', 'edit' => $this->otherSchoolClass]))->assertForbidden();
        $this->put(route('erp.update', ['classes', $this->otherSchoolClass]), [
            'name' => 'Hacked',
            'year' => '2026',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['classes', $this->otherSchoolClass]))->assertForbidden();
    }
}
