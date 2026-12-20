<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LmsReEnrollmentAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolId;
    private int $studentId;
    private int $courseId;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Alpha Academy', 'city' => 'Delhi', 'email' => 'alpha@lms.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $classId = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Class 10', 'year' => '2026-27',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentId = DB::table('students')->insertGetId([
            'school_id' => $this->schoolId, 'class_id' => $classId, 'name' => 'LMS Scholar',
            'admission' => 'LMS-101', 'guardian' => 'Parent 1', 'phone' => '9000000801',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->courseId = DB::table('online_courses')->insertGetId([
            'school_id' => $this->schoolId, 'name' => 'Algebra 101', 'instructor' => 'Dr. Rao',
            'price' => 0, 'status' => 'Published', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $adminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $this->admin = User::create([
            'name' => 'Admin Alpha', 'email' => 'admin@lms.test', 'password' => Hash::make('password123'),
            'role' => 'School Admin', 'role_id' => $adminRoleId, 'school_id' => $this->schoolId, 'status' => 'Active',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_re_enrollment_preserves_progress_completion_and_original_enrollment_date(): void
    {
        $this->actingAs($this->admin);

        // 1. Initial enrollment on 2026-06-01 09:00:00
        Carbon::setTestNow(Carbon::create(2026, 6, 1, 9, 0, 0));
        $this->post(route('suite.courses.enroll', $this->courseId), [
            'student_id' => $this->studentId,
            'coupon_code' => 'EARLY50',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $initial = DB::table('course_enrollments')
            ->where('online_course_id', $this->courseId)
            ->where('student_id', $this->studentId)
            ->first();
        $this->assertNotNull($initial);
        $this->assertSame(10, (int) $initial->progress_percent);
        $this->assertNull($initial->completed_at);
        $this->assertSame('2026-06-01 09:00:00', $initial->created_at);

        // 2. Complete course on 2026-06-15 14:00:00
        Carbon::setTestNow(Carbon::create(2026, 6, 15, 14, 0, 0));
        $this->post(route('suite.courses.complete', $initial->id))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $completed = DB::table('course_enrollments')->find($initial->id);
        $this->assertSame(100, (int) $completed->progress_percent);
        $this->assertSame('2026-06-15 14:00:00', $completed->completed_at);

        // 3. Repeat enroll 100% complete student on 2026-07-01 12:00:00
        Carbon::setTestNow(Carbon::create(2026, 7, 1, 12, 0, 0));
        $this->post(route('suite.courses.enroll', $this->courseId), [
            'student_id' => $this->studentId,
            'coupon_code' => 'LATE10',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('course_enrollments')->where('online_course_id', $this->courseId)->where('student_id', $this->studentId)->count());
        $afterReEnroll = DB::table('course_enrollments')->find($initial->id);
        $this->assertSame(100, (int) $afterReEnroll->progress_percent);
        $this->assertSame('2026-06-15 14:00:00', $afterReEnroll->completed_at);
        $this->assertSame('2026-06-01 09:00:00', $afterReEnroll->created_at);
        $this->assertSame('EARLY50', $afterReEnroll->coupon_code);

        // 4. Repeat complete call preserves original completed_at
        Carbon::setTestNow(Carbon::create(2026, 7, 5, 16, 0, 0));
        $this->post(route('suite.courses.complete', $initial->id))->assertRedirect();
        $this->assertSame('2026-06-15 14:00:00', DB::table('course_enrollments')->where('id', $initial->id)->value('completed_at'));
    }

    public function test_missing_enrollment_course_and_deleted_student_return_404(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('suite.courses.complete', 999999))->assertNotFound();
        $this->post(route('suite.courses.enroll', 999999), ['student_id' => $this->studentId])->assertNotFound();

        DB::table('students')->where('id', $this->studentId)->update(['deleted_at' => now()]);
        $this->post(route('suite.courses.enroll', $this->courseId), ['student_id' => $this->studentId])->assertNotFound();
    }
}
