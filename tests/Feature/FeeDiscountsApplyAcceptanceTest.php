<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeeDiscountsApplyAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $studentA;
    private int $studentB;
    private User $accountantA;
    private User $accountantB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Delhi', 'email' => 'alpha@disc.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Pune', 'email' => 'beta@disc.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 5', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Class 6', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $classA, 'name' => 'Alpha Kid',
            'admission' => 'ALP-D1', 'guardian' => 'Parent A', 'phone' => '9000000101',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $classB, 'name' => 'Beta Kid',
            'admission' => 'BET-D1', 'guardian' => 'Parent B', 'phone' => '9000000202',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $accRoleId = DB::table('roles')->where('slug', 'accountant')->value('id');
        $this->accountantA = User::create([
            'name' => 'Accountant A', 'email' => 'acca@disc.test', 'password' => Hash::make('password123'),
            'role' => 'Accountant', 'role_id' => $accRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountantB = User::create([
            'name' => 'Accountant B', 'email' => 'accb@disc.test', 'password' => Hash::make('password123'),
            'role' => 'Accountant', 'role_id' => $accRoleId, 'school_id' => $this->schoolB, 'status' => 'Active',
        ]);
    }

    public function test_percentage_discount_apply_collect_receipt_reversal_and_repeat_collection(): void
    {
        $this->actingAs($this->accountantB);
        $this->post(route('suite.fees.discounts.store'), [
            'name' => 'Beta Exclusive', 'code' => 'BETA-20', 'discount_type' => 'Percentage', 'value' => 20,
        ])->assertRedirect();
        $betaDiscountId = DB::table('fee_discounts')->where('code', 'BETA-20')->value('id');

        $this->actingAs($this->accountantA);
        $this->post(route('suite.fees.discounts.store'), [
            'name' => 'Sibling Concession', 'code' => 'SIBLING-10', 'discount_type' => 'Percentage', 'value' => 10,
        ])->assertRedirect();
        $alphaDiscountId = DB::table('fee_discounts')->where('code', 'SIBLING-10')->value('id');

        $feeId = DB::table('fees')->insertGetId([
            'school_id' => $this->schoolA,
            'student_id' => $this->studentA,
            'name' => 'Tuition Fee',
            'amount' => 1000,
            'day' => '2026-07-01',
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // School-scoped rule visibility
        $this->get(route('suite.fees.workspace', ['tab' => 'discounts']))
            ->assertOk()
            ->assertSee('SIBLING-10')
            ->assertDontSee('BETA-20');

        $this->get(route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $this->studentA]))
            ->assertOk()
            ->assertSee('SIBLING-10')
            ->assertDontSee('BETA-20');

        // Cross-school rule / student assignment rejected
        $this->post(route('suite.fees.discounts.apply'), [
            'discount_id' => $betaDiscountId,
            'student_id' => $this->studentA,
            'fee_ids' => [$feeId],
        ])->assertForbidden();

        $this->post(route('suite.fees.discounts.apply'), [
            'discount_id' => $alphaDiscountId,
            'student_id' => $this->studentB,
        ])->assertForbidden();

        // Apply 10% discount on ₹1,000 fee -> ₹900 collectible
        $this->post(route('suite.fees.discounts.apply'), [
            'discount_id' => $alphaDiscountId,
            'student_id' => $this->studentA,
            'fee_ids' => [$feeId],
        ])->assertRedirect();

        $this->assertDatabaseHas('fees', [
            'id' => $feeId,
            'discount_id' => $alphaDiscountId,
            'discount_code' => 'SIBLING-10',
            'discount_amount' => 100.00,
            'net_amount' => 900.00,
            'status' => 'Pending',
        ]);
        $this->assertDatabaseHas('erp_activity', [
            'school_id' => $this->schoolA,
            'event' => "Applied discount 'SIBLING-10' to 1 pending fee item(s) for student #{$this->studentA}",
        ]);

        $this->get(route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $this->studentA]))
            ->assertOk()
            ->assertSee('900.00')
            ->assertSee('100.00');

        // Search Due Fees tab also reflects the ₹100.00 discount and ₹900.00 due
        $this->get(route('suite.fees.workspace', ['tab' => 'due']))
            ->assertOk()
            ->assertSee('100.00')
            ->assertSee('900.00');

        // Collect -> ₹900 paid & receipt shows ₹900.00
        $this->post(route('suite.fees.collect'), [
            'student_id' => $this->studentA,
            'fee_ids' => [$feeId],
        ])->assertRedirect();

        $this->assertDatabaseHas('fees', [
            'id' => $feeId,
            'status' => 'Paid',
            'paid_amount' => 900.00,
            'net_amount' => 900.00,
        ]);
        $this->assertDatabaseHas('erp_activity', [
            'school_id' => $this->schoolA,
            'event' => "Collected 1 fee item(s) (₹900.00) for student #{$this->studentA}",
        ]);

        $this->get(route('suite.fees.workspace', ['tab' => 'transactions']))
            ->assertOk()
            ->assertSee('900.00')
            ->assertSee('Disc: -₹100.00');

        // Repeat collection while Paid has zero effect
        $activityCountBefore = DB::table('erp_activity')->where('school_id', $this->schoolA)->count();
        $this->post(route('suite.fees.collect'), [
            'student_id' => $this->studentA,
            'fee_ids' => [$feeId],
        ])->assertRedirect()->assertSessionHasErrors('fees');
        $this->assertSame($activityCountBefore, DB::table('erp_activity')->where('school_id', $this->schoolA)->count());

        // Reversal -> returns to Pending with ₹900 net payable preserved
        $this->post(route('suite.fees.revert', $feeId), ['reason' => 'Bank bounce'])->assertRedirect();
        $this->assertDatabaseHas('fees', [
            'id' => $feeId,
            'status' => 'Pending',
            'paid_amount' => null,
            'discount_amount' => 100.00,
            'net_amount' => 900.00,
        ]);

        // Repeat collection after reversal -> still collects ₹900 (no double discount, no full ₹1,000)
        $this->post(route('suite.fees.collect'), [
            'student_id' => $this->studentA,
            'fee_ids' => [$feeId],
        ])->assertRedirect();
        $this->assertDatabaseHas('fees', [
            'id' => $feeId,
            'status' => 'Paid',
            'paid_amount' => 900.00,
            'net_amount' => 900.00,
        ]);
    }

    public function test_fixed_discount_and_zero_floor_and_unauthorized_users(): void
    {
        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $teacher = User::create([
            'name' => 'Teacher A', 'email' => 'teach@disc.test', 'password' => Hash::make('password123'),
            'role' => 'Teacher', 'role_id' => $teacherRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);

        $this->actingAs($teacher);
        $this->post(route('suite.fees.discounts.store'), [
            'name' => 'Unauthorized', 'code' => 'NOPE', 'discount_type' => 'Fixed', 'value' => 100,
        ])->assertForbidden();
        $this->post(route('suite.fees.discounts.apply'), [
            'discount_id' => 1, 'student_id' => $this->studentA,
        ])->assertForbidden();

        $this->actingAs($this->accountantA);
        $this->post(route('suite.fees.discounts.store'), [
            'name' => 'PTA Waiver', 'code' => 'PTA-500', 'discount_type' => 'Fixed', 'value' => 500,
        ])->assertRedirect();
        $fixedId = DB::table('fee_discounts')->where('code', 'PTA-500')->value('id');

        $feeLarge = DB::table('fees')->insertGetId([
            'school_id' => $this->schoolA, 'student_id' => $this->studentA, 'name' => 'Annual Fee',
            'amount' => 1200, 'day' => '2026-07-01', 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $feeSmall = DB::table('fees')->insertGetId([
            'school_id' => $this->schoolA, 'student_id' => $this->studentA, 'name' => 'ID Card Fee',
            'amount' => 300, 'day' => '2026-07-01', 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Apply ₹500 fixed discount to ₹1,200 (net 700) and ₹300 (zero floor: discount capped at 300, net 0)
        $this->post(route('suite.fees.discounts.apply'), [
            'discount_id' => $fixedId,
            'student_id' => $this->studentA,
            'fee_ids' => [$feeLarge, $feeSmall],
        ])->assertRedirect();

        $this->assertDatabaseHas('fees', [
            'id' => $feeLarge, 'discount_amount' => 500.00, 'net_amount' => 700.00,
        ]);
        $this->assertDatabaseHas('fees', [
            'id' => $feeSmall, 'discount_amount' => 300.00, 'net_amount' => 0.00,
        ]);

        $this->post(route('suite.fees.collect'), [
            'student_id' => $this->studentA,
            'fee_ids' => [$feeLarge, $feeSmall],
        ])->assertRedirect();

        $this->assertDatabaseHas('fees', ['id' => $feeLarge, 'status' => 'Paid', 'paid_amount' => 700.00]);
        $this->assertDatabaseHas('fees', ['id' => $feeSmall, 'status' => 'Paid', 'paid_amount' => 0.00]);
    }
}
