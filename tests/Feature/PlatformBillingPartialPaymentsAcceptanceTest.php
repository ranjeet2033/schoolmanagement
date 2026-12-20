<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformBillingPartialPaymentsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private int $schoolId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $superRoleId = DB::table('roles')->where('slug', 'super-admin')->value('id');
        $this->superAdmin = User::create([
            'name' => 'Platform Owner',
            'email' => 'owner@billing.test',
            'password' => Hash::make('password123'),
            'role' => 'Super Admin',
            'role_id' => $superRoleId,
            'school_id' => null,
            'status' => 'Active',
        ]);

        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Billing Test School',
            'city' => 'Delhi',
            'email' => 'billing@school.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_partial_payment_and_settlement_reconcile_status_outstanding_and_collections(): void
    {
        $invoiceId = DB::table('invoices')->insertGetId([
            'school_id' => $this->schoolId,
            'invoice_number' => 'INV-PART-001',
            'description' => 'Annual Subscription',
            'amount' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'paid_amount' => 0,
            'status' => 'Pending',
            'issued_at' => now()->subDays(10)->toDateString(),
            'due_at' => now()->subDays(2)->toDateString(), // overdue
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->superAdmin);

        // Pay ₹400 on ₹1,000 invoice
        $this->post(route('platform.schools.invoices.pay', [$this->schoolId, $invoiceId]), [
            'payment_amount' => 400,
        ])->assertRedirect();

        $partial = DB::table('invoices')->find($invoiceId);
        $this->assertSame('Partial', $partial->status);
        $this->assertEquals(400.0, (float) $partial->paid_amount);
        $this->assertNotNull($partial->paid_at);

        $billing = $this->get(route('platform.billing'))->assertOk();
        $billing->assertSee('600.00')->assertSee('Partial');
        $totals = $billing->viewData('totals');
        $this->assertEquals(600.0, $totals['outstanding']);
        $this->assertEquals(600.0, $totals['overdue']);
        $this->assertEquals(400.0, $totals['collected_month']);

        $dash = $this->get(route('dashboard'))->assertOk();
        $dash->assertViewHas('monthRevenue', 400.0);
        $dash->assertViewHas('lifetimeRevenue', 400.0);

        // Settle remaining ₹600
        $this->post(route('platform.schools.invoices.pay', [$this->schoolId, $invoiceId]))->assertRedirect();

        $settled = DB::table('invoices')->find($invoiceId);
        $this->assertSame('Paid', $settled->status);
        $this->assertEquals(1000.0, (float) $settled->paid_amount);

        $billingAfter = $this->get(route('platform.billing'))->assertOk();
        $totalsAfter = $billingAfter->viewData('totals');
        $this->assertEquals(0.0, $totalsAfter['outstanding']);
        $this->assertEquals(0.0, $totalsAfter['overdue']);
        $this->assertEquals(1000.0, $totalsAfter['collected_month']);
    }

    public function test_last_year_same_month_is_excluded_from_current_month_kpi_and_legacy_data_is_safe(): void
    {
        // Same month last year (must NOT count in current month KPI)
        DB::table('invoices')->insert([
            'school_id' => $this->schoolId,
            'invoice_number' => 'INV-LAST-YR',
            'description' => 'Last Year Plan',
            'amount' => 2500,
            'tax_amount' => 0,
            'total_amount' => 2500,
            'paid_amount' => 2500,
            'status' => 'Paid',
            'issued_at' => now()->subYear()->toDateString(),
            'due_at' => now()->subYear()->addDays(7)->toDateString(),
            'paid_at' => now()->subYear(),
            'created_at' => now()->subYear(),
            'updated_at' => now()->subYear(),
        ]);

        // Legacy Paid invoice with paid_amount = 0 (from older code) from 2 months ago
        DB::table('invoices')->insert([
            'school_id' => $this->schoolId,
            'invoice_number' => 'INV-LEGACY-PAID',
            'description' => 'Legacy Paid',
            'amount' => 1500,
            'tax_amount' => 0,
            'total_amount' => 1500,
            'paid_amount' => 0,
            'status' => 'Paid',
            'issued_at' => now()->subMonths(2)->toDateString(),
            'due_at' => now()->subMonths(2)->addDays(7)->toDateString(),
            'paid_at' => now()->subMonths(2),
            'created_at' => now()->subMonths(2),
            'updated_at' => now()->subMonths(2),
        ]);

        // Current month Partial invoice: ₹800 total, ₹200 paid -> ₹600 outstanding
        DB::table('invoices')->insert([
            'school_id' => $this->schoolId,
            'invoice_number' => 'INV-CURR-PART',
            'description' => 'Current Partial',
            'amount' => 800,
            'tax_amount' => 0,
            'total_amount' => 800,
            'paid_amount' => 200,
            'status' => 'Partial',
            'issued_at' => now()->toDateString(),
            'due_at' => now()->addDays(7)->toDateString(),
            'paid_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Cancelled invoice: must NOT contribute to outstanding or collected
        DB::table('invoices')->insert([
            'school_id' => $this->schoolId,
            'invoice_number' => 'INV-CANCELLED',
            'description' => 'Cancelled Invoice',
            'amount' => 5000,
            'tax_amount' => 0,
            'total_amount' => 5000,
            'paid_amount' => 0,
            'status' => 'Cancelled',
            'issued_at' => now()->toDateString(),
            'due_at' => now()->subDay()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->superAdmin);

        $billing = $this->get(route('platform.billing'))->assertOk();
        $totals = $billing->viewData('totals');
        $this->assertEquals(600.0, $totals['outstanding']);
        $this->assertEquals(0.0, $totals['overdue']);
        $this->assertEquals(200.0, $totals['collected_month']);

        $dash = $this->get(route('dashboard'))->assertOk();
        $dash->assertViewHas('monthRevenue', 200.0);
        // Lifetime: 2500 + 1500 (legacy Paid) + 200 (current Partial) = 4200
        $dash->assertViewHas('lifetimeRevenue', 4200.0);
    }
}
