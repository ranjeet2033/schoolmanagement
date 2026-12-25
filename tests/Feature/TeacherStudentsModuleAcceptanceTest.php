<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherStudentsModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB;
    private int $studentA;
    private int $studentB;
    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy',
            'city' => 'Pune',
            'email' => 'alpha@stu.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Academy',
            'city' => 'Delhi',
            'email' => 'beta@stu.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 8-A',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 8-B',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Beta Class 8-Z',
            'year' => '2026',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA1,
            'name' => 'Kavya Joshi',
            'admission' => 'STU-101',
            'guardian' => 'Meera Joshi',
            'phone' => '9876500001',
            'status' => 'Enrolled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB,
            'class_id' => $this->classB,
            'name' => 'Other School Kid',
            'admission' => 'BETA-909',
            'guardian' => 'Parent B',
            'phone' => '9876500002',
            'status' => 'Enrolled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $this->teacher = User::create([
            'name' => 'Amit Sharma (Teacher)',
            'email' => 'teacher@stu.test',
            'password' => Hash::make('Password@1234'),
            'role' => 'Teacher',
            'role_id' => $teacherRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_students_module_full_workflow_works_in_teacher_login(): void
    {
        $this->actingAs($this->teacher);

        // 1. Index view: KPIs, student rows, permitted actions, no Collect Fees
        $this->get(route('erp.index', 'students'))
            ->assertOk()
            ->assertSee('Students')
            ->assertSee('Kavya Joshi')
            ->assertSee('STU-101')
            ->assertSee('ID Cards')
            ->assertSee('Promotions')
            ->assertSee('Import CSV')
            ->assertSee('Recycle Bin')
            ->assertSee('Profile')
            ->assertSee('HPC')
            ->assertDontSee('Other School Kid')
            ->assertDontSee('Collect Fees');

        // 2. Filters: class_id, status, q
        $this->get(route('erp.index', ['module' => 'students', 'class_id' => $this->classA2]))
            ->assertOk()
            ->assertDontSee('Kavya Joshi');

        $this->get(route('erp.index', ['module' => 'students', 'status' => 'Enrolled', 'q' => 'Kavya']))
            ->assertOk()
            ->assertSee('Kavya Joshi');

        // 3. Create student (school_id scoped to teacher's school, cross-school class_id rejected)
        $this->post(route('erp.create', 'students'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classB,
            'name' => 'Cross Class Fail',
            'admission' => 'STU-999',
            'guardian' => 'G1',
            'phone' => '9000000001',
            'status' => 'Enrolled',
        ])->assertSessionHasErrors('class_id');

        $this->post(route('erp.create', 'students'), [
            'school_id' => $this->schoolB,
            'class_id' => $this->classA2,
            'name' => 'Devika Rao',
            'admission' => 'STU-102',
            'guardian' => 'Prakash Rao',
            'phone' => '9000000002',
            'status' => 'Enrolled',
        ])->assertRedirect(route('erp.index', 'students'))
            ->assertSessionHasNoErrors();

        $created = DB::table('students')->where('admission', 'STU-102')->first();
        $this->assertNotNull($created);
        $this->assertSame($this->schoolA, (int) $created->school_id);

        // 4. Edit & Update
        $this->get(route('erp.index', ['module' => 'students', 'edit' => $created->id]))
            ->assertOk()
            ->assertSee('Devika Rao');

        $this->put(route('erp.update', ['students', $created->id]), [
            'school_id' => $this->schoolA,
            'class_id' => $this->classA1,
            'name' => 'Devika Rao Updated',
            'admission' => 'STU-102',
            'guardian' => 'Prakash Rao',
            'phone' => '9000000002',
            'status' => 'Enrolled',
        ])->assertRedirect(route('erp.index', 'students'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', [
            'id' => $created->id,
            'name' => 'Devika Rao Updated',
            'class_id' => $this->classA1,
        ]);

        // 5. Student Profile & HPC & Export CSV
        $this->get(route('suite.students.profile', $created->id))->assertOk()->assertSee('Devika Rao Updated');
        $this->get(route('suite.hpc', ['student_id' => $created->id]))->assertOk();

        $export = $this->get(route('erp.export', 'students'));
        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Kavya Joshi', $csv);
        $this->assertStringNotContainsString('Other School Kid', $csv);

        // 6. Soft Delete to Recycle Bin & Restore
        $this->delete(route('erp.delete', ['students', $created->id]))
            ->assertRedirect(route('erp.index', 'students'))
            ->assertSessionHasNoErrors();

        $deleted = DB::table('students')->find($created->id);
        $this->assertNotNull($deleted->deleted_at);

        $this->post(route('suite.undo-center.restore-student', $created->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertNull(DB::table('students')->find($created->id)->deleted_at);

        // 7. Cross-school isolation
        $this->get(route('erp.index', ['module' => 'students', 'edit' => $this->studentB]))->assertForbidden();
        $this->get(route('suite.students.profile', $this->studentB))->assertForbidden();
        $this->put(route('erp.update', ['students', $this->studentB]), [
            'class_id' => $this->classA1,
            'name' => 'Hacked',
            'admission' => 'BETA-909',
            'guardian' => 'Parent B',
            'phone' => '9876500002',
            'status' => 'Enrolled',
        ])->assertForbidden();
        $this->delete(route('erp.delete', ['students', $this->studentB]))->assertForbidden();
    }
}
