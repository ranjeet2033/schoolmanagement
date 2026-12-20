<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeeBulkAssignUnassignAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $emptyClassA;
    private int $studentA1;
    private int $studentA2;
    private int $archivedStudentA;
    private int $studentB;
    private User $accountantA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Delhi', 'email' => 'alpha@bulk.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Pune', 'email' => 'beta@bulk.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 8', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->emptyClassA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Empty Class 9', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Class 8 B', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA, 'name' => 'Active A1',
            'admission' => 'ALP-B1', 'guardian' => 'Parent 1', 'phone' => '9000000301',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentA2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA, 'name' => 'Active A2',
            'admission' => 'ALP-B2', 'guardian' => 'Parent 2', 'phone' => '9000000302',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->archivedStudentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->emptyClassA, 'name' => 'Archived A3',
            'admission' => 'ALP-B3', 'guardian' => 'Parent 3', 'phone' => '9000000303',
            'status' => 'Enrolled', 'deleted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $classB, 'name' => 'Beta B1',
            'admission' => 'BET-B1', 'guardian' => 'Parent B', 'phone' => '9000000401',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $accRoleId = DB::table('roles')->where('slug', 'accountant')->value('id');
        $this->accountantA = User::create([
            'name' => 'Accountant A', 'email' => 'acca@bulk.test', 'password' => Hash::make('password123'),
            'role' => 'Accountant', 'role_id' => $accRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_same_title_two_terms_retry_safety_and_exact_unassignment(): void
    {
        $this->actingAs($this->accountantA);

        $term1Payload = [
            'name' => 'Tuition Fee',
            'amount' => 1500,
            'day' => '2026-07-01',
            'student_ids' => [$this->studentA1, $this->studentA2],
            'idempotency_key' => 'term1-july-retry-key',
        ];
        $this->post(route('suite.fees.assign'), $term1Payload)->assertRedirect();

        // Retry exact same request -> zero duplicate rows or batches
        $this->post(route('suite.fees.assign'), $term1Payload)->assertRedirect();
        // Even without idempotency_key, identical request retry is safe
        unset($term1Payload['idempotency_key']);
        $this->post(route('suite.fees.assign'), $term1Payload)->assertRedirect();

        $this->assertSame(1, DB::table('fee_assignment_batches')->where('school_id', $this->schoolA)->count());
        $this->assertSame(2, DB::table('fees')->where('school_id', $this->schoolA)->count());
        $batch1Id = DB::table('fee_assignment_batches')->where('due_date', '2026-07-01')->value('id');

        // Assign second term with same title ('Tuition Fee') for 2026-10-01
        $this->post(route('suite.fees.assign'), [
            'name' => 'Tuition Fee',
            'amount' => 1500,
            'day' => '2026-10-01',
            'student_ids' => [$this->studentA1, $this->studentA2],
            'idempotency_key' => 'term2-oct-key',
        ])->assertRedirect();

        $batch2Id = DB::table('fee_assignment_batches')->where('due_date', '2026-10-01')->value('id');
        $this->assertNotSame($batch1Id, $batch2Id);
        $this->assertSame(4, DB::table('fees')->where('school_id', $this->schoolA)->count());
        $this->assertEquals(6000.0, (float) DB::table('fees')->where('school_id', $this->schoolA)->sum('amount'));

        // Mark studentA2's Term 2 as Paid to verify Paid protection
        DB::table('fees')
            ->where('student_id', $this->studentA2)
            ->where('assignment_batch_id', $batch2Id)
            ->update(['status' => 'Paid', 'paid_amount' => 1500, 'paid_at' => now()]);

        // Unassign ONLY Term 1 (Batch 1) for studentA1 -> Term 2 & studentA2 remain untouched
        $this->post(route('suite.fees.unassign'), [
            'assignment_batch_id' => $batch1Id,
            'student_ids' => [$this->studentA1],
        ])->assertRedirect();

        $this->assertDatabaseMissing('fees', [
            'student_id' => $this->studentA1,
            'assignment_batch_id' => $batch1Id,
        ]);
        $this->assertDatabaseHas('fees', [
            'student_id' => $this->studentA1,
            'assignment_batch_id' => $batch2Id,
            'status' => 'Pending',
        ]);
        $this->assertDatabaseHas('fees', [
            'student_id' => $this->studentA2,
            'assignment_batch_id' => $batch1Id,
            'status' => 'Pending',
        ]);

        // Unassign Term 2 for both -> studentA1 Pending deleted, studentA2 Paid protected
        $this->post(route('suite.fees.unassign'), [
            'assignment_batch_id' => $batch2Id,
            'student_ids' => [$this->studentA1, $this->studentA2],
        ])->assertRedirect();

        $this->assertDatabaseMissing('fees', [
            'student_id' => $this->studentA1,
            'assignment_batch_id' => $batch2Id,
        ]);
        $this->assertDatabaseHas('fees', [
            'student_id' => $this->studentA2,
            'assignment_batch_id' => $batch2Id,
            'status' => 'Paid',
        ]);

        // Remaining total: studentA2 Term 1 (1500 Pending) + studentA2 Term 2 (1500 Paid) = 3000
        $this->assertSame(2, DB::table('fees')->where('school_id', $this->schoolA)->count());
        $this->assertEquals(3000.0, (float) DB::table('fees')->where('school_id', $this->schoolA)->sum('amount'));
    }

    public function test_empty_archived_and_partial_failure_fixtures_rollback_atomically(): void
    {
        $this->actingAs($this->accountantA);

        // Empty targets
        $this->post(route('suite.fees.assign'), [
            'name' => 'No Target Fee', 'amount' => 500, 'day' => '2026-07-01',
        ])->assertRedirect()->assertSessionHasErrors('student_ids');

        // Class with only archived student
        $this->post(route('suite.fees.assign'), [
            'name' => 'Empty Class Fee', 'amount' => 500, 'day' => '2026-07-01', 'class_id' => $this->emptyClassA,
        ])->assertRedirect()->assertSessionHasErrors('student_ids');

        // Single archived student
        $this->post(route('suite.fees.assign'), [
            'name' => 'Archived Fee', 'amount' => 500, 'day' => '2026-07-01', 'student_id' => $this->archivedStudentA,
        ])->assertRedirect()->assertSessionHasErrors('student_id');

        // Partial failure fixture: active studentA1 + archivedStudentA -> whole batch fails atomically
        $this->post(route('suite.fees.assign'), [
            'name' => 'Partial Fail Fee',
            'amount' => 1000,
            'day' => '2026-07-01',
            'student_ids' => [$this->studentA1, $this->archivedStudentA],
        ])->assertRedirect()->assertSessionHasErrors('student_ids');

        // Partial failure fixture: active studentA1 + cross-school studentB -> 403, zero rows
        $this->post(route('suite.fees.assign'), [
            'name' => 'Cross School Fail Fee',
            'amount' => 1000,
            'day' => '2026-07-01',
            'student_ids' => [$this->studentA1, $this->studentB],
        ])->assertForbidden();

        $this->assertSame(0, DB::table('fees')->count());
        $this->assertSame(0, DB::table('fee_assignment_batches')->count());

        // Seed one valid Pending fee on studentA1, then test partial-failure unassign
        $this->post(route('suite.fees.assign'), [
            'name' => 'Valid Fee', 'amount' => 800, 'day' => '2026-07-01', 'student_ids' => [$this->studentA1],
        ])->assertRedirect();
        $this->assertSame(1, DB::table('fees')->where('student_id', $this->studentA1)->count());

        $this->post(route('suite.fees.unassign'), [
            'name' => 'Valid Fee',
            'student_ids' => [$this->studentA1, $this->archivedStudentA],
        ])->assertRedirect()->assertSessionHasErrors('student_ids');

        // studentA1's fee remains intact after partial-failure unassign
        $this->assertSame(1, DB::table('fees')->where('student_id', $this->studentA1)->count());
    }
}
