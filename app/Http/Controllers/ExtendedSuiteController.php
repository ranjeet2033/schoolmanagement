<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExtendedSuiteController extends Controller
{
    // ─── PHASE A: LMS, CBT ATTEMPT & CERTIFICATE GENERATOR ─────────────────────
    public function courseEnroll(Request $request, int $id)
    {
        DB::table('online_courses')->find($id) ?? abort(404);
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'coupon_code' => 'nullable|string|max:40',
        ]);
        DB::table('course_enrollments')->updateOrInsert(
            ['online_course_id' => $id, 'student_id' => $data['student_id']],
            ['coupon_code' => $data['coupon_code'] ?? null, 'progress_percent' => 10, 'updated_at' => now(), 'created_at' => now()]
        );
        return back()->with('status', 'Student enrolled in course.');
    }

    public function courseComplete(int $enrollmentId)
    {
        DB::table('course_enrollments')->where('id', $enrollmentId)->update([
            'progress_percent' => 100,
            'completed_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', 'Course marked 100% complete — QR certificate unlocked.');
    }

    public function certificateGenerator(Request $request)
    {
        $students = DB::table('students')->whereNull('deleted_at')->orderBy('name')->get();
        $templates = DB::table('ready_templates')->orderBy('title')->get();
        $studentId = $request->integer('student_id') ?: $students->first()?->id;
        $student = $studentId ? DB::table('students')->find($studentId) : null;
        $school = $student ? DB::table('schools')->find($student->school_id) : null;
        $class = $student ? DB::table('classes')->find($student->class_id) : null;
        $selectedTpl = $request->query('template', 'Bonafide Student Certificate');
        return view('suite.certificate-generator', compact('students', 'templates', 'student', 'school', 'class', 'selectedTpl'));
    }

    public function examAttempt(int $id)
    {
        $exam = DB::table('online_exams')->find($id) ?? abort(404);
        $questions = DB::table('online_exam_questions')->where('online_exam_id', $id)->orderBy('id')->get();
        $students = DB::table('students')->where('school_id', $exam->school_id)->whereNull('deleted_at')->get();
        $attempts = DB::table('online_exam_attempts')
            ->join('students', 'students.id', '=', 'online_exam_attempts.student_id')
            ->where('online_exam_id', $id)
            ->select('online_exam_attempts.*', 'students.name as student_name')
            ->latest('online_exam_attempts.id')->get();
        return view('suite.exam-attempt', compact('exam', 'questions', 'students', 'attempts'));
    }

    public function examSubmit(Request $request, int $id)
    {
        $exam = DB::table('online_exams')->find($id) ?? abort(404);
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'answers' => 'required|array',
        ]);
        $questions = DB::table('online_exam_questions')->where('online_exam_id', $id)->get();
        $score = 0;
        $total = 0;
        foreach ($questions as $q) {
            $total += $q->marks;
            if (($data['answers'][$q->id] ?? null) === $q->correct_option) {
                $score += $q->marks;
            }
        }
        DB::table('online_exam_attempts')->insert([
            'online_exam_id' => $id,
            'student_id' => $data['student_id'],
            'score' => $score,
            'total_marks' => $total ?: $exam->maximum,
            'answers' => json_encode($data['answers']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', "CBT Exam submitted! Auto-graded score: {$score} / ".($total ?: $exam->maximum).'.');
    }

    // ─── PHASE B: LAB DESK, ROOM BOOKINGS, ALUMNI REUNIONS, CANTEEN TOPUP ──────
    public function labDesk()
    {
        $labs = DB::table('labs')->orderBy('name')->get();
        $logs = DB::table('lab_logs')->join('labs', 'labs.id', '=', 'lab_logs.lab_id')
            ->select('lab_logs.*', 'labs.name as lab_name')->latest('lab_logs.id')->get();
        return view('suite.lab-desk', compact('labs', 'logs'));
    }

    public function labLogStore(Request $request)
    {
        $data = $request->validate([
            'lab_id' => 'required|exists:labs,id',
            'log_type' => 'required|in:Practical,Apparatus Issue,Incident',
            'title' => 'required|string|max:255',
            'person_name' => 'required|string|max:120',
            'log_date' => 'required|date',
        ]);
        DB::table('lab_logs')->insert($data + [
            'status' => $data['log_type'] === 'Apparatus Issue' ? 'Issued' : ($data['log_type'] === 'Incident' ? 'Open' : 'Completed'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', "{$data['log_type']} recorded.");
    }

    public function labLogReturn(int $id)
    {
        DB::table('lab_logs')->where('id', $id)->update(['status' => 'Returned', 'updated_at' => now()]);
        return back()->with('status', 'Apparatus marked Returned / Resolved.');
    }

    public function roomBookings()
    {
        $rooms = DB::table('rooms')->orderBy('name')->get();
        $bookings = DB::table('room_bookings')->join('rooms', 'rooms.id', '=', 'room_bookings.room_id')
            ->select('room_bookings.*', 'rooms.name as room_name')->latest('room_bookings.id')->get();
        return view('suite.room-bookings', compact('rooms', 'bookings'));
    }

    public function roomBookingStore(Request $request)
    {
        $data = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'requested_by' => 'required|string|max:120',
            'purpose' => 'required|string|max:255',
            'booking_date' => 'required|date',
            'time_slot' => 'required|string|max:60',
            'booking_type' => 'required|in:Booking,Maintenance',
        ]);
        DB::table('room_bookings')->insert($data + ['status' => 'Pending', 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('status', "{$data['booking_type']} request submitted.");
    }

    public function roomBookingApprove(int $id)
    {
        $b = DB::table('room_bookings')->find($id) ?? abort(404);
        DB::table('room_bookings')->where('id', $id)->update([
            'status' => $b->booking_type === 'Maintenance' ? 'Resolved' : 'Approved',
            'updated_at' => now(),
        ]);
        return back()->with('status', 'Room request updated.');
    }

    public function reunions()
    {
        $schools = DB::table('schools')->orderBy('name')->get();
        $events = DB::table('reunion_events')->join('schools', 'schools.id', '=', 'reunion_events.school_id')
            ->select('reunion_events.*', 'schools.name as school_name')->latest('reunion_events.id')->get();
        $rsvps = DB::table('reunion_rsvps')->join('reunion_events', 'reunion_events.id', '=', 'reunion_rsvps.reunion_event_id')
            ->select('reunion_rsvps.*', 'reunion_events.title as event_title')->latest('reunion_rsvps.id')->get();
        return view('suite.reunions', compact('schools', 'events', 'rsvps'));
    }

    public function reunionStore(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'title' => 'required|string|max:255',
            'event_date' => 'required|date',
            'venue' => 'required|string|max:255',
            'capacity' => 'required|integer|min:1',
        ]);
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['title'])).'-'.random_int(100, 999);
        DB::table('reunion_events')->insert($data + ['slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('status', "Reunion event '{$data['title']}' created.");
    }

    public function publicRsvp(string $slug)
    {
        $event = DB::table('reunion_events')->where('slug', $slug)->first() ?? abort(404);
        $school = DB::table('schools')->find($event->school_id);
        return view('suite.public-rsvp', compact('event', 'school'));
    }

    public function publicRsvpSubmit(Request $request, string $slug)
    {
        $event = DB::table('reunion_events')->where('slug', $slug)->first() ?? abort(404);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'graduation_year' => 'required|string|max:10',
        ]);
        $confirmedCount = DB::table('reunion_rsvps')->where('reunion_event_id', $event->id)->where('status', 'Confirmed')->count();
        $status = $confirmedCount >= $event->capacity ? 'Waitlist' : 'Confirmed';
        $pass = 'PASS-'.strtoupper(substr(md5($data['email'].microtime()), 0, 6));
        DB::table('reunion_rsvps')->insert($data + [
            'reunion_event_id' => $event->id,
            'status' => $status,
            'pass_code' => $pass,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', "RSVP {$status}! Your Check-in Pass Code: {$pass}");
    }

    public function rsvpCheckin(int $id)
    {
        DB::table('reunion_rsvps')->where('id', $id)->update(['status' => 'Checked In', 'updated_at' => now()]);
        return back()->with('status', 'Alumnus checked in.');
    }

    public function canteenTopup(Request $request)
    {
        $data = $request->validate([
            'wallet_id' => 'required|exists:canteen_wallets,id',
            'amount' => 'required|numeric|min:1',
        ]);
        DB::table('canteen_wallets')->where('id', $data['wallet_id'])->increment('balance', $data['amount']);
        return back()->with('status', "Wallet topped up by ₹{$data['amount']}.");
    }

    public function canteenItemStore(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'name' => 'required|string|max:120',
            'price' => 'required|numeric|min:1',
            'stock' => 'required|integer|min:0',
            'supplier' => 'nullable|string|max:120',
        ]);
        DB::table('canteen_items')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        return back()->with('status', "Menu item '{$data['name']}' added.");
    }

    // ─── PHASE C: LIBRARY, TRANSPORT, HOSTEL, PROMOTION, QR/BIOMETRIC, WEBSITE ─
    public function libraryIssues()
    {
        $books = DB::table('library')->orderBy('name')->get();
        $students = DB::table('students')->whereNull('deleted_at')->orderBy('name')->get();
        $issues = DB::table('library_issues')
            ->join('library', 'library.id', '=', 'library_issues.library_id')
            ->join('students', 'students.id', '=', 'library_issues.student_id')
            ->select('library_issues.*', 'library.name as book_title', 'students.name as student_name')
            ->latest('library_issues.id')->get();
        return view('suite.library-issues', compact('books', 'students', 'issues'));
    }

    public function libraryIssueStore(Request $request)
    {
        $data = $request->validate([
            'library_id' => 'required|exists:library,id',
            'student_id' => 'required|exists:students,id',
            'isbn' => 'nullable|string|max:60',
            'due_at' => 'required|date',
        ]);
        DB::table('library_issues')->insert($data + [
            'issued_at' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', 'Book issued to student.');
    }

    public function libraryReturn(int $id)
    {
        DB::table('library_issues')->where('id', $id)->update(['returned_at' => now(), 'updated_at' => now()]);
        return back()->with('status', 'Book returned.');
    }

    public function transportBoarding()
    {
        $routes = DB::table('transport')->orderBy('name')->get();
        $students = DB::table('students')->whereNull('deleted_at')->orderBy('name')->get();
        $boardings = DB::table('transport_boardings')
            ->join('transport', 'transport.id', '=', 'transport_boardings.transport_id')
            ->join('students', 'students.id', '=', 'transport_boardings.student_id')
            ->select('transport_boardings.*', 'transport.name as route_name', 'students.name as student_name')
            ->latest('transport_boardings.id')->get();
        return view('suite.transport-boarding', compact('routes', 'students', 'boardings'));
    }

    public function transportBoardStore(Request $request)
    {
        $data = $request->validate([
            'transport_id' => 'required|exists:transport,id',
            'student_id' => 'required|exists:students,id',
            'direction' => 'required|in:Pickup,Drop',
        ]);
        DB::table('transport_boardings')->insert($data + [
            'boarding_date' => now()->toDateString(),
            'status' => 'Boarded',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', 'Boarding marked.');
    }

    public function hostelAllocations()
    {
        $hostels = DB::table('hostels')->orderBy('name')->get();
        $students = DB::table('students')->whereNull('deleted_at')->orderBy('name')->get();
        $allocations = DB::table('hostel_allocations')
            ->join('hostels', 'hostels.id', '=', 'hostel_allocations.hostel_id')
            ->join('students', 'students.id', '=', 'hostel_allocations.student_id')
            ->select('hostel_allocations.*', 'hostels.name as hostel_name', 'students.name as student_name')
            ->latest('hostel_allocations.id')->get();
        return view('suite.hostel-allocations', compact('hostels', 'students', 'allocations'));
    }

    public function hostelAllocate(Request $request)
    {
        $data = $request->validate([
            'hostel_id' => 'required|exists:hostels,id',
            'student_id' => 'required|exists:students,id',
            'bed_number' => 'required|string|max:30',
        ]);
        DB::table('hostel_allocations')->insert($data + [
            'allocated_at' => now()->toDateString(),
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('hostels')->where('id', $data['hostel_id'])->increment('occupied');
        return back()->with('status', 'Hostel bed allocated.');
    }

    public function promotions()
    {
        $schools = DB::table('schools')->orderBy('name')->get();
        $classes = DB::table('classes')->orderBy('name')->get();
        $history = DB::table('student_promotions')
            ->join('classes as fc', 'fc.id', '=', 'student_promotions.from_class_id')
            ->join('classes as tc', 'tc.id', '=', 'student_promotions.to_class_id')
            ->select('student_promotions.*', 'fc.name as from_class', 'tc.name as to_class')
            ->latest('student_promotions.id')->get();
        return view('suite.promotions', compact('schools', 'classes', 'history'));
    }

    public function promoteStore(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'from_class_id' => 'required|exists:classes,id',
            'to_class_id' => 'required|exists:classes,id|different:from_class_id',
        ]);
        $studentIds = DB::table('students')->where('school_id', $data['school_id'])
            ->where('class_id', $data['from_class_id'])->whereNull('deleted_at')->pluck('id')->all();
        if (empty($studentIds)) {
            return back()->withErrors(['promotion' => 'No active students found in the source class.']);
        }
        DB::table('students')->whereIn('id', $studentIds)->update(['class_id' => $data['to_class_id'], 'updated_at' => now()]);
        DB::table('student_promotions')->insert($data + [
            'student_ids' => json_encode($studentIds),
            'promoted_by' => Auth::user()->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', 'Promoted '.count($studentIds).' students to target class.');
    }

    public function promoteUndo(int $id)
    {
        $p = DB::table('student_promotions')->find($id) ?? abort(404);
        if (!$p->undone_at) {
            $ids = json_decode($p->student_ids, true) ?: [];
            if (!empty($ids)) {
                DB::table('students')->whereIn('id', $ids)->update(['class_id' => $p->from_class_id, 'updated_at' => now()]);
            }
            DB::table('student_promotions')->where('id', $id)->update(['undone_at' => now()]);
        }
        return back()->with('status', 'Student promotion undone.');
    }

    public function feeRevert(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        DB::table('fees')->where('id', $id)->update([
            'status' => 'Pending',
            'revert_reason' => $data['reason'],
            'updated_at' => now(),
        ]);
        return back()->with('status', "Fee #{$id} reverted to Pending (Reason: {$data['reason']}).");
    }

    public function smartAttendance()
    {
        $students = DB::table('students')->whereNull('deleted_at')->orderBy('name')->get();
        $devices = DB::table('biometric_devices')->orderBy('name')->get();
        $logs = DB::table('biometric_logs')
            ->leftJoin('students', 'students.id', '=', 'biometric_logs.student_id')
            ->select('biometric_logs.*', 'students.name as student_name')
            ->latest('biometric_logs.id')->limit(30)->get();
        return view('suite.smart-attendance', compact('students', 'devices', 'logs'));
    }

    public function qrCheckin(Request $request)
    {
        $data = $request->validate([
            'admission' => 'required|string',
            'punch_mode' => 'required|in:QR,Fingerprint,Face',
        ]);
        $student = DB::table('students')->where('admission', $data['admission'])->whereNull('deleted_at')->first();
        if (!$student) {
            return back()->withErrors(['qr' => "Student admission '{$data['admission']}' not found."]);
        }
        DB::table('biometric_logs')->insert([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'device_serial' => $data['punch_mode'].'-GATE-01',
            'punch_mode' => $data['punch_mode'],
            'punched_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('attendance')->updateOrInsert(
            ['student_id' => $student->id, 'day' => today('Asia/Kolkata')->toDateString()],
            ['school_id' => $student->school_id, 'status' => 'Present', 'created_at' => now(), 'updated_at' => now()]
        );
        return back()->with('status', "{$student->name} marked Present via {$data['punch_mode']}.");
    }

    public function publicWebsite(string $subdomain)
    {
        $school = DB::table('schools')->where('subdomain', $subdomain)->first() ?? abort(404);
        $pages = DB::table('school_pages')->where('school_id', $school->id)->where('status', 'Published')->get();
        $notices = DB::table('notices')->where('school_id', $school->id)->latest('day')->limit(5)->get();
        return view('suite.public-website', compact('school', 'pages', 'notices'));
    }

    // ─── PHASE D: IMPORT DRY-RUN & 360 REPORT SAVED VIEWS ──────────────────────
    public function importDryRun(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'module' => 'required|in:students,staff,classes',
            'csv_data' => 'required|string',
        ]);
        $lines = array_values(array_filter(array_map('trim', explode("\n", $data['csv_data']))));
        $preview = [];
        foreach ($lines as $idx => $line) {
            $cols = str_getcsv($line);
            if ($idx === 0 && str_contains(strtolower($cols[0] ?? ''), 'name')) continue;
            $preview[] = ['cols' => $cols, 'valid' => !empty($cols[0])];
        }
        $schools = DB::table('schools')->orderBy('name')->get();
        $batches = DB::table('import_batches')->join('schools', 'schools.id', '=', 'import_batches.school_id')
            ->select('import_batches.*', 'schools.name as school_name')->latest('import_batches.id')->limit(20)->get();
        return view('suite.import-hub', [
            'schools' => $schools,
            'batches' => $batches,
            'dryRun' => $preview,
            'draft' => $data,
        ]);
    }

    public function saveReportView(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'report_tab' => 'required|string|max:40',
            'filters_query' => 'nullable|string|max:255',
        ]);
        DB::table('saved_report_views')->insert($data + [
            'created_by' => Auth::user()->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', "Saved 360° report view '{$data['name']}'.");
    }

    // ─── FINANCE & FEES WORKSPACE ─────────────────────────────────────────────
    private function activeSchoolId(): ?int
    {
        if ($imp = session('impersonating_school_id')) {
            return (int) $imp;
        }
        $user = Auth::user();
        if ($user && !$user->isSuperAdmin() && !$user->hasPermission('platform.schools') && $user->school_id) {
            return (int) $user->school_id;
        }
        return DB::table('schools')->orderBy('id')->value('id');
    }

    public function feesWorkspace(Request $request)
    {
        $sid = $this->activeSchoolId();
        $school = $sid ? DB::table('schools')->find($sid) : null;
        $tab = $request->query('tab', 'dashboard');
        $writeOnlyTabs = ['collect', 'transactions', 'online', 'assign', 'carry-forward', 'groups', 'discounts', 'types', 'due-slip', 'due-history', 'audit', 'import', 'late-fines'];
        if (in_array($tab, $writeOnlyTabs, true) && !Auth::user()?->hasPermission('records.write')) {
            abort(403, 'You do not have permission to access this fee operation.');
        }
        $classFilter = $request->integer('class_id');
        $q = trim((string) $request->query('q', ''));
        $studentScopeId = Auth::user()?->linkedStudentId();

        $baseFees = DB::table('fees')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
            ->when($studentScopeId !== null, fn ($qr) => $qr->where('fees.student_id', $studentScopeId));
        $totalAssigned = (float) (clone $baseFees)->sum('amount');
        $totalCollected = (float) (clone $baseFees)->where('status', 'Paid')->sum('amount');
        $totalDue = (float) (clone $baseFees)->where('status', 'Pending')->sum('amount');
        $today = now('Asia/Kolkata')->toDateString();
        $collectedToday = (float) (clone $baseFees)->where('status', 'Paid')->whereDate('day', $today)->sum('amount');
        $collectionPct = $totalAssigned > 0 ? round(($totalCollected / $totalAssigned) * 100, 1) : 0;

        $trendSeries = [];
        for ($i = 14; $i >= 0; $i--) {
            $d = now('Asia/Kolkata')->subDays($i);
            $amt = (float) (clone $baseFees)->where('status', 'Paid')->whereDate('day', $d->toDateString())->sum('amount');
            $trendSeries[] = ['label' => $d->format('d M'), 'value' => $amt];
        }

        $topDefaulters = DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
            ->when($studentScopeId !== null, fn ($qr) => $qr->where('fees.student_id', $studentScopeId))
            ->where('fees.status', 'Pending')
            ->selectRaw('students.id as student_id, students.name as student_name, students.admission, classes.name as class_name, MIN(fees.day) as earliest_due, SUM(fees.amount) as due_total, COUNT(fees.id) as due_count')
            ->groupBy('students.id', 'students.name', 'students.admission', 'classes.name')
            ->orderByDesc('due_total')
            ->limit(10)
            ->get();

        $classBreakdown = DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
            ->when($studentScopeId !== null, fn ($qr) => $qr->where('fees.student_id', $studentScopeId))
            ->selectRaw("COALESCE(classes.name, 'Unassigned') as class_name, SUM(CASE WHEN fees.status = 'Paid' THEN fees.amount ELSE 0 END) as paid_total, SUM(CASE WHEN fees.status = 'Pending' THEN fees.amount ELSE 0 END) as due_total")
            ->groupBy('classes.name')
            ->get();

        $recentTx = DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
            ->when($studentScopeId !== null, fn ($qr) => $qr->where('fees.student_id', $studentScopeId))
            ->where('fees.status', 'Paid')
            ->select('fees.*', 'students.name as student_name', 'students.admission')
            ->orderByDesc('fees.id')
            ->limit(8)
            ->get();

        $classes = DB::table('classes')->when($sid, fn ($qr) => $qr->where('school_id', $sid))->orderBy('name')->get();
        $students = DB::table('students')
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->when($studentScopeId !== null, fn ($qr) => $qr->where('id', $studentScopeId))
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        $dueFilter = $request->query('due_filter', 'all');
        $historyMonth = trim((string) $request->query('month', ''));
        $historyYear = $request->integer('year');
        $studentsWithDueQuery = DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
            ->when($studentScopeId !== null, fn ($qr) => $qr->where('fees.student_id', $studentScopeId))
            ->where('fees.status', 'Pending')
            ->when($dueFilter === 'overdue', fn ($qr) => $qr->whereDate('fees.day', '<', $today))
            ->when($dueFilter === 'month', fn ($qr) => $qr->whereMonth('fees.day', now('Asia/Kolkata')->month)->whereYear('fees.day', now('Asia/Kolkata')->year))
            ->when($dueFilter === 'week', fn ($qr) => $qr->whereBetween('fees.day', [$today, now('Asia/Kolkata')->addDays(7)->toDateString()]))
            ->when($tab === 'due-history' && $historyMonth !== '', fn ($qr) => $qr->whereMonth('fees.day', \Illuminate\Support\Carbon::parse("1 {$historyMonth}")->month))
            ->when($tab === 'due-history' && $historyYear > 0, fn ($qr) => $qr->whereYear('fees.day', $historyYear))
            ->when($classFilter > 0, fn ($qr) => $qr->where('students.class_id', $classFilter))
            ->when($q !== '', fn ($qr) => $qr->where(fn ($sub) => $sub->whereLike('students.name', "%{$q}%")->orWhereLike('students.admission', "%{$q}%")))
            ->selectRaw('students.id as student_id, students.name as student_name, students.admission, students.guardian, students.phone, classes.name as class_name, COUNT(fees.id) as fee_groups_count, MIN(fees.day) as min_due, MAX(fees.day) as max_due, SUM(fees.amount) as due_total')
            ->groupBy('students.id', 'students.name', 'students.admission', 'students.guardian', 'students.phone', 'classes.name')
            ->orderByDesc('due_total');
        $studentsWithDue = $studentsWithDueQuery->get();

        $dueStudentIds = $studentsWithDue->pluck('student_id')->all();
        $perStudentTotals = !empty($dueStudentIds)
            ? DB::table('fees')->whereIn('student_id', $dueStudentIds)
                ->selectRaw("student_id, SUM(amount) as total_amt, SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END) as paid_amt")
                ->groupBy('student_id')->get()->keyBy('student_id')
            : collect();
        foreach ($studentsWithDue as $st) {
            $t = $perStudentTotals->get($st->student_id);
            $st->total_amount = (float) ($t->total_amt ?? $st->due_total);
            $st->paid_amount = (float) ($t->paid_amt ?? 0);
        }
        $dueDemandTotal = (float) $studentsWithDue->sum('total_amount');
        $duePaidSoFar = (float) $studentsWithDue->sum('paid_amount');
        $dueStillOutstanding = (float) $studentsWithDue->sum('due_total');

        $feeTypesSummary = DB::table('fees')
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->selectRaw("name, COUNT(*) as item_count, SUM(amount) as total_amount, SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END) as paid_amount, SUM(CASE WHEN status = 'Pending' THEN amount ELSE 0 END) as due_amount")
            ->groupBy('name')
            ->orderByDesc('total_amount')
            ->get();

        $lateFineRules = DB::table('late_fine_rules')->when($sid, fn ($qr) => $qr->where('school_id', $sid))->get();
        $auditLogs = DB::table('erp_activity')
            ->where(fn ($qr) => $qr->whereLike('event', '%Fee%')->orWhereLike('event', '%fee%'))
            ->latest('id')
            ->limit(25)
            ->get();

        $perPage = $request->integer('per_page', 20);
        if (!in_array($perPage, [10, 20, 25, 50, 100], true)) {
            $perPage = 20;
        }
        $allFees = DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
            ->when($studentScopeId !== null, fn ($qr) => $qr->where('fees.student_id', $studentScopeId))
            ->when($tab === 'due', fn ($qr) => $qr->where('fees.status', 'Pending'))
            ->when($request->filled('from'), fn ($qr) => $qr->whereDate('fees.day', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($qr) => $qr->whereDate('fees.day', '<=', $request->query('to')))
            ->when($request->filled('status_filter') && $request->query('status_filter') !== 'all', fn ($qr) => $qr->where('fees.status', $request->query('status_filter')))
            ->when($classFilter > 0, fn ($qr) => $qr->where('students.class_id', $classFilter))
            ->when($q !== '', fn ($qr) => $qr->where(fn ($sub) => $sub->whereLike('students.name', "%{$q}%")->orWhereLike('students.admission', "%{$q}%")->orWhereLike('fees.name', "%{$q}%")))
            ->select('fees.*', 'students.name as student_name', 'students.admission', 'students.phone', 'classes.name as class_name')
            ->orderByDesc('fees.id')
            ->paginate($perPage)
            ->withQueryString();

        $assignClassId = $classFilter ?: ($classes->first()->id ?? null);
        $assignFeeStatus = $request->query('fee_status', 'all');
        $assignStudentsAll = $assignClassId
            ? DB::table('students')->where('class_id', $assignClassId)->when($sid, fn ($qr) => $qr->where('school_id', $sid))->whereNull('deleted_at')->orderBy('name')->get()
            : collect();
        $assignAllIds = $assignStudentsAll->pluck('id')->all();
        $assignStats = !empty($assignAllIds)
            ? DB::table('fees')->whereIn('student_id', $assignAllIds)
                ->selectRaw("student_id, COUNT(*) as items_count, SUM(amount) as billed, SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END) as paid, SUM(CASE WHEN status = 'Pending' THEN amount ELSE 0 END) as due")
                ->groupBy('student_id')->get()->keyBy('student_id')
            : collect();
        $assignStudents = $assignStudentsAll->filter(function ($st) use ($assignFeeStatus, $assignStats) {
            $cnt = $assignStats->get($st->id)->items_count ?? 0;
            if ($assignFeeStatus === 'has_fees') return $cnt > 0;
            if ($assignFeeStatus === 'no_fees') return $cnt === 0;
            return true;
        })->values();
        $assignStudentFees = !empty($assignAllIds)
            ? DB::table('fees')->whereIn('student_id', $assignAllIds)->orderBy('day')->get()->groupBy('student_id')
            : collect();
        $assignUnassignLogs = DB::table('erp_activity')
            ->where(fn ($qr) => $qr->whereLike('event', '%Unassign%')->orWhereLike('event', '%Revert%'))
            ->latest('id')
            ->limit(25)
            ->get();

        $classSlipGroups = DB::table('classes')
            ->leftJoin('students', function ($j) {
                $j->on('students.class_id', '=', 'classes.id')->whereNull('students.deleted_at');
            })
            ->when($sid, fn ($qr) => $qr->where('classes.school_id', $sid))
            ->selectRaw('classes.id, classes.name, COUNT(students.id) as student_count')
            ->groupBy('classes.id', 'classes.name')
            ->orderBy('classes.name')
            ->get();

        $importBatches = DB::table('import_batches')
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->latest('id')->limit(10)->get();

        $selectedStudent = null;
        $studentFees = collect();
        if ($request->integer('student_id') > 0) {
            $selectedStudent = DB::table('students')
                ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
                ->where('students.id', $request->integer('student_id'))
                ->when($sid, fn ($qr) => $qr->where('students.school_id', $sid))
                ->select('students.*', 'classes.name as class_name')
                ->first();
            if ($selectedStudent) {
                $studentFees = DB::table('fees')
                    ->where('student_id', $selectedStudent->id)
                    ->orderBy('day')
                    ->get();
            }
        }

        return view('suite.fees-workspace', compact(
            'school', 'tab', 'totalAssigned', 'totalCollected', 'totalDue', 'collectedToday', 'collectionPct',
            'trendSeries', 'topDefaulters', 'classBreakdown', 'recentTx', 'classes', 'students',
            'studentsWithDue', 'dueDemandTotal', 'duePaidSoFar', 'dueStillOutstanding',
            'feeTypesSummary', 'lateFineRules', 'auditLogs', 'allFees', 'selectedStudent', 'studentFees',
            'assignClassId', 'assignFeeStatus', 'assignStudents', 'assignStats', 'assignStudentFees', 'assignUnassignLogs', 'classSlipGroups', 'importBatches'
        ));
    }

    public function feesCollect(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'fee_ids' => 'required|array|min:1',
            'fee_ids.*' => 'integer|exists:fees,id',
        ]);
        $sid = $this->activeSchoolId();

        $updated = DB::table('fees')
            ->whereIn('id', $data['fee_ids'])
            ->where('student_id', $data['student_id'])
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->where('status', 'Pending')
            ->update([
                'status' => 'Paid',
                'day' => now('Asia/Kolkata')->toDateString(),
                'updated_at' => now(),
            ]);

        DB::table('erp_activity')->insert([
            'actor' => Auth::user()->name,
            'event' => "Collected {$updated} fee item(s) for student #{$data['student_id']}",
            'created_at' => now(),
        ]);

        return redirect()->route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $data['student_id']])
            ->with('status', "Collected {$updated} fee item(s) successfully.");
    }

    public function feesAssign(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'amount' => 'required|numeric|min:1',
            'day' => 'required|date',
            'class_id' => 'nullable|integer|exists:classes,id',
            'student_id' => 'nullable|integer|exists:students,id',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'integer|exists:students,id',
        ]);
        $sid = $this->activeSchoolId();

        $targetStudents = collect();
        if (!empty($data['student_ids'])) {
            $targetStudents = DB::table('students')->whereIn('id', $data['student_ids'])->when($sid, fn ($qr) => $qr->where('school_id', $sid))->get();
        } elseif (!empty($data['student_id'])) {
            $targetStudents = DB::table('students')->where('id', $data['student_id'])->when($sid, fn ($qr) => $qr->where('school_id', $sid))->get();
        } elseif (!empty($data['class_id'])) {
            $targetStudents = DB::table('students')->where('class_id', $data['class_id'])->when($sid, fn ($qr) => $qr->where('school_id', $sid))->whereNull('deleted_at')->get();
        }

        $count = 0;
        foreach ($targetStudents as $st) {
            DB::table('fees')->insert([
                'school_id' => $st->school_id,
                'student_id' => $st->id,
                'name' => $data['name'],
                'amount' => $data['amount'],
                'day' => $data['day'],
                'status' => 'Pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $count++;
        }

        DB::table('erp_activity')->insert([
            'actor' => Auth::user()->name,
            'event' => "Assigned '{$data['name']}' to {$count} student(s)",
            'created_at' => now(),
        ]);

        return redirect()->route('suite.fees.workspace', ['tab' => 'collect'])
            ->with('status', "Assigned '{$data['name']}' (₹" . number_format((float) $data['amount'], 2) . ") to {$count} student(s).");
    }

    public function feesUnassign(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'class_id' => 'nullable|integer|exists:classes,id',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
        ]);
        $sid = $this->activeSchoolId();

        $allowedStudentIds = DB::table('students')
            ->whereIn('id', $data['student_ids'])
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->pluck('id')
            ->all();

        $removed = 0;
        $skippedPaid = 0;
        if (!empty($allowedStudentIds)) {
            $skippedPaid = DB::table('fees')
                ->whereIn('student_id', $allowedStudentIds)
                ->where('name', $data['name'])
                ->where('status', 'Paid')
                ->count();
            $removed = DB::table('fees')
                ->whereIn('student_id', $allowedStudentIds)
                ->where('name', $data['name'])
                ->where('status', 'Pending')
                ->delete();
        }

        DB::table('erp_activity')->insert([
            'actor' => Auth::user()->name,
            'event' => "Unassigned '{$data['name']}' from {$removed} pending item(s)" . ($skippedPaid > 0 ? " ({$skippedPaid} paid skipped)" : ''),
            'created_at' => now(),
        ]);

        $msg = "Unassigned '{$data['name']}' ({$removed} pending item(s) removed).";
        if ($skippedPaid > 0) {
            $msg .= " {$skippedPaid} already-paid item(s) were protected.";
        }

        return redirect()->route('suite.fees.workspace', [
            'tab' => 'assign',
            'class_id' => $data['class_id'] ?? null,
        ])->with('status', $msg);
    }

    public function feesCarryForward(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'day' => 'required|date',
            'amounts' => 'required|array',
            'amounts.*' => 'nullable|numeric|min:0',
        ]);
        $sid = $this->activeSchoolId();
        $count = 0;
        foreach ($data['amounts'] as $studentId => $amt) {
            $val = (float) $amt;
            if ($val <= 0) continue;
            $st = DB::table('students')->where('id', (int) $studentId)->when($sid, fn ($qr) => $qr->where('school_id', $sid))->first();
            if (!$st) continue;
            DB::table('fees')->insert([
                'school_id' => $st->school_id,
                'student_id' => $st->id,
                'name' => $data['name'],
                'amount' => $val,
                'day' => $data['day'],
                'status' => 'Pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $count++;
        }
        DB::table('erp_activity')->insert([
            'actor' => Auth::user()->name,
            'event' => "Bulk fee entry '{$data['name']}' saved for {$count} student(s)",
            'created_at' => now(),
        ]);
        return redirect()->route('suite.fees.workspace', [
            'tab' => 'carry-forward',
            'class_id' => $request->input('class_id'),
            'fee_group' => $data['name'],
        ])->with('status', "Saved bulk fee '{$data['name']}' for {$count} student(s).");
    }

    // ─── STUDENT PROFILE ──────────────────────────────────────────────────────
    public function studentProfile(Request $request, int $id)
    {
        $studentScopeId = Auth::user()?->linkedStudentId();
        if ($studentScopeId !== null && $id !== $studentScopeId) {
            abort(403, 'You can only view your own student profile.');
        }
        $student = DB::table('students')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->leftJoin('schools', 'schools.id', '=', 'students.school_id')
            ->where('students.id', $id)
            ->whereNull('students.deleted_at')
            ->select('students.*', 'classes.name as class_name', 'schools.name as school_name')
            ->first() ?? abort(404);

        $user = Auth::user();
        $impId = session('impersonating_school_id');
        $scopedSid = $impId ?: ((!$user->isSuperAdmin() && !$user->hasPermission('platform.schools') && $user->school_id) ? (int) $user->school_id : null);
        if ($scopedSid && (int) $student->school_id !== (int) $scopedSid) {
            abort(403, 'You cannot view a student profile from another school.');
        }

        $tab = $request->query('tab', 'profile');
        $fees = DB::table('fees')->where('student_id', $id)->orderByDesc('day')->get();
        $totalFees = (float) $fees->sum('amount');
        $paidFees = (float) $fees->where('status', 'Paid')->sum('amount');
        $dueFees = (float) $fees->where('status', 'Pending')->sum('amount');
        $paidPct = $totalFees > 0 ? round(($paidFees / $totalFees) * 100) : 0;

        $results = DB::table('results')
            ->join('exams', 'exams.id', '=', 'results.exam_id')
            ->where('results.student_id', $id)
            ->select('results.*', 'exams.name as exam_name', 'exams.maximum', 'exams.day')
            ->orderByDesc('exams.day')
            ->get();

        $avgPct = $results->isNotEmpty()
            ? round($results->avg(fn ($r) => $r->maximum > 0 ? ($r->marks / $r->maximum) * 100 : 0), 1)
            : 0;

        $attendance = DB::table('attendance')->where('student_id', $id)->orderByDesc('day')->limit(30)->get();
        $attSummary = [
            'present' => DB::table('attendance')->where('student_id', $id)->where('status', 'Present')->count(),
            'absent' => DB::table('attendance')->where('student_id', $id)->where('status', 'Absent')->count(),
            'late' => DB::table('attendance')->where('student_id', $id)->where('status', 'Late')->count(),
        ];

        $healthRecords = DB::table('health_records')->where('student_id', $id)->latest('id')->get();
        $libraryIssues = DB::table('library_issues')
            ->join('library', 'library.id', '=', 'library_issues.library_id')
            ->where('library_issues.student_id', $id)
            ->select('library_issues.*', 'library.name as book_name', 'library.author')
            ->latest('library_issues.id')
            ->get();
        $hostelAllocations = DB::table('hostel_allocations')
            ->join('hostels', 'hostels.id', '=', 'hostel_allocations.hostel_id')
            ->where('hostel_allocations.student_id', $id)
            ->select('hostel_allocations.*', 'hostels.name as hostel_name')
            ->latest('hostel_allocations.id')
            ->get();

        return view('suite.student-profile', compact(
            'student', 'tab', 'fees', 'totalFees', 'paidFees', 'dueFees', 'paidPct',
            'results', 'avgPct', 'attendance', 'attSummary', 'healthRecords', 'libraryIssues', 'hostelAllocations'
        ));
    }
}
