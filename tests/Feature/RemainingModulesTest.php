<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RemainingModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_phase_a_to_d_workflows_work_end_to_end(): void
    {
        $this->actingAs(User::factory()->create());

        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Sunrise Public School', 'city' => 'Pune', 'email' => 'sunrise@edu.test',
            'status' => 'Active', 'subdomain' => 'sunrise', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $class1 = DB::table('classes')->insertGetId(['school_id' => $schoolId, 'name' => 'Class 7', 'year' => '2026-27']);
        $class2 = DB::table('classes')->insertGetId(['school_id' => $schoolId, 'name' => 'Class 8', 'year' => '2026-27']);
        $studentId = DB::table('students')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $class1, 'name' => 'Riya Sen',
            'admission' => 'SUN-01', 'guardian' => 'Amit Sen', 'phone' => '9876543210', 'status' => 'Enrolled',
        ]);

        // Phase A: Certificate, LMS Enroll & Complete, CBT Attempt & Auto-Score
        $this->get(route('suite.certificates', ['student_id' => $studentId]))->assertOk()->assertSee('Riya Sen');

        $courseId = DB::table('online_courses')->insertGetId([
            'school_id' => $schoolId, 'name' => 'Math Mastery', 'instructor' => 'Prof. Roy', 'price' => 0, 'status' => 'Published',
        ]);
        $this->post(route('suite.courses.enroll', $courseId), ['student_id' => $studentId])->assertRedirect();
        $enrollId = DB::table('course_enrollments')->value('id');
        $this->post(route('suite.courses.complete', $enrollId))->assertRedirect();
        $this->assertDatabaseHas('course_enrollments', ['id' => $enrollId, 'progress_percent' => 100]);

        $examId = DB::table('online_exams')->insertGetId([
            'school_id' => $schoolId, 'class_id' => $class1, 'name' => 'Math CBT',
            'question_type' => 'MCQ', 'duration_minutes' => 20, 'maximum' => 10, 'exam_date' => now()->toDateString(), 'status' => 'Published',
        ]);
        $qId = DB::table('online_exam_questions')->insertGetId([
            'online_exam_id' => $examId, 'question' => '2+2=?', 'option_a' => '4', 'option_b' => '5', 'correct_option' => 'A', 'marks' => 10,
        ]);
        $this->get(route('suite.exams.attempt', $examId))->assertOk()->assertSee('2+2=?');
        $this->post(route('suite.exams.submit', $examId), ['student_id' => $studentId, 'answers' => [$qId => 'A']])->assertRedirect();
        $this->assertDatabaseHas('online_exam_attempts', ['online_exam_id' => $examId, 'score' => 10]);

        // Phase B: Lab Desk, Room Bookings, Alumni Reunion + Public RSVP
        $labId = DB::table('labs')->insertGetId(['school_id' => $schoolId, 'name' => 'Chem Lab', 'lab_type' => 'Science Lab', 'in_charge' => 'Mr. Das']);
        $this->get(route('suite.lab-desk'))->assertOk();
        $this->post(route('suite.lab-desk.store'), [
            'lab_id' => $labId, 'log_type' => 'Apparatus Issue', 'title' => 'Beaker Set', 'person_name' => 'Riya Sen', 'log_date' => now()->toDateString(),
        ])->assertRedirect();
        $logId = DB::table('lab_logs')->value('id');
        $this->post(route('suite.lab-desk.return', $logId))->assertRedirect();
        $this->assertDatabaseHas('lab_logs', ['id' => $logId, 'status' => 'Returned']);

        $roomId = DB::table('rooms')->insertGetId(['school_id' => $schoolId, 'name' => 'Hall 1', 'room_type' => 'Auditorium', 'capacity' => 120, 'floor' => '1st']);
        $this->get(route('suite.room-bookings'))->assertOk();
        $this->post(route('suite.room-bookings.store'), [
            'room_id' => $roomId, 'requested_by' => 'Teacher', 'purpose' => 'Debate', 'booking_date' => now()->toDateString(), 'time_slot' => '10-11', 'booking_type' => 'Booking',
        ])->assertRedirect();
        $bId = DB::table('room_bookings')->value('id');
        $this->post(route('suite.room-bookings.approve', $bId))->assertRedirect();
        $this->assertDatabaseHas('room_bookings', ['id' => $bId, 'status' => 'Approved']);

        $this->post(route('suite.reunions.store'), [
            'school_id' => $schoolId, 'title' => 'Alumni Meet', 'event_date' => now()->addDays(10)->toDateString(), 'venue' => 'Campus', 'capacity' => 50,
        ])->assertRedirect();
        $slug = DB::table('reunion_events')->value('slug');
        $this->get(route('public.rsvp', $slug))->assertOk()->assertSee('Alumni Meet');
        $this->post(route('public.rsvp.submit', $slug), ['name' => 'Ex Student', 'email' => 'ex@test.com', 'graduation_year' => '2020'])->assertRedirect();
        $rsvpId = DB::table('reunion_rsvps')->value('id');
        $this->post(route('suite.reunions.checkin', $rsvpId))->assertRedirect();
        $this->assertDatabaseHas('reunion_rsvps', ['id' => $rsvpId, 'status' => 'Checked In']);

        // Phase C: Library Issue/Return, Transport Boarding, Hostel, Promotion & Undo, Fee Revert, QR Attendance, Public Website
        $bookId = DB::table('library')->insertGetId(['school_id' => $schoolId, 'name' => 'Physics Vol 1', 'author' => 'HC Verma', 'copies' => 5]);
        $this->get(route('suite.library-issues'))->assertOk();
        $this->post(route('suite.library-issues.store'), ['library_id' => $bookId, 'student_id' => $studentId, 'due_at' => now()->addWeek()->toDateString()])->assertRedirect();
        $issueId = DB::table('library_issues')->value('id');
        $this->post(route('suite.library-issues.return', $issueId))->assertRedirect();

        $routeId = DB::table('transport')->insertGetId(['school_id' => $schoolId, 'name' => 'Route A', 'vehicle' => 'MH-12-01', 'driver' => 'Raju']);
        $this->get(route('suite.transport-boarding'))->assertOk();
        $this->post(route('suite.transport-boarding.store'), ['transport_id' => $routeId, 'student_id' => $studentId, 'direction' => 'Pickup'])->assertRedirect();

        $hostelId = DB::table('hostels')->insertGetId(['school_id' => $schoolId, 'name' => 'Boys Hostel R1', 'capacity' => 4]);
        $this->get(route('suite.hostel-allocations'))->assertOk();
        $this->post(route('suite.hostel-allocations.store'), ['hostel_id' => $hostelId, 'student_id' => $studentId, 'bed_number' => 'B-1'])->assertRedirect();

        $this->get(route('suite.promotions'))->assertOk();
        $this->post(route('suite.promotions.store'), ['school_id' => $schoolId, 'from_class_id' => $class1, 'to_class_id' => $class2])->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $studentId, 'class_id' => $class2]);
        $promoId = DB::table('student_promotions')->value('id');
        $this->post(route('suite.promotions.undo', $promoId))->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $studentId, 'class_id' => $class1]);

        $feeId = DB::table('fees')->insertGetId(['school_id' => $schoolId, 'student_id' => $studentId, 'name' => 'Tuition', 'amount' => 1000, 'day' => now()->toDateString(), 'status' => 'Paid']);
        $this->post(route('suite.fees.revert', $feeId), ['reason' => 'Cheque bounced'])->assertRedirect();
        $this->assertDatabaseHas('fees', ['id' => $feeId, 'status' => 'Pending', 'revert_reason' => 'Cheque bounced']);

        $this->get(route('suite.smart-attendance'))->assertOk();
        $this->post(route('suite.smart-attendance.checkin'), ['admission' => 'SUN-01', 'punch_mode' => 'QR'])->assertRedirect();
        $this->assertDatabaseHas('attendance', ['student_id' => $studentId, 'status' => 'Present']);

        $this->get(route('public.website', 'sunrise'))->assertOk()->assertSee('Sunrise Public School');

        // Phase D: Import Dry-Run & Save 360 Report View
        $this->post(route('suite.import-hub.dry-run'), [
            'school_id' => $schoolId, 'module' => 'classes', 'csv_data' => "name,year\nClass 9,2026-27",
        ])->assertOk()->assertSee('Dry Run Preview');

        $this->post(route('suite.reports-360.save-view'), ['name' => 'Pending Fees Q4', 'report_tab' => 'fees'])->assertRedirect();
        $this->assertDatabaseHas('saved_report_views', ['name' => 'Pending Fees Q4']);
    }
}
