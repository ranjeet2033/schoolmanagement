<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardBirthdaysAndEventsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA;
    private int $classB;
    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy', 'city' => 'Delhi', 'email' => 'alpha@dash.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Academy', 'city' => 'Pune', 'email' => 'beta@dash.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Class 10', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Class 10', 'year' => '2026',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $this->adminA = User::create([
            'name' => 'Alpha Admin',
            'email' => 'admin@dash.test',
            'password' => Hash::make('password123'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_upcoming_events_filter_past_exams_using_school_local_today(): void
    {
        // 2026-12-19 20:00:00 UTC is 2026-12-20 01:30:00 in Asia/Kolkata (school-local today = 2026-12-20).
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 20, 0, 0, 'UTC'));

        DB::table('exams')->insert([
            [
                'school_id' => $this->schoolA,
                'class_id' => $this->classA,
                'name' => 'Past UTC Boundary Exam',
                'day' => '2026-12-19',
                'maximum' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolA,
                'class_id' => $this->classA,
                'name' => 'School Today Exam',
                'day' => '2026-12-20',
                'maximum' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolA,
                'class_id' => $this->classA,
                'name' => 'Future Midterm Exam',
                'day' => '2026-12-25',
                'maximum' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $this->schoolB,
                'class_id' => $this->classB,
                'name' => 'Other School Future Exam',
                'day' => '2026-12-22',
                'maximum' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $res = $this->actingAs($this->adminA)->get(route('dashboard'));
        $res->assertOk();
        $res->assertSee('School Today Exam');
        $res->assertSee('Future Midterm Exam');
        $res->assertDontSee('Past UTC Boundary Exam');
        $res->assertDontSee('Other School Future Exam');
    }

    public function test_birthdays_show_honest_empty_state_when_dob_unavailable_and_never_list_arbitrary_students(): void
    {
        DB::table('students')->insert([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA,
            'name' => 'Arbitrary Student One',
            'admission' => 'ARB-001',
            'guardian' => 'Parent One',
            'phone' => '9000000001',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $res = $this->actingAs($this->adminA)->get(route('dashboard'));
        $res->assertOk();
        $res->assertSee('Student dates of birth are not recorded yet.');
        $res->assertDontSee('Arbitrary Student One');
        $res->assertDontSee('Adm #ARB-001');
    }

    public function test_birthdays_populate_only_matching_supported_dates_and_hide_non_matching_students(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 10, 0, 0, 'Asia/Kolkata'));

        if (!Schema::hasColumn('students', 'dob')) {
            Schema::table('students', function (Blueprint $table) {
                $table->date('dob')->nullable();
            });
        }

        $matchId = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA,
            'name' => 'Birthday Match Student',
            'admission' => 'BDAY-001',
            'guardian' => 'Parent Match',
            'phone' => '9000000002',
            'status' => 'Active',
            'dob' => '2012-12-21',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('students')->insert([
            'school_id' => $this->schoolA,
            'class_id' => $this->classA,
            'name' => 'Non Matching Student',
            'admission' => 'BDAY-002',
            'guardian' => 'Parent Other',
            'phone' => '9000000003',
            'status' => 'Active',
            'dob' => '2012-03-10',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $res = $this->actingAs($this->adminA)->get(route('dashboard'));
        $res->assertOk();
        $res->assertSee('Birthday Match Student');
        $res->assertDontSee('Non Matching Student');

        // Move matching student's DOB out of this week -> honest empty state, no arbitrary student shown
        DB::table('students')->where('id', $matchId)->update(['dob' => '2012-05-15']);

        $emptyRes = $this->actingAs($this->adminA)->get(route('dashboard'));
        $emptyRes->assertOk();
        $emptyRes->assertSee('No birthdays this week.');
        $emptyRes->assertDontSee('Birthday Match Student');
        $emptyRes->assertDontSee('Non Matching Student');
    }
}
