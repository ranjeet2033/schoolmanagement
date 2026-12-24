<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CompletedFixesRegressionReviewTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $classB;
    private int $studentA1;
    private int $studentA2;
    private int $studentB1;

    private User $superAdmin;
    private User $schoolAdminA;
    private User $branchAdminA;
    private User $teacherA;
    private User $accountantA;
    private User $studentParentA;
    private User $customReadOnlyA;
    private User $customWriterA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha International',
            'city' => 'Delhi',
            'email' => 'alpha@reg.test',
            'status' => 'Active',
            'module_overrides' => json_encode(['students' => true, 'library' => false]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Public School',
            'city' => 'Mumbai',
            'email' => 'beta@reg.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 10-A', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Class 9-B', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        // Same-name students and overlapping admission numbers across schools
        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA,
            'name' => 'Aarav Sharma', 'admission' => 'ADM-101',
            'guardian' => 'Vikram Sharma', 'phone' => '9111111111', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentA2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA,
            'name' => 'Aarav Sharma', 'admission' => 'ADM-102',
            'guardian' => 'Deepak Sharma', 'phone' => '9222222222', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB,
            'name' => 'Aarav Sharma', 'admission' => 'ADM-101',
            'guardian' => 'Rakesh Sharma', 'phone' => '9333333333', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roleIds = DB::table('roles')->pluck('id', 'slug');
        $permIds = DB::table('permissions')->pluck('id', 'slug');

        $this->superAdmin = User::create([
            'name' => 'Platform Owner', 'email' => 'super@reg.test', 'password' => Hash::make('password123'),
            'role' => 'Super Admin', 'role_id' => $roleIds['super-admin'], 'school_id' => null, 'status' => 'Active',
        ]);
        $this->schoolAdminA = User::create([
            'name' => 'Alpha Admin', 'email' => 'admin@reg.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $roleIds['school-admin'], 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->teacherA = User::create([
            'name' => 'Alpha Teacher', 'email' => 'teacher@reg.test', 'password' => Hash::make('password123'),
            'role' => 'Teacher', 'role_id' => $roleIds['teacher'], 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->accountantA = User::create([
            'name' => 'Alpha Accountant', 'email' => 'accountant@reg.test', 'password' => Hash::make('password123'),
            'role' => 'Accountant', 'role_id' => $roleIds['accountant'], 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
        $this->branchAdminA = User::create([
            'name' => 'Alpha Branch Admin', 'email' => 'branch@reg.test', 'password' => Hash::make('password123'),
            'role' => 'Branch Admin', 'role_id' => $roleIds['branch-admin'], 'school_id' => null, 'status' => 'Active',
        ]);
        $this->studentParentA = User::create([
            'name' => 'Aarav Parent', 'email' => 'parent@reg.test', 'password' => Hash::make('password123'),
            'role' => 'Student / Parent', 'role_id' => $roleIds['student-parent'], 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);

        DB::table('student_user_links')->insert([
            'user_id' => $this->studentParentA->id,
            'student_id' => $this->studentA1,
            'school_id' => $this->schoolA,
            'relationship' => 'parent',
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Custom read-only role
        $readOnlyRoleId = DB::table('roles')->insertGetId([
            'name' => 'Custom Auditor', 'slug' => 'custom-auditor', 'scope' => 'school',
            'is_system' => false, 'description' => 'Read-only auditor',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['module.students', 'module.fees', 'reports.view', 'reports.login-logs'] as $slug) {
            DB::table('role_permissions')->insert([
                'role_id' => $readOnlyRoleId, 'permission_id' => $permIds[$slug],
            ]);
        }
        $this->customReadOnlyA = User::create([
            'name' => 'Custom Auditor User', 'email' => 'auditor@reg.test', 'password' => Hash::make('password123'),
            'role' => 'Custom Auditor', 'role_id' => $readOnlyRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);

        // Custom writer role
        $writerRoleId = DB::table('roles')->insertGetId([
            'name' => 'Custom Staff Writer', 'slug' => 'custom-staff-writer', 'scope' => 'school',
            'is_system' => false, 'description' => 'Staff and import writer',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['module.staff', 'records.write'] as $slug) {
            DB::table('role_permissions')->insert([
                'role_id' => $writerRoleId, 'permission_id' => $permIds[$slug],
            ]);
        }
        $this->customWriterA = User::create([
            'name' => 'Custom Writer User', 'email' => 'writer@reg.test', 'password' => Hash::make('password123'),
            'role' => 'Custom Staff Writer', 'role_id' => $writerRoleId, 'school_id' => $this->schoolA, 'status' => 'Active',
        ]);
    }

    public function test_roles_school_overrides_same_name_isolation_and_impersonation(): void
    {
        // School override disables module.library for School A
        $this->actingAs($this->schoolAdminA)->get(route('erp.index', 'library'))->assertForbidden();

        // Teacher: allowed students (scoped to School A), denied fees and platform schools
        $this->actingAs($this->teacherA)->get(route('erp.index', 'students'))
            ->assertOk()
            ->assertSee('ADM-101')
            ->assertSee('ADM-102')
            ->assertDontSee('Rakesh Sharma');
        $this->actingAs($this->teacherA)->get(route('erp.index', 'fees'))->assertForbidden();
        $this->actingAs($this->teacherA)->get(route('platform.schools'))->assertForbidden();

        // Accountant: allowed fees workspace, denied import hub
        $this->actingAs($this->accountantA)->get(route('suite.fees.workspace'))->assertOk();
        $this->actingAs($this->accountantA)->get(route('suite.import-hub'))->assertForbidden();

        // Branch Admin (platform scope): allowed platform schools, denied platform settings & login logs clear
        $this->actingAs($this->branchAdminA)->get(route('platform.schools'))->assertOk();
        $this->actingAs($this->branchAdminA)->get(route('platform.settings'))->assertForbidden();
        $this->actingAs($this->branchAdminA)->delete(route('platform.reports.login-logs.clear'))->assertForbidden();

        // Student/Parent: sees only linked studentA1, not same-name peer studentA2 or schoolB studentB1
        DB::table('exams')->insert([
            'school_id' => $this->schoolA, 'class_id' => $this->classA, 'name' => 'Final Exam',
            'day' => now()->addDays(3)->toDateString(), 'maximum' => 100, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $examId = DB::table('exams')->where('school_id', $this->schoolA)->value('id');
        DB::table('results')->insert([
            ['school_id' => $this->schoolA, 'exam_id' => $examId, 'student_id' => $this->studentA1, 'marks' => 95, 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $this->schoolA, 'exam_id' => $examId, 'student_id' => $this->studentA2, 'marks' => 41, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($this->studentParentA)->get(route('suite.certificates'))
            ->assertOk()
            ->assertSee('ADM-101')
            ->assertDontSee('ADM-102');

        // Student/Parent dashboard & sidebar hide Collect Fees, CRITICAL when ₹0 due, and Apps Center
        $this->actingAs($this->studentParentA)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Collect Fees')
            ->assertDontSee('CRITICAL')
            ->assertDontSee('Apps Center');

        // Student/Parent ERP Navigator: scoped counts, no Collect Fees / Apps Center / + quick-add
        $this->actingAs($this->studentParentA)->get(route('suite.navigator'))
            ->assertOk()
            ->assertSee('Due Fees')
            ->assertDontSee('Collect Fees')
            ->assertDontSee('Apps Center')
            ->assertDontSee('class="nav-quick-add"', false);

        // Accountant dashboard & sidebar show Finance & Fees, hide academic/non-permitted modules
        $this->actingAs($this->accountantA)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Collect Fees')
            ->assertDontSee('Student List')
            ->assertDontSee('Staff Directory');

        // Custom Read-Only Auditor: allowed 360 reports & login-logs view, denied destructive clear & student write
        $this->actingAs($this->customReadOnlyA)->get(route('suite.reports-360'))->assertOk();
        $this->actingAs($this->customReadOnlyA)->get(route('platform.reports.login-logs'))->assertOk();
        $this->actingAs($this->customReadOnlyA)->delete(route('platform.reports.login-logs.clear'))->assertForbidden();
        $this->actingAs($this->customReadOnlyA)->post(route('erp.create', 'students'), [
            'class_id' => $this->classA, 'name' => 'Blocked Student', 'admission' => 'ADM-999',
            'guardian' => 'G', 'phone' => '9000000000', 'status' => 'Active',
        ])->assertForbidden();
        $this->assertDatabaseMissing('students', ['admission' => 'ADM-999']);

        // Custom Writer: allowed staff create in School A, denied fees & settings rollback
        $this->actingAs($this->customWriterA)->post(route('erp.create', 'staff'), [
            'name' => 'Custom Hired Staff', 'email' => 'hired@reg.test', 'position' => 'Support',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('staff', ['school_id' => $this->schoolA, 'email' => 'hired@reg.test']);
        $this->actingAs($this->customWriterA)->post(route('erp.create', 'fees'), [
            'student_id' => $this->studentA1, 'name' => 'Blocked Fee', 'amount' => 100, 'day' => '2026-12-19', 'status' => 'Pending',
        ])->assertForbidden();

        // Platform Impersonation: Super Admin impersonates School A -> scoped dashboard & settings rollback blocked
        $this->actingAs($this->superAdmin)
            ->post(route('platform.schools.impersonate', $this->schoolA))
            ->assertRedirect();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('SCHOOL WORKSPACE')
            ->assertSee('Student dates of birth are not recorded yet.')
            ->assertDontSee('Aarav Sharma');

        $this->post(route('suite.undo-center.setting', 1))->assertForbidden();
    }

    public function test_financial_totals_retries_and_canteen_concurrency_consistency(): void
    {
        // 1. Bulk fee assignment retry idempotency
        $this->actingAs($this->accountantA);
        $payload = [
            'name' => 'Annual Tuition',
            'amount' => 1000.00,
            'day' => '2026-07-01',
            'student_ids' => [$this->studentA1, $this->studentA2],
            'idempotency_key' => 'reg-retry-key-1',
        ];
        $this->post(route('suite.fees.assign'), $payload)->assertRedirect();
        $this->post(route('suite.fees.assign'), $payload)->assertRedirect();

        $assignedFees = DB::table('fees')
            ->where('school_id', $this->schoolA)
            ->where('name', 'Annual Tuition')
            ->get();
        $this->assertCount(2, $assignedFees); // 1 per student in Class 10-A, NOT 4 on retry

        // 2. Discount + collection preserves due date and collectible total
        $this->post(route('suite.fees.discounts.store'), [
            'name' => 'Merit 10%', 'code' => 'MERIT10',
            'discount_type' => 'Percentage', 'value' => 10.00,
        ])->assertRedirect();
        $discountId = DB::table('fee_discounts')->where('school_id', $this->schoolA)->where('code', 'MERIT10')->value('id');
        $fee = $assignedFees->firstWhere('student_id', $this->studentA1);

        $this->post(route('suite.fees.discounts.apply'), [
            'discount_id' => $discountId, 'student_id' => $this->studentA1, 'fee_ids' => [$fee->id],
        ])->assertRedirect();
        $this->post(route('suite.fees.collect'), [
            'student_id' => $this->studentA1, 'fee_ids' => [$fee->id], 'payment_mode' => 'Cash',
        ])->assertRedirect();

        $paidFee = DB::table('fees')->find($fee->id);
        $this->assertSame('Paid', $paidFee->status);
        $this->assertSame('2026-07-01', $paidFee->day);
        $this->assertSame('900.00', number_format((float) $paidFee->net_amount, 2, '.', ''));

        // 3. Canteen wallet ₹100 with two ₹80 purchases -> only 1 settles
        $walletId = DB::table('canteen_wallets')->insertGetId([
            'school_id' => $this->schoolA, 'student_id' => $this->studentA1,
            'balance' => 100.00, 'daily_limit' => 500, 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $this->studentA1, 'items_summary' => 'Thali', 'total_amount' => 80.00,
            'payment_mode' => 'Campus Wallet', 'idempotency_key' => 'pos-1',
        ])->assertRedirect();
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $this->studentA1, 'items_summary' => 'Thali 2', 'total_amount' => 80.00,
            'payment_mode' => 'Campus Wallet', 'idempotency_key' => 'pos-2',
        ])->assertRedirect();

        $this->assertSame('20.00', number_format((float) DB::table('canteen_wallets')->where('id', $walletId)->value('balance'), 2, '.', ''));
        $this->assertCount(1, DB::table('canteen_orders')->where('school_id', $this->schoolA)->get());
    }
}
