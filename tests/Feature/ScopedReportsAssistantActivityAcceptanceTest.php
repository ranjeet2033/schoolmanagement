<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ScopedReportsAssistantActivityAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_a_b_isolation_subject_permissions_activity_binding_and_platform_rollup(): void
    {
        app(RolesAndPermissionsSeeder::class)->run(true);

        $schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha International', 'city' => 'Pune', 'email' => 'alpha@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Public', 'city' => 'Mumbai', 'email' => 'beta@school.edu', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $classA = DB::table('classes')->insertGetId(['school_id' => $schoolA, 'name' => 'Alpha Class 1', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now()]);
        $classB = DB::table('classes')->insertGetId(['school_id' => $schoolB, 'name' => 'Beta Class 1', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now()]);

        $studentA = DB::table('students')->insertGetId([
            'school_id' => $schoolA, 'class_id' => $classA, 'admission' => 'ALP-01',
            'name' => 'Alpha Kid', 'guardian' => 'Alpha Parent', 'phone' => '9111111111',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $studentB = DB::table('students')->insertGetId([
            'school_id' => $schoolB, 'class_id' => $classB, 'admission' => 'BET-01',
            'name' => 'Beta Kid', 'guardian' => 'Beta Parent', 'phone' => '9222222222',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('fees')->insert([
            ['school_id' => $schoolA, 'student_id' => $studentA, 'name' => 'Alpha Fee', 'amount' => 11111, 'day' => now()->toDateString(), 'status' => 'Paid', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolB, 'student_id' => $studentB, 'name' => 'Beta Fee', 'amount' => 22222, 'day' => now()->toDateString(), 'status' => 'Paid', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('erp_activity')->insert([
            ['school_id' => null, 'actor' => 'System', 'event' => 'Legacy Platform Historical Event', 'created_at' => now()],
            ['school_id' => $schoolA, 'actor' => 'Alpha Admin', 'event' => 'Alpha Activity Event', 'created_at' => now()],
            ['school_id' => $schoolB, 'actor' => 'Beta Admin', 'event' => 'Beta Activity Event', 'created_at' => now()],
        ]);

        $superAdmin = User::where('email', 'superadmin@example.com')->firstOrFail();
        $accountantA = User::where('email', 'accountant@example.com')->firstOrFail();
        $accountantA->update(['school_id' => $schoolA]);

        $schoolAdminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $schoolAdminA = User::create([
            'name' => 'Alpha Principal',
            'email' => 'principal.alpha@school.edu',
            'role' => 'School Admin',
            'role_id' => $schoolAdminRoleId,
            'school_id' => $schoolA,
            'status' => 'Active',
            'password' => Hash::make('Password@1234'),
        ]);

        // 1. Accountant A: sees ONLY School A fees & only permitted report tabs
        $this->actingAs($accountantA);
        $this->get(route('suite.reports-360'))
            ->assertOk()
            ->assertSee('Alpha Kid')
            ->assertSee('11,111.00')
            ->assertDontSee('Beta Kid')
            ->assertDontSee('22,222.00')
            ->assertDontSee('?tab=attendance');

        $this->get(route('suite.reports-360', ['tab' => 'attendance']))->assertForbidden();
        $this->get(route('platform.reports.attendance-trends'))->assertForbidden();

        $this->get(route('platform.reports.fee-collections'))
            ->assertOk()
            ->assertSee('Alpha Kid')
            ->assertSee('11,111.00')
            ->assertDontSee('Beta Kid')
            ->assertDontSee('22,222.00');

        $this->get(route('platform.reports.income-expense'))
            ->assertOk()
            ->assertSee('Alpha International')
            ->assertSee('11,111')
            ->assertDontSee('Beta Public')
            ->assertDontSee('22,222');

        // Assistant respects School A context & subject permissions
        $this->post(route('suite.ai-assistant'), ['prompt' => 'Show fees summary'])
            ->assertOk()
            ->assertSee('11,111.00')
            ->assertSee('Alpha International')
            ->assertDontSee('22,222.00');

        $this->post(route('suite.ai-assistant'), ['prompt' => 'Show students count'])
            ->assertOk()
            ->assertSee('not accessible for your role');

        // 2. School A Admin: dashboard activity & notifications show ONLY School A (no School B, no unclassified historical)
        $this->actingAs($schoolAdminA);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Alpha Activity Event')
            ->assertDontSee('Beta Activity Event')
            ->assertDontSee('Legacy Platform Historical Event');

        // 3. Platform Super Admin: authorized platform roll-up sees School A + School B + unclassified historical
        $this->actingAs($superAdmin);
        $this->get(route('suite.reports-360'))
            ->assertOk()
            ->assertSee('Alpha Kid')
            ->assertSee('Beta Kid');

        $this->get(route('platform.reports.income-expense'))
            ->assertOk()
            ->assertSee('Alpha International')
            ->assertSee('Beta Public');

        $this->post(route('suite.ai-assistant'), ['prompt' => 'Show fees summary'])
            ->assertOk()
            ->assertSee('33,333.00');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Alpha Activity Event')
            ->assertSee('Beta Activity Event')
            ->assertSee('Legacy Platform Historical Event');
    }

    public function test_income_expense_report_reconciles_fees_ledger_date_filters_and_csv_export(): void
    {
        app(RolesAndPermissionsSeeder::class)->run(true);

        $schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha International', 'city' => 'Pune', 'email' => 'alpha@ie.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Public', 'city' => 'Mumbai', 'email' => 'beta@ie.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classA = DB::table('classes')->insertGetId(['school_id' => $schoolA, 'name' => 'Alpha 1', 'year' => '2026', 'created_at' => now(), 'updated_at' => now()]);
        $studentA = DB::table('students')->insertGetId([
            'school_id' => $schoolA, 'class_id' => $classA, 'admission' => 'IE-01',
            'name' => 'Alpha Kid', 'guardian' => 'Parent', 'phone' => '9111111111', 'status' => 'Enrolled',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('fees')->insert([
            'school_id' => $schoolA, 'student_id' => $studentA, 'name' => 'Tuition',
            'amount' => 11111.00, 'day' => '2026-12-20', 'status' => 'Paid',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('accounts_ledger')->insert([
            [
                'school_id' => $schoolA,
                'category' => 'Grants',
                'name' => 'Book Fair Grant',
                'entry_type' => 'Income',
                'amount' => 1500.00,
                'entry_date' => '2026-12-20',
                'payment_mode' => 'Bank Transfer',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolA,
                'category' => 'Utilities',
                'name' => 'Electricity Bill',
                'entry_type' => 'Expense',
                'amount' => 2000.00,
                'entry_date' => '2026-12-21',
                'payment_mode' => 'Bank Transfer',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $superAdmin = User::where('role', 'Super Admin')->firstOrFail();

        // Super Admin sees fee_collected (11,111) + ledger_income (1,500) = 12,611.00, expense 2,000.00, net 10,611.00 for School A
        $this->actingAs($superAdmin);
        $this->get(route('platform.reports.income-expense', ['school_id' => $schoolA]))
            ->assertOk()
            ->assertSee('11,111.00')
            ->assertSee('1,500.00')
            ->assertSee('12,611.00')
            ->assertSee('2,000.00')
            ->assertSee('10,611.00')
            ->assertDontSee('<td><strong>Beta Public</strong></td>', false);

        // Date filter matching ledger dates
        $this->get(route('platform.reports.income-expense', [
            'school_id' => $schoolA,
            'start' => '2026-12-20',
            'end' => '2026-12-22',
        ]))->assertOk()
            ->assertSee('1,500.00')
            ->assertSee('2,000.00');

        // CSV export succeeds with filtered rows
        $csv = $this->get(route('platform.reports.income-expense', [
            'school_id' => $schoolA,
            'export' => 'csv',
        ]))->assertOk();
        $this->assertStringContainsString('income-expense-report.csv', (string) $csv->headers->get('content-disposition'));
        $this->assertStringContainsString('Alpha International', $csv->streamedContent());
    }

    public function test_attendance_trends_handles_invalid_date_excludes_deleted_students_and_exports_csv(): void
    {
        app(RolesAndPermissionsSeeder::class)->run(true);

        $schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha Attendance', 'city' => 'Delhi', 'email' => 'alpha@att.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classA = DB::table('classes')->insertGetId([
            'school_id' => $schoolA, 'name' => 'Class 5', 'year' => '2026', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $activeStu = DB::table('students')->insertGetId([
            'school_id' => $schoolA, 'class_id' => $classA, 'admission' => 'ATT-1',
            'name' => 'Active Student', 'guardian' => 'P1', 'phone' => '9000000001', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $deletedStu = DB::table('students')->insertGetId([
            'school_id' => $schoolA, 'class_id' => $classA, 'admission' => 'ATT-2',
            'name' => 'Deleted Student', 'guardian' => 'P2', 'phone' => '9000000002', 'status' => 'Active',
            'deleted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('attendance')->insert([
            ['school_id' => $schoolA, 'student_id' => $activeStu, 'day' => '2026-12-24', 'status' => 'Present', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $schoolA, 'student_id' => $deletedStu, 'day' => '2026-12-24', 'status' => 'Present', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $superAdmin = User::where('role', 'Super Admin')->firstOrFail();
        $this->actingAs($superAdmin);

        // Invalid date falls back cleanly without 500 error
        $this->get(route('platform.reports.attendance-trends', ['date' => 'not-a-date']))->assertOk();

        // Valid date excludes soft-deleted student (1 / 1 = 100%, HEALTHY)
        $this->get(route('platform.reports.attendance-trends', ['school_id' => $schoolA, 'date' => '2026-12-24']))
            ->assertOk()
            ->assertSee('Alpha Attendance')
            ->assertSee('100%')
            ->assertSee('HEALTHY');

        // Unmarked date shows NOT MARKED instead of CRITICAL ABSENTEEISM
        $this->get(route('platform.reports.attendance-trends', ['school_id' => $schoolA, 'date' => '2026-12-10']))
            ->assertOk()
            ->assertSee('NOT MARKED');

        // CSV export succeeds
        $csv = $this->get(route('platform.reports.attendance-trends', [
            'school_id' => $schoolA,
            'date' => '2026-12-24',
            'export' => 'csv',
        ]))->assertOk();
        $this->assertStringContainsString('attendance-trends-2026-12-24.csv', (string) $csv->headers->get('content-disposition'));
        $this->assertStringContainsString('Alpha Attendance', $csv->streamedContent());
    }
}
