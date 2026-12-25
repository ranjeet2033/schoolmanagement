<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CertificatesModuleAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $studentA;
    private int $studentA2;
    private int $studentB;
    private User $schoolAdminA;
    private User $studentParentA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Horizon Academy',
            'city' => 'Pune',
            'email' => 'horizon@cert.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Summit Public School',
            'city' => 'Jaipur',
            'email' => 'summit@cert.test',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA,
            'name' => 'Class 10-A',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentA = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA,
            'name' => 'Aarav Kulkarni',
            'admission' => 'ADM-101',
            'guardian' => 'Suresh Kulkarni',
            'phone' => '9800000101',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentA2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA,
            'name' => 'Meera Joshi',
            'admission' => 'ADM-102',
            'guardian' => 'Rakesh Joshi',
            'phone' => '9800000102',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB,
            'name' => 'Class 9-B',
            'year' => '2026–27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->studentB = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB,
            'class_id' => $classB,
            'name' => 'Kabir Rao',
            'admission' => 'ADM-201',
            'guardian' => 'Vikram Rao',
            'phone' => '9800000201',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $schoolAdminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        $studentRoleId = DB::table('roles')->where('name', 'Student / Parent')->value('id');

        $this->schoolAdminA = User::create([
            'name' => 'Admin Horizon',
            'email' => 'admin@horizon.test',
            'password' => Hash::make('password'),
            'role' => 'School Admin',
            'role_id' => $schoolAdminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        $this->studentParentA = User::create([
            'name' => 'Parent Kulkarni',
            'email' => 'parent@horizon.test',
            'password' => Hash::make('password'),
            'role' => 'Student / Parent',
            'role_id' => $studentRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);

        DB::table('student_user_links')->insert([
            'school_id' => $this->schoolA,
            'student_id' => $this->studentA,
            'user_id' => $this->studentParentA->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_school_admin_can_preview_issue_verify_and_revoke_certificates(): void
    {
        $this->actingAs($this->schoolAdminA)
            ->get(route('suite.certificates', [
                'student_id' => $this->studentA,
                'template' => 'Transfer Certificate (TC)',
                'purpose' => 'Higher Studies',
            ]))
            ->assertOk()
            ->assertSee('Aarav Kulkarni')
            ->assertSee('Transfer Certificate (TC)')
            ->assertSee('All institutional dues have been cleared')
            ->assertSee('<svg', false);

        $issueResponse = $this->actingAs($this->schoolAdminA)
            ->post(route('suite.certificates.issue'), [
                'student_id' => $this->studentA,
                'template' => 'Merit Certificate',
                'academic_session' => '2026–27',
                'issue_date' => now()->toDateString(),
                'purpose' => 'First Rank in Science',
                'remarks' => 'Exemplary academic record',
                'signatory' => 'Principal',
            ]);

        $issueResponse->assertRedirect();
        $cert = DB::table('issued_certificates')->where('student_id', $this->studentA)->first();
        $this->assertNotNull($cert);
        $this->assertSame('issued', $cert->status);
        $this->assertSame('Merit Certificate', $cert->template_name);

        // Public QR verification endpoint works without authentication
        auth()->logout();
        $this->get(route('certificate.verify', ['code' => $cert->certificate_code]))
            ->assertOk()
            ->assertSee('Verified Authentic')
            ->assertSee('Aarav Kulkarni')
            ->assertSee($cert->certificate_code);

        // Revoke certificate
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.certificates.revoke', $cert->id))
            ->assertRedirect();

        $this->assertSame('revoked', DB::table('issued_certificates')->where('id', $cert->id)->value('status'));

        auth()->logout();
        $this->get(route('certificate.verify', ['code' => $cert->certificate_code]))
            ->assertOk()
            ->assertSee('Revoked');

        // Unregistered code shows Not Registered
        $this->get(route('certificate.verify', ['code' => 'CERT-DOES-NOT-EXIST']))
            ->assertOk()
            ->assertSee('Not Registered');
    }

    public function test_cross_school_and_student_parent_isolation_enforced(): void
    {
        $this->actingAs($this->schoolAdminA)
            ->post(route('suite.certificates.issue'), [
                'student_id' => $this->studentB,
                'template' => 'Bonafide Student Certificate',
            ])
            ->assertForbidden();

        $this->actingAs($this->studentParentA)
            ->get(route('suite.certificates', ['student_id' => $this->studentA]))
            ->assertForbidden();

        $this->actingAs($this->studentParentA)
            ->post(route('suite.certificates.issue'), [
                'student_id' => $this->studentA,
                'template' => 'Bonafide Student Certificate',
            ])
            ->assertForbidden();
    }
}
