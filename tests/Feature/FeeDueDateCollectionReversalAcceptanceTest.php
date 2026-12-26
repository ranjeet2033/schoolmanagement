<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeeDueDateCollectionReversalAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $studentA;
    private int $studentB;
    private User $accountantA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Delhi', 'email' => 'alpha@fees.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Mumbai', 'email' => 'beta@fees.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 1', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Class 2', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $classA, 'name' => 'Alpha Payer',
            'admission' => 'ALP-F1', 'guardian' => 'Parent A', 'phone' => '9000000011',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $classB, 'name' => 'Beta Payer',
            'admission' => 'BET-F1', 'guardian' => 'Parent B', 'phone' => '9000000022',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $accRoleId = DB::table('roles')->where('slug', 'accountant')->value('id');
        $this->accountantA = User::create([
            'name' => 'Accountant Alpha',
            'email' => 'acc@alpha.test',
            'password' => Hash::make('password123'),
            'role' => 'Accountant',
            'role_id' => $accRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_due_date_persists_across_collection_and_reversal_with_audit_trail_and_idempotent_guards(): void
    {
        $feeA = DB::table('fees')->insertGetId([
            'school_id' => $this->schoolA,
            'student_id' => $this->studentA,
            'name' => 'July Tuition',
            'amount' => 7500,
            'day' => '2026-07-01',
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->accountantA);

        // Collect on 10 July 2026
        Carbon::setTestNow(Carbon::create(2026, 7, 10, 10, 30, 0, 'Asia/Kolkata'));
        $this->post(route('suite.fees.collect'), [
            'student_id' => $this->studentA,
            'fee_ids' => [$feeA],
        ])->assertRedirect();

        $collected = DB::table('fees')->find($feeA);
        $this->assertSame('Paid', $collected->status);
        $this->assertSame('2026-07-01', $collected->day);
        $this->assertNotNull($collected->paid_at);
        $this->assertSame('2026-07-10', Carbon::parse($collected->paid_at)->toDateString());
        $this->assertNull($collected->reverted_at);

        $this->assertDatabaseHas('erp_activity', [
            'school_id' => $this->schoolA,
            'event' => "Collected 1 fee item(s) (₹7,500.00) for student #{$this->studentA}",
        ]);

        $this->get(route('suite.fees.workspace', ['tab' => 'transactions']))
            ->assertOk()
            ->assertSee('10 Jul, 2026')
            ->assertSee('Due: 01 Jul, 2026');

        foreach (['collect', 'transactions', 'online'] as $tab) {
            $this->get(route('suite.fees.workspace', ['tab' => $tab, 'student_id' => $this->studentA]))
                ->assertOk()
                ->assertSee('data-fee-reversal="'.route('suite.fees.revert', $feeA).'"', false)
                ->assertSee('<textarea name="reason" rows="3" maxlength="255" required', false);
        }

        // Reverse on 12 July 2026
        Carbon::setTestNow(Carbon::create(2026, 7, 12, 14, 15, 0, 'Asia/Kolkata'));
        $this->post(route('suite.fees.revert', $feeA), ['reason' => 'Cheque bounced'])
            ->assertRedirect();

        $reversed = DB::table('fees')->find($feeA);
        $this->assertSame('Pending', $reversed->status);
        $this->assertSame('2026-07-01', $reversed->day);
        $this->assertNull($reversed->paid_at);
        $this->assertSame('Cheque bounced', $reversed->revert_reason);
        $this->assertNotNull($reversed->reverted_at);
        $this->assertSame('2026-07-12', Carbon::parse($reversed->reverted_at)->toDateString());

        $activityCountAfterFirstRevert = DB::table('erp_activity')->where('school_id', $this->schoolA)->count();
        $this->assertDatabaseHas('erp_activity', [
            'school_id' => $this->schoolA,
            'event' => "Reverted fee #{$feeA} (July Tuition, ₹7,500.00) to Pending — Reason: Cheque bounced",
        ]);

        // Repeated reversal must have zero financial or audit effect
        Carbon::setTestNow(Carbon::create(2026, 7, 13, 9, 0, 0, 'Asia/Kolkata'));
        $this->post(route('suite.fees.revert', $feeA), ['reason' => 'Duplicate click'])
            ->assertRedirect()
            ->assertSessionHasErrors('fee');

        $afterRepeated = DB::table('fees')->find($feeA);
        $this->assertSame('Pending', $afterRepeated->status);
        $this->assertSame('2026-07-01', $afterRepeated->day);
        $this->assertSame('Cheque bounced', $afterRepeated->revert_reason);
        $this->assertSame($reversed->reverted_at, $afterRepeated->reverted_at);
        $this->assertSame($activityCountAfterFirstRevert, DB::table('erp_activity')->where('school_id', $this->schoolA)->count());
    }

    public function test_wrong_school_collection_and_reversal_have_zero_financial_or_audit_effect(): void
    {
        $feeBPending = DB::table('fees')->insertGetId([
            'school_id' => $this->schoolB,
            'student_id' => $this->studentB,
            'name' => 'Beta Pending Fee',
            'amount' => 9000,
            'day' => '2026-07-01',
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $feeBPaid = DB::table('fees')->insertGetId([
            'school_id' => $this->schoolB,
            'student_id' => $this->studentB,
            'name' => 'Beta Paid Fee',
            'amount' => 12000,
            'day' => '2026-07-01',
            'status' => 'Paid',
            'paid_at' => '2026-07-05 11:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->accountantA);

        $this->post(route('suite.fees.collect'), [
            'student_id' => $this->studentB,
            'fee_ids' => [$feeBPending],
        ])->assertForbidden();

        // Mixing School B fee into School A student request also denied
        $this->post(route('suite.fees.collect'), [
            'student_id' => $this->studentA,
            'fee_ids' => [$feeBPending],
        ])->assertForbidden();

        $this->post(route('suite.fees.revert', $feeBPaid), ['reason' => 'Cross school attempt'])
            ->assertForbidden();

        $this->assertDatabaseHas('fees', [
            'id' => $feeBPending,
            'status' => 'Pending',
            'day' => '2026-07-01',
            'paid_at' => null,
        ]);
        $this->assertDatabaseHas('fees', [
            'id' => $feeBPaid,
            'status' => 'Paid',
            'day' => '2026-07-01',
            'revert_reason' => null,
            'reverted_at' => null,
        ]);
        $this->assertSame(0, DB::table('erp_activity')->where('school_id', $this->schoolB)->count());
    }

    public function test_legacy_paid_fees_without_paid_at_handle_unknown_payment_date_honestly(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 7, 10, 12, 0, 0, 'Asia/Kolkata'));

        $feeId = DB::table('fees')->insertGetId([
            'school_id' => $this->schoolA,
            'student_id' => $this->studentA,
            'name' => 'Legacy June Fee',
            'amount' => 4000,
            'day' => '2026-07-10', // even if due date equals today, paid_at is null (unknown)
            'status' => 'Paid',
            'paid_at' => null,
            'created_at' => now()->subMonth(),
            'updated_at' => now()->subMonth(),
        ]);

        $this->actingAs($this->accountantA);

        $this->get(route('suite.fees.workspace', ['tab' => 'transactions']))
            ->assertOk()
            ->assertSee('RCPT-2026-'.str_pad((string) $feeId, 4, '0', STR_PAD_LEFT))
            ->assertSee('Unknown')
            ->assertSee('Due: 10 Jul, 2026');

        // Dashboard collectedToday must not count legacy unknown-date fee as collected today
        $dash = $this->get(route('suite.fees.workspace', ['tab' => 'dashboard']))->assertOk();
        $dash->assertViewHas('collectedToday', 0.0);
        $dash->assertViewHas('totalCollected', 4000.0);
    }
}

