<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CanteenWalletOrderAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $studentA;
    private int $studentB;
    private int $walletA;
    private int $walletB;
    private User $accountantA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha School', 'city' => 'Delhi', 'email' => 'alpha@canteen.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta School', 'city' => 'Pune', 'email' => 'beta@canteen.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 4', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Class 5', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $classA, 'name' => 'Alpha Buyer',
            'admission' => 'ALP-C1', 'guardian' => 'Parent A', 'phone' => '9000000501',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $classB, 'name' => 'Beta Buyer',
            'admission' => 'BET-C1', 'guardian' => 'Parent B', 'phone' => '9000000502',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->walletA = DB::table('canteen_wallets')->insertGetId([
            'school_id' => $this->schoolA, 'student_id' => $this->studentA, 'balance' => 100.00, 'daily_limit' => 500,
            'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->walletB = DB::table('canteen_wallets')->insertGetId([
            'school_id' => $this->schoolB, 'student_id' => $this->studentB, 'balance' => 100.00, 'daily_limit' => 500,
            'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $accRoleId = DB::table('roles')->where('slug', 'accountant')->value('id');
        $this->accountantA = User::create([
            'name' => 'Accountant A', 'email' => 'acca@canteen.test', 'password' => Hash::make('password123'),
            'role' => 'Accountant', 'role_id' => $accRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_wallet_search_and_export_match_student_names_within_the_current_school(): void
    {
        $this->actingAs($this->accountantA);
        $this->get(route('erp.index', ['module' => 'canteen_wallets', 'q' => 'Alpha Buyer']))
            ->assertOk()->assertSee('Alpha Buyer');

        $this->get(route('erp.index', ['module' => 'canteen_wallets', 'q' => 'Beta Buyer']))
            ->assertOk()->assertSee('No records found.');

        $response = $this->get(route('erp.export', ['module' => 'canteen_wallets', 'q' => 'Alpha Buyer']));
        $response->assertDownload('canteen_wallets.csv');
        $this->assertStringContainsString('Alpha Buyer', $response->streamedContent());

        $response = $this->get(route('erp.export', ['module' => 'canteen_wallets', 'q' => 'Beta Buyer']));
        $response->assertDownload('canteen_wallets.csv');
        $this->assertStringNotContainsString('Buyer', $response->streamedContent());
    }

    public function test_two_80_rupee_purchases_on_100_wallet_settle_only_once_and_reject_invalid_or_cross_school(): void
    {
        $this->actingAs($this->accountantA);

        // Invalid payment mode rejected
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $this->studentA,
            'items_summary' => 'Lunch',
            'total_amount' => 50,
            'payment_mode' => 'Bitcoin',
        ])->assertRedirect()->assertSessionHasErrors('payment_mode');
        $this->assertEquals(100.0, (float) DB::table('canteen_wallets')->where('id', $this->walletA)->value('balance'));

        // Cross-school student denied
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $this->studentB,
            'items_summary' => 'Lunch',
            'total_amount' => 50,
            'payment_mode' => 'Campus Wallet',
        ])->assertForbidden();
        $this->assertEquals(100.0, (float) DB::table('canteen_wallets')->where('id', $this->walletB)->value('balance'));

        // First ₹80 purchase succeeds -> ₹20 remaining
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $this->studentA,
            'items_summary' => 'Thali',
            'total_amount' => 80,
            'payment_mode' => 'Campus Wallet',
            'idempotency_key' => 'order-1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals(20.0, (float) DB::table('canteen_wallets')->where('id', $this->walletA)->value('balance'));
        $this->assertSame(1, DB::table('canteen_orders')->where('school_id', $this->schoolA)->count());

        // Second ₹80 purchase fails -> balance remains ₹20, still 1 order
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $this->studentA,
            'items_summary' => 'Second Thali',
            'total_amount' => 80,
            'payment_mode' => 'Campus Wallet',
            'idempotency_key' => 'order-2',
        ])->assertRedirect()->assertSessionHasErrors('canteen');

        $this->assertEquals(20.0, (float) DB::table('canteen_wallets')->where('id', $this->walletA)->value('balance'));
        $this->assertSame(1, DB::table('canteen_orders')->where('school_id', $this->schoolA)->count());
    }

    public function test_duplicate_submission_and_order_failure_rollback_preserve_wallet_balance(): void
    {
        $this->actingAs($this->accountantA);

        // Duplicate submission with same idempotency_key debits only once
        $payload = [
            'student_id' => $this->studentA,
            'items_summary' => 'Sandwich',
            'total_amount' => 30,
            'payment_mode' => 'Campus Wallet',
            'idempotency_key' => 'dup-key-123',
        ];
        $this->post(route('suite.canteen.charge'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('suite.canteen.charge'), $payload)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertEquals(70.0, (float) DB::table('canteen_wallets')->where('id', $this->walletA)->value('balance'));
        $this->assertSame(1, DB::table('canteen_orders')->where('school_id', $this->schoolA)->count());

        // Simulate order insert failure inside transaction -> wallet debit must roll back cleanly
        DB::connection()->beforeExecuting(function (string $sql, array $bindings) {
            if (preg_match('/^insert into [`"]?canteen_orders\b/i', $sql)) {
                throw new QueryException(DB::getDefaultConnection(), $sql, $bindings, new \RuntimeException('Simulated order failure'));
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->post(route('suite.canteen.charge'), [
                'student_id' => $this->studentA,
                'items_summary' => '__FAIL_ORDER__',
                'total_amount' => 50,
                'payment_mode' => 'Campus Wallet',
                'idempotency_key' => 'fail-order-key',
            ]);
            $this->fail('The simulated database write should have failed.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Simulated order failure', $exception->getMessage());
        }

        // Balance must still be ₹70.00 and only the 1 previous order exists
        $this->assertEquals(70.0, (float) DB::table('canteen_wallets')->where('id', $this->walletA)->value('balance'));
        $this->assertSame(1, DB::table('canteen_orders')->where('school_id', $this->schoolA)->count());
    }

    public function test_canteen_pos_menu_items_and_wallet_topup_enforce_school_scope_and_active_status(): void
    {
        $this->actingAs($this->accountantA);

        // Cross-school menu item denied (403), own-school menu item succeeds
        $this->post(route('suite.canteen.items.store'), [
            'school_id' => $this->schoolB,
            'name' => 'Beta Burger',
            'price' => 40,
            'stock' => 10,
        ])->assertForbidden();

        $this->post(route('suite.canteen.items.store'), [
            'school_id' => $this->schoolA,
            'name' => 'Veg Thali',
            'price' => 60,
            'stock' => 25,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('canteen_items', [
            'school_id' => $this->schoolA,
            'name' => 'Veg Thali',
        ]);

        // Top up active School A wallet -> ₹150.00
        $this->post(route('suite.canteen.topup'), [
            'wallet_id' => $this->walletA,
            'amount' => 50,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(150.0, (float) DB::table('canteen_wallets')->where('id', $this->walletA)->value('balance'));

        // Cross-school top-up denied
        $this->post(route('suite.canteen.topup'), [
            'wallet_id' => $this->walletB,
            'amount' => 50,
        ])->assertForbidden();

        // Frozen wallet top-up rejected
        DB::table('canteen_wallets')->where('id', $this->walletA)->update(['status' => 'Frozen']);
        $this->post(route('suite.canteen.topup'), [
            'wallet_id' => $this->walletA,
            'amount' => 50,
        ])->assertRedirect()->assertSessionHasErrors('canteen');
        $this->assertEquals(150.0, (float) DB::table('canteen_wallets')->where('id', $this->walletA)->value('balance'));

        // Canteen POS page renders menu item, top-up, and Z-Report
        $this->get(route('suite.canteen-pos'))
            ->assertOk()
            ->assertSee('Counter Billing')
            ->assertSee('Wallet Top-Up')
            ->assertSee('Menu Items')
            ->assertSee('Veg Thali');
    }
}


