<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentProfileSensitiveTabsAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolId;
    private int $studentId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy', 'city' => 'Delhi', 'email' => 'alpha@profile.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classId = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Class 10 - A', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentId = DB::table('students')->insertGetId([
            'school_id' => $this->schoolId, 'class_id' => $classId, 'name' => 'Aarav Sharma',
            'admission' => 'ALP-501', 'guardian' => 'Rajesh Sharma', 'phone' => '9876500001',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('fees')->insert([
            ['school_id' => $this->schoolId, 'student_id' => $this->studentId, 'name' => 'Tuition Fee', 'amount' => 15000, 'day' => now()->toDateString(), 'status' => 'Paid', 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $this->schoolId, 'student_id' => $this->studentId, 'name' => 'Lab Fee', 'amount' => 5000, 'day' => now()->toDateString(), 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $examId = DB::table('exams')->insertGetId([
            'school_id' => $this->schoolId, 'class_id' => $classId, 'name' => 'Mid Term',
            'maximum' => 100, 'day' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('results')->insert([
            'school_id' => $this->schoolId, 'exam_id' => $examId, 'student_id' => $this->studentId,
            'marks' => 85, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('attendance')->insert([
            'school_id' => $this->schoolId, 'student_id' => $this->studentId, 'day' => now()->toDateString(),
            'status' => 'Present', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('health_records')->insert([
            'school_id' => $this->schoolId, 'student_id' => $this->studentId, 'blood_group' => 'AB+',
            'allergies' => 'None', 'checkup_date' => now()->toDateString(), 'notes' => 'Peanut allergy note',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $bookId = DB::table('library')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Algebra Mastery', 'author' => 'Dr. Rao', 'copies' => 3,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('library_issues')->insert([
            'library_id' => $bookId, 'student_id' => $this->studentId, 'issued_at' => now()->toDateString(),
            'due_at' => now()->addWeek()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $hostelId = DB::table('hostels')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Alpha Hostel', 'capacity' => 40, 'occupied' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('hostel_allocations')->insert([
            'hostel_id' => $hostelId, 'student_id' => $this->studentId, 'bed_number' => 'H-12',
            'allocated_at' => now()->toDateString(), 'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_teacher_sees_permitted_academic_tabs_and_is_blocked_from_fees_health_library_hostel(): void
    {
        $teacherRoleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $teacher = User::create([
            'name' => 'Teacher Alpha',
            'email' => 'teacher@profile.test',
            'password' => Hash::make('password123'),
            'role' => 'Teacher',
            'role_id' => $teacherRoleId,
            'school_id' => $this->schoolId,
            'status' => 'Active',
        ]);

        $this->actingAs($teacher);

        $this->get(route('suite.students.profile', $this->studentId))
            ->assertOk()
            ->assertSee('Aarav Sharma')
            ->assertSee('EXAM AVERAGE')
            ->assertSee('85%')
            ->assertSee('tab=exams')
            ->assertSee('tab=attendance')
            ->assertDontSee('TOTAL FEES')
            ->assertDontSee('AMOUNT PAID')
            ->assertDontSee('BALANCE DUE')
            ->assertDontSee('PAYMENT OVERVIEW')
            ->assertDontSee('20,000')
            ->assertDontSee('15,000')
            ->assertDontSee('5,000')
            ->assertDontSee('Health &amp; Medical', false)
            ->assertDontSee('AB+')
            ->assertDontSee('Peanut allergy note')
            ->assertDontSee('Campus Facilities')
            ->assertDontSee('tab=fees')
            ->assertDontSee('tab=health')
            ->assertDontSee('tab=library')
            ->assertDontSee('tab=hostel');

        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'exams']))->assertOk()->assertSee('Mid Term');
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'attendance']))->assertOk()->assertSee('Present');

        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'fees']))->assertForbidden();
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'health']))->assertForbidden();
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'library']))->assertForbidden();
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'hostel']))->assertForbidden();
    }

    public function test_full_school_admin_sees_all_tabs_summaries_and_sensitive_fields(): void
    {
        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $admin = User::create([
            'name' => 'Admin Alpha',
            'email' => 'admin@profile.test',
            'password' => Hash::make('password123'),
            'role' => 'School Admin',
            'role_id' => $adminRoleId,
            'school_id' => $this->schoolId,
            'status' => 'Active',
        ]);

        $this->actingAs($admin);

        $this->get(route('suite.students.profile', $this->studentId))
            ->assertOk()
            ->assertSee('TOTAL FEES')
            ->assertSee('20,000')
            ->assertSee('15,000')
            ->assertSee('5,000')
            ->assertSee('75%')
            ->assertSee('85%')
            ->assertSee('AB+')
            ->assertSee('Peanut allergy note')
            ->assertSee('Alpha Hostel')
            ->assertSee('tab=fees')
            ->assertSee('tab=exams')
            ->assertSee('tab=attendance')
            ->assertSee('tab=health')
            ->assertSee('tab=library')
            ->assertSee('tab=hostel');

        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'fees']))->assertOk()->assertSee('Tuition Fee');
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'health']))->assertOk()->assertSee('Peanut allergy note');
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'library']))->assertOk()->assertSee('Algebra Mastery');
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'hostel']))->assertOk()->assertSee('Alpha Hostel');
    }

    public function test_limited_custom_role_sees_only_permitted_tabs_and_fields(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Library Viewer',
            'slug' => 'library-viewer',
            'scope' => 'school',
            'is_system' => false,
            'description' => 'Students + Library only',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $permIds = DB::table('permissions')->whereIn('slug', ['module.students', 'module.library'])->pluck('id');
        foreach ($permIds as $pid) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId, 'permission_id' => $pid,
            ]);
        }

        $viewer = User::create([
            'name' => 'Library Viewer',
            'email' => 'libviewer@profile.test',
            'password' => Hash::make('password123'),
            'role' => 'Library Viewer',
            'role_id' => $roleId,
            'school_id' => $this->schoolId,
            'status' => 'Active',
        ]);

        $this->actingAs($viewer);

        $this->get(route('suite.students.profile', $this->studentId))
            ->assertOk()
            ->assertSee('Aarav Sharma')
            ->assertSee('tab=library')
            ->assertSee('LIBRARY BOOKS')
            ->assertDontSee('HOSTEL ALLOCATION')
            ->assertDontSee('TOTAL FEES')
            ->assertDontSee('EXAM AVERAGE')
            ->assertDontSee('Health &amp; Medical', false)
            ->assertDontSee('tab=fees')
            ->assertDontSee('tab=exams')
            ->assertDontSee('tab=attendance')
            ->assertDontSee('tab=health')
            ->assertDontSee('tab=hostel');

        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'library']))->assertOk()->assertSee('Algebra Mastery');
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'fees']))->assertForbidden();
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'exams']))->assertForbidden();
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'attendance']))->assertForbidden();
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'health']))->assertForbidden();
        $this->get(route('suite.students.profile', ['id' => $this->studentId, 'tab' => 'hostel']))->assertForbidden();
    }
}
