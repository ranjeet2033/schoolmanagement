<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuiteAcademicOperationsIsolationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private int $schoolA;
    private int $schoolB;
    private int $classA1;
    private int $classA2;
    private int $classB1;
    private int $classB2;
    private int $studentA1;
    private int $studentA2;
    private int $studentB1;
    private int $staffA;
    private int $staffB;
    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->schoolA = DB::table('schools')->insertGetId([
            'name' => 'Alpha International', 'city' => 'Delhi', 'email' => 'alpha@suite.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->schoolB = DB::table('schools')->insertGetId([
            'name' => 'Beta Public', 'city' => 'Pune', 'email' => 'beta@suite.test', 'status' => 'Active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->classA1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Class 1', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classA2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Class 2', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB1 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 1', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->classB2 = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Class 2', 'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->studentA1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Alpha Student One',
            'admission' => 'ALP-101', 'guardian' => 'Parent A1', 'phone' => '9000000001',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentA2 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolA, 'class_id' => $this->classA1, 'name' => 'Alpha Peer Student',
            'admission' => 'ALP-102', 'guardian' => 'Parent A2', 'phone' => '9000000002',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->studentB1 = DB::table('students')->insertGetId([
            'school_id' => $this->schoolB, 'class_id' => $this->classB1, 'name' => 'Beta Student One',
            'admission' => 'BET-201', 'guardian' => 'Parent B1', 'phone' => '9000000003',
            'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->staffA = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Staff One', 'email' => 'staffa@alpha.test',
            'position' => 'Teacher', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->staffB = DB::table('staff')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Staff One', 'email' => 'staffb@beta.test',
            'position' => 'Teacher', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $schoolAdminRoleId = DB::table('roles')->where('slug', 'school-admin')->value('id');
        $this->adminA = User::create([
            'name' => 'School A Admin',
            'email' => 'admina@alpha.test',
            'password' => Hash::make('password123'),
            'role' => 'School Admin',
            'role_id' => $schoolAdminRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
    }

    public function test_academic_and_lms_workflows_enforce_two_school_isolation(): void
    {
        $courseA = DB::table('online_courses')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Physics', 'instructor' => 'Dr. Alpha',
            'price' => 0, 'status' => 'Published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $courseB = DB::table('online_courses')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Chemistry', 'instructor' => 'Dr. Beta',
            'price' => 0, 'status' => 'Published', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $enrollB = DB::table('course_enrollments')->insertGetId([
            'online_course_id' => $courseB, 'student_id' => $this->studentB1, 'progress_percent' => 20,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $leadA = DB::table('leads')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Lead', 'phone' => '8888888801', 'status' => 'New',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $leadB = DB::table('leads')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Lead', 'phone' => '8888888802', 'status' => 'New',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->adminA);

        // Leads convert
        $this->post(route('suite.leads.convert', $leadA))->assertRedirect();
        $this->assertDatabaseHas('leads', ['id' => $leadA, 'status' => 'Converted']);
        $this->post(route('suite.leads.convert', $leadB))->assertForbidden();
        $this->assertDatabaseHas('leads', ['id' => $leadB, 'status' => 'New']);

        // ID Cards (students + staff)
        $this->get(route('suite.id-cards', ['type' => 'students']))
            ->assertOk()->assertSee('Alpha Student One')->assertDontSee('Beta Student One');
        $this->get(route('suite.id-cards', ['type' => 'staff']))
            ->assertOk()->assertSee('Alpha Staff One')->assertDontSee('Beta Staff One');

        // Courses manage, lesson, enroll, complete
        $this->get(route('suite.courses.manage', $courseA))->assertOk()->assertSee('Alpha Physics');
        $this->get(route('suite.courses.manage', $courseB))->assertForbidden();

        $this->post(route('suite.courses.lesson', $courseA), [
            'title' => 'Alpha Lesson 1', 'lesson_type' => 'Video', 'duration_min' => 20,
        ])->assertRedirect();
        $this->assertDatabaseHas('course_lessons', ['online_course_id' => $courseA, 'title' => 'Alpha Lesson 1']);

        $this->post(route('suite.courses.lesson', $courseB), [
            'title' => 'Beta Rogue Lesson', 'lesson_type' => 'Video', 'duration_min' => 20,
        ])->assertForbidden();
        $this->assertDatabaseMissing('course_lessons', ['online_course_id' => $courseB, 'title' => 'Beta Rogue Lesson']);

        $this->post(route('suite.courses.enroll', $courseA), ['student_id' => $this->studentA1])->assertRedirect();
        $enrollA = DB::table('course_enrollments')->where('online_course_id', $courseA)->where('student_id', $this->studentA1)->value('id');
        $this->assertNotNull($enrollA);
        $this->post(route('suite.courses.complete', $enrollA))->assertRedirect();
        $this->assertDatabaseHas('course_enrollments', ['id' => $enrollA, 'progress_percent' => 100]);

        $this->post(route('suite.courses.enroll', $courseA), ['student_id' => $this->studentB1])->assertForbidden();
        $this->post(route('suite.courses.enroll', $courseB), ['student_id' => $this->studentB1])->assertForbidden();
        $this->post(route('suite.courses.complete', $enrollB))->assertForbidden();
        $this->assertDatabaseHas('course_enrollments', ['id' => $enrollB, 'progress_percent' => 20]);

        // Promotions
        $this->get(route('suite.promotions'))
            ->assertOk()
            ->assertSee('Alpha Class 1')
            ->assertDontSee('Beta Class 1')
            ->assertDontSee('Beta Public');

        $this->post(route('suite.promotions.store'), [
            'school_id' => $this->schoolA, 'from_class_id' => $this->classA1, 'to_class_id' => $this->classA2,
        ])->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $this->studentA1, 'class_id' => $this->classA2]);

        $promoA = DB::table('student_promotions')->where('school_id', $this->schoolA)->value('id');
        $this->post(route('suite.promotions.undo', $promoA))->assertRedirect();
        $this->assertDatabaseHas('students', ['id' => $this->studentA1, 'class_id' => $this->classA1]);

        $this->post(route('suite.promotions.store'), [
            'school_id' => $this->schoolB, 'from_class_id' => $this->classB1, 'to_class_id' => $this->classB2,
        ])->assertForbidden();
        $this->post(route('suite.promotions.store'), [
            'school_id' => $this->schoolA, 'from_class_id' => $this->classA1, 'to_class_id' => $this->classB2,
        ])->assertForbidden();

        $promoB = DB::table('student_promotions')->insertGetId([
            'school_id' => $this->schoolB, 'from_class_id' => $this->classB1, 'to_class_id' => $this->classB2,
            'student_ids' => json_encode([$this->studentB1]), 'promoted_by' => 'Seeder',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post(route('suite.promotions.undo', $promoB))->assertForbidden();
        $this->assertDatabaseHas('students', ['id' => $this->studentB1, 'class_id' => $this->classB1]);
    }

    public function test_operations_workspaces_enforce_two_school_isolation_and_public_rsvp_remains_open(): void
    {
        $payrollA = DB::table('payrolls')->insertGetId([
            'school_id' => $this->schoolA, 'staff_id' => $this->staffA, 'name' => '2026-12',
            'basic_salary' => 30000, 'allowances' => 5000, 'deductions' => 1000, 'net_salary' => 34000, 'status' => 'Paid',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $payrollB = DB::table('payrolls')->insertGetId([
            'school_id' => $this->schoolB, 'staff_id' => $this->staffB, 'name' => '2026-12',
            'basic_salary' => 40000, 'allowances' => 5000, 'deductions' => 1000, 'net_salary' => 44000, 'status' => 'Paid',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $walletA = DB::table('canteen_wallets')->insertGetId([
            'school_id' => $this->schoolA, 'student_id' => $this->studentA1, 'balance' => 500, 'daily_limit' => 200,
            'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $walletB = DB::table('canteen_wallets')->insertGetId([
            'school_id' => $this->schoolB, 'student_id' => $this->studentB1, 'balance' => 900, 'daily_limit' => 200,
            'status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $labA = DB::table('labs')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Chemistry Lab', 'lab_type' => 'Science Lab', 'in_charge' => 'Mr. A',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $labB = DB::table('labs')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Physics Lab', 'lab_type' => 'Science Lab', 'in_charge' => 'Mr. B',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $labLogB = DB::table('lab_logs')->insertGetId([
            'lab_id' => $labB, 'log_type' => 'Apparatus Issue', 'title' => 'Beta Microscope',
            'person_name' => 'Beta User', 'log_date' => now()->toDateString(), 'status' => 'Issued',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $roomA = DB::table('rooms')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Auditorium', 'room_type' => 'Hall', 'capacity' => 200,
            'status' => 'Available', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $roomB = DB::table('rooms')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Auditorium', 'room_type' => 'Hall', 'capacity' => 250,
            'status' => 'Available', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $bookingB = DB::table('room_bookings')->insertGetId([
            'room_id' => $roomB, 'requested_by' => 'Beta Staff', 'purpose' => 'Assembly',
            'booking_date' => now()->toDateString(), 'time_slot' => '10:00', 'booking_type' => 'Booking', 'status' => 'Pending',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $bookA = DB::table('library')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Math Book', 'author' => 'Author A', 'copies' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $bookB = DB::table('library')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta History Book', 'author' => 'Author B', 'copies' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $issueB = DB::table('library_issues')->insertGetId([
            'library_id' => $bookB, 'student_id' => $this->studentB1, 'issued_at' => now()->toDateString(),
            'due_at' => now()->addWeek()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $routeA = DB::table('transport')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Route 1', 'vehicle' => 'DL-01', 'driver' => 'Driver A',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $routeB = DB::table('transport')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Route 9', 'vehicle' => 'MH-09', 'driver' => 'Driver B',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $hostelA = DB::table('hostels')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Hostel', 'capacity' => 50, 'occupied' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $hostelB = DB::table('hostels')->insertGetId([
            'school_id' => $this->schoolB, 'name' => 'Beta Hostel', 'capacity' => 50, 'occupied' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $reunionA = DB::table('reunion_events')->insertGetId([
            'school_id' => $this->schoolA, 'title' => 'Alpha Alumni 2026', 'slug' => 'alpha-alumni-2026',
            'event_date' => now()->addMonth()->toDateString(), 'venue' => 'Alpha Hall', 'capacity' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $reunionB = DB::table('reunion_events')->insertGetId([
            'school_id' => $this->schoolB, 'title' => 'Beta Alumni 2026', 'slug' => 'beta-alumni-2026',
            'event_date' => now()->addMonth()->toDateString(), 'venue' => 'Beta Hall', 'capacity' => 100,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $rsvpB = DB::table('reunion_rsvps')->insertGetId([
            'reunion_event_id' => $reunionB, 'name' => 'Beta Alumnus', 'email' => 'alum@beta.test',
            'graduation_year' => '2018', 'status' => 'Confirmed', 'pass_code' => 'PASS-BETA',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $feeB = DB::table('fees')->insertGetId([
            'school_id' => $this->schoolB, 'student_id' => $this->studentB1, 'name' => 'Beta Term Fee',
            'amount' => 5000, 'day' => now()->toDateString(), 'status' => 'Paid', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Public RSVP without auth stays open
        $this->get(route('public.rsvp', 'beta-alumni-2026'))->assertOk()->assertSee('Beta Alumni 2026');
        $this->post(route('public.rsvp.submit', 'beta-alumni-2026'), [
            'name' => 'Public Alumnus', 'email' => 'pub@beta.test', 'graduation_year' => '2019',
        ])->assertRedirect();
        $this->assertDatabaseHas('reunion_rsvps', ['reunion_event_id' => $reunionB, 'email' => 'pub@beta.test']);

        $this->actingAs($this->adminA);

        // Payroll slip
        $this->get(route('suite.payrolls.slip', $payrollA))->assertOk()->assertSee('Alpha Staff One');
        $this->get(route('suite.payrolls.slip', $payrollB))->assertForbidden();

        // Canteen POS, charge, topup, items
        $this->get(route('suite.canteen-pos'))->assertOk()->assertSee('Alpha Student One')->assertDontSee('Beta Student One');
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $this->studentA1, 'items_summary' => 'Juice', 'total_amount' => 50, 'payment_mode' => 'Campus Wallet',
        ])->assertRedirect();
        $this->assertDatabaseHas('canteen_wallets', ['id' => $walletA, 'balance' => 450.00]);
        $this->post(route('suite.canteen.charge'), [
            'student_id' => $this->studentB1, 'items_summary' => 'Juice', 'total_amount' => 50, 'payment_mode' => 'Campus Wallet',
        ])->assertForbidden();
        $this->post(route('suite.canteen.topup'), ['wallet_id' => $walletB, 'amount' => 100])->assertForbidden();
        $this->assertDatabaseHas('canteen_wallets', ['id' => $walletB, 'balance' => 900.00]);
        $this->post(route('suite.canteen.items.store'), [
            'school_id' => $this->schoolB, 'name' => 'Beta Burger', 'price' => 40, 'stock' => 10,
        ])->assertForbidden();

        // Lab Desk
        $this->get(route('suite.lab-desk'))->assertOk()->assertSee('Alpha Chemistry Lab')->assertDontSee('Beta Physics Lab');
        $this->post(route('suite.lab-desk.store'), [
            'lab_id' => $labA, 'log_type' => 'Apparatus Issue', 'title' => 'Alpha Beaker',
            'person_name' => 'Alpha Teacher', 'log_date' => now()->toDateString(),
        ])->assertRedirect();
        $logA = DB::table('lab_logs')->where('lab_id', $labA)->value('id');
        $this->post(route('suite.lab-desk.return', $logA))->assertRedirect();
        $this->assertDatabaseHas('lab_logs', ['id' => $logA, 'status' => 'Returned']);
        $this->post(route('suite.lab-desk.store'), [
            'lab_id' => $labB, 'log_type' => 'Apparatus Issue', 'title' => 'Rogue Beaker',
            'person_name' => 'Rogue', 'log_date' => now()->toDateString(),
        ])->assertForbidden();
        $this->post(route('suite.lab-desk.return', $labLogB))->assertForbidden();
        $this->assertDatabaseHas('lab_logs', ['id' => $labLogB, 'status' => 'Issued']);

        // Rooms Finder & Room Bookings
        $this->get(route('suite.rooms-finder'))->assertOk()->assertSee('Alpha Auditorium')->assertDontSee('Beta Auditorium');
        $this->get(route('suite.room-bookings'))->assertOk()->assertSee('Alpha Auditorium')->assertDontSee('Beta Auditorium');
        $this->post(route('suite.room-bookings.store'), [
            'room_id' => $roomA, 'requested_by' => 'Alpha Teacher', 'purpose' => 'Seminar',
            'booking_date' => now()->toDateString(), 'time_slot' => '11:00', 'booking_type' => 'Booking',
        ])->assertRedirect();
        $bookingA = DB::table('room_bookings')->where('room_id', $roomA)->value('id');
        $this->post(route('suite.room-bookings.approve', $bookingA))->assertRedirect();
        $this->assertDatabaseHas('room_bookings', ['id' => $bookingA, 'status' => 'Approved']);
        $this->post(route('suite.room-bookings.store'), [
            'room_id' => $roomB, 'requested_by' => 'Rogue', 'purpose' => 'Rogue',
            'booking_date' => now()->toDateString(), 'time_slot' => '11:00', 'booking_type' => 'Booking',
        ])->assertForbidden();
        $this->post(route('suite.room-bookings.approve', $bookingB))->assertForbidden();
        $this->assertDatabaseHas('room_bookings', ['id' => $bookingB, 'status' => 'Pending']);

        // Reunions & RSVP checkin
        $this->get(route('suite.reunions'))->assertOk()->assertSee('Alpha Alumni 2026')->assertDontSee('Beta Alumni 2026');
        $this->post(route('suite.reunions.store'), [
            'school_id' => $this->schoolB, 'title' => 'Rogue Reunion', 'event_date' => now()->addMonth()->toDateString(),
            'venue' => 'Hall', 'capacity' => 50,
        ])->assertForbidden();
        $this->post(route('suite.reunions.checkin', $rsvpB))->assertForbidden();
        $this->assertDatabaseHas('reunion_rsvps', ['id' => $rsvpB, 'status' => 'Confirmed']);

        // Library Issues
        $this->get(route('suite.library-issues'))
            ->assertOk()->assertSee('Alpha Math Book')->assertDontSee('Beta History Book')->assertDontSee('Beta Student One');
        $this->post(route('suite.library-issues.store'), [
            'library_id' => $bookA, 'student_id' => $this->studentA1, 'due_at' => now()->addWeek()->toDateString(),
        ])->assertRedirect();
        $issueA = DB::table('library_issues')->where('library_id', $bookA)->value('id');
        $this->post(route('suite.library-issues.return', $issueA))->assertRedirect();
        $this->assertNotNull(DB::table('library_issues')->where('id', $issueA)->value('returned_at'));
        $this->post(route('suite.library-issues.store'), [
            'library_id' => $bookA, 'student_id' => $this->studentB1, 'due_at' => now()->addWeek()->toDateString(),
        ])->assertForbidden();
        $this->post(route('suite.library-issues.return', $issueB))->assertForbidden();
        $this->assertNull(DB::table('library_issues')->where('id', $issueB)->value('returned_at'));

        // Transport Boarding
        $this->get(route('suite.transport-boarding'))
            ->assertOk()->assertSee('Alpha Route 1')->assertDontSee('Beta Route 9')->assertDontSee('Beta Student One');
        $this->post(route('suite.transport-boarding.store'), [
            'transport_id' => $routeA, 'student_id' => $this->studentA1, 'direction' => 'Pickup',
        ])->assertRedirect();
        $this->post(route('suite.transport-boarding.store'), [
            'transport_id' => $routeA, 'student_id' => $this->studentB1, 'direction' => 'Pickup',
        ])->assertForbidden();
        $this->post(route('suite.transport-boarding.store'), [
            'transport_id' => $routeB, 'student_id' => $this->studentB1, 'direction' => 'Pickup',
        ])->assertForbidden();

        // Hostel Allocations
        $this->get(route('suite.hostel-allocations'))
            ->assertOk()->assertSee('Alpha Hostel')->assertDontSee('Beta Hostel')->assertDontSee('Beta Student One');
        $this->post(route('suite.hostel-allocations.store'), [
            'hostel_id' => $hostelA, 'student_id' => $this->studentA1, 'bed_number' => 'A-101',
        ])->assertRedirect();
        $this->post(route('suite.hostel-allocations.store'), [
            'hostel_id' => $hostelB, 'student_id' => $this->studentB1, 'bed_number' => 'B-101',
        ])->assertForbidden();
        $this->assertDatabaseHas('hostels', ['id' => $hostelB, 'occupied' => 0]);

        // Smart Attendance & Fee Revert
        DB::table('biometric_logs')->insert([
            ['school_id' => $this->schoolA, 'student_id' => $this->studentA1, 'device_serial' => 'QR-A', 'punch_mode' => 'QR', 'punched_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['school_id' => $this->schoolB, 'student_id' => $this->studentB1, 'device_serial' => 'QR-B', 'punch_mode' => 'QR', 'punched_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->get(route('suite.smart-attendance'))->assertOk()->assertSee('Alpha Student One')->assertDontSee('Beta Student One');
        $this->post(route('suite.smart-attendance.checkin'), ['admission' => 'ALP-101', 'punch_mode' => 'QR'])->assertRedirect();
        $this->post(route('suite.smart-attendance.checkin'), ['admission' => 'BET-201', 'punch_mode' => 'QR'])->assertForbidden();
        $this->post(route('suite.fees.revert', $feeB), ['reason' => 'Cross school'])->assertForbidden();
        $this->assertDatabaseHas('fees', ['id' => $feeB, 'status' => 'Paid']);
    }

    public function test_library_and_transport_learner_views_are_restricted_to_linked_child(): void
    {
        $bookA = DB::table('library')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Science', 'author' => 'Author A', 'copies' => 5,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $routeA = DB::table('transport')->insertGetId([
            'school_id' => $this->schoolA, 'name' => 'Alpha Bus 1', 'vehicle' => 'DL-01', 'driver' => 'Driver A',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('library_issues')->insert([
            ['library_id' => $bookA, 'student_id' => $this->studentA1, 'issued_at' => now()->toDateString(), 'due_at' => now()->addWeek()->toDateString(), 'created_at' => now(), 'updated_at' => now()],
            ['library_id' => $bookA, 'student_id' => $this->studentA2, 'issued_at' => now()->toDateString(), 'due_at' => now()->addWeek()->toDateString(), 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('transport_boardings')->insert([
            ['transport_id' => $routeA, 'student_id' => $this->studentA1, 'boarding_date' => now()->toDateString(), 'direction' => 'Pickup', 'status' => 'Boarded', 'created_at' => now(), 'updated_at' => now()],
            ['transport_id' => $routeA, 'student_id' => $this->studentA2, 'boarding_date' => now()->toDateString(), 'direction' => 'Drop', 'status' => 'Boarded', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $spRoleId = DB::table('roles')->where('slug', 'student-parent')->value('id');
        $parent = User::create([
            'name' => 'Parent of Alpha One',
            'email' => 'parent1@alpha.test',
            'password' => Hash::make('password123'),
            'role' => 'Student / Parent',
            'role_id' => $spRoleId,
            'school_id' => $this->schoolA,
            'status' => 'Active',
        ]);
        DB::table('student_user_links')->insert([
            'user_id' => $parent->id, 'student_id' => $this->studentA1, 'school_id' => $this->schoolA,
            'relationship' => 'Parent', 'verified_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($parent);

        $this->get(route('suite.library-issues'))
            ->assertOk()
            ->assertSee('Alpha Student One')
            ->assertDontSee('Alpha Peer Student');

        $this->get(route('suite.transport-boarding'))
            ->assertOk()
            ->assertSee('Alpha Student One')
            ->assertDontSee('Alpha Peer Student');
    }
}
