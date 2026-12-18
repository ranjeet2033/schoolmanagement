<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SuiteController extends Controller
{
    public function convertLead(int $id)
    {
        $lead = DB::table('leads')->find($id) ?? abort(404);
        $classId = DB::table('classes')->where('school_id', $lead->school_id)->value('id');
        if (!$classId) {
            $classId = DB::table('classes')->insertGetId([
                'school_id' => $lead->school_id, 'name' => $lead->target_class ?: 'Class 1 - A',
                'year' => '2026-27', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $adm = 'ADM-'.str_pad((string) (DB::table('students')->max('id') + 1), 4, '0', STR_PAD_LEFT);
        DB::table('students')->insert([
            'school_id' => $lead->school_id,
            'class_id' => $classId,
            'name' => $lead->name,
            'admission' => $adm,
            'guardian' => $lead->name.' Guardian',
            'phone' => $lead->phone,
            'status' => 'Enrolled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('leads')->where('id', $id)->update(['status' => 'Converted', 'updated_at' => now()]);
        return back()->with('status', "Lead '{$lead->name}' converted to Student ({$adm}).");
    }

    public function hpc(Request $request)
    {
        $students = DB::table('students')->whereNull('deleted_at')->orderBy('name')->get();
        $studentId = $request->integer('student_id') ?: $students->first()?->id;
        $student = $studentId ? DB::table('students')->find($studentId) : null;
        $school = $student ? DB::table('schools')->find($student->school_id) : null;
        $class = $student ? DB::table('classes')->find($student->class_id) : null;

        $results = $student ? DB::table('results')
            ->join('exams', 'exams.id', '=', 'results.exam_id')
            ->where('results.student_id', $student->id)
            ->select('exams.name as exam_name', 'exams.maximum', 'results.marks')
            ->get() : collect();

        $competencies = $student ? DB::table('competencies')->where('student_id', $student->id)->get() : collect();
        $attTotal = $student ? DB::table('attendance')->where('student_id', $student->id)->count() : 0;
        $attPresent = $student ? DB::table('attendance')->where('student_id', $student->id)->where('status', 'Present')->count() : 0;

        return view('suite.hpc', compact('students', 'student', 'school', 'class', 'results', 'competencies', 'attTotal', 'attPresent'));
    }

    public function canteenPos(Request $request)
    {
        $wallets = DB::table('canteen_wallets')
            ->join('students', 'students.id', '=', 'canteen_wallets.student_id')
            ->select('canteen_wallets.*', 'students.name as student_name', 'students.admission')
            ->get();
        $orders = DB::table('canteen_orders')
            ->leftJoin('students', 'students.id', '=', 'canteen_orders.student_id')
            ->select('canteen_orders.*', 'students.name as student_name')
            ->latest('canteen_orders.id')->limit(20)->get();
        $zTotal = (float) DB::table('canteen_orders')->whereDate('created_at', now()->toDateString())->sum('total_amount');

        return view('suite.canteen-pos', compact('wallets', 'orders', 'zTotal'));
    }

    public function canteenCharge(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'items_summary' => 'required|string|max:255',
            'total_amount' => 'required|numeric|min:1',
            'payment_mode' => 'required|string|max:40',
        ]);

        $student = DB::table('students')->find($data['student_id']);
        if ($data['payment_mode'] === 'Campus Wallet') {
            $wallet = DB::table('canteen_wallets')->where('student_id', $student->id)->first();
            if (!$wallet || $wallet->balance < $data['total_amount']) {
                return back()->withErrors(['canteen' => 'Insufficient Campus Wallet balance for this student.']);
            }
            DB::table('canteen_wallets')->where('id', $wallet->id)->decrement('balance', $data['total_amount']);
        }

        DB::table('canteen_orders')->insert([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'items_summary' => $data['items_summary'],
            'total_amount' => $data['total_amount'],
            'payment_mode' => $data['payment_mode'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', "Canteen order ₹{$data['total_amount']} recorded ({$data['payment_mode']}).");
    }

    public function idCards(Request $request)
    {
        $type = $request->query('type', 'students');
        $schools = DB::table('schools')->orderBy('name')->get()->keyBy('id');
        $records = $type === 'staff'
            ? DB::table('staff')->orderBy('name')->limit(30)->get()
            : DB::table('students')->whereNull('deleted_at')->orderBy('name')->limit(30)->get();
        return view('suite.id-cards', compact('type', 'schools', 'records'));
    }

    public function aiAssistant(Request $request)
    {
        $prompt = trim((string) $request->input('prompt', ''));
        $answer = null;
        if ($prompt !== '') {
            $lower = strtolower($prompt);
            $schools = DB::table('schools')->count();
            $students = DB::table('students')->whereNull('deleted_at')->count();
            $staff = DB::table('staff')->count();
            $paidFees = (float) DB::table('fees')->where('status', 'Paid')->sum('amount');
            $dueFees = (float) DB::table('fees')->where('status', 'Pending')->sum('amount');
            $presentToday = DB::table('attendance')->where('day', today('Asia/Kolkata')->toDateString())->where('status', 'Present')->count();

            if (str_contains($lower, 'fee') || str_contains($lower, 'due') || str_contains($lower, 'revenue')) {
                $answer = "Grounded Fee Summary: ₹".number_format($paidFees, 2)." collected across all schools, with ₹".number_format($dueFees, 2)." currently pending.";
            } elseif (str_contains($lower, 'attend') || str_contains($lower, 'present')) {
                $answer = "Today's Attendance: {$presentToday} students marked Present across {$schools} schools.";
            } elseif (str_contains($lower, 'student') || str_contains($lower, 'staff')) {
                $answer = "Directory Count: {$students} active students and {$staff} staff members across {$schools} schools.";
            } else {
                $answer = "Platform Snapshot: {$schools} schools, {$students} students, {$staff} staff, ₹".number_format($paidFees, 2)." fees collected, and ₹".number_format($dueFees, 2)." pending.";
            }
        }
        $kbArticles = DB::table('kb_articles')->where('status', 'Published')->latest('id')->limit(8)->get();
        return view('suite.ai-assistant', compact('prompt', 'answer', 'kbArticles'));
    }

    public function appsCenter()
    {
        return view('suite.apps-center');
    }

    public function importHub()
    {
        $schools = DB::table('schools')->orderBy('name')->get();
        $batches = DB::table('import_batches')
            ->join('schools', 'schools.id', '=', 'import_batches.school_id')
            ->select('import_batches.*', 'schools.name as school_name')
            ->latest('import_batches.id')->limit(20)->get();
        return view('suite.import-hub', compact('schools', 'batches'));
    }

    public function importRun(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'module' => 'required|in:students,staff,classes',
            'csv_data' => 'required|string',
        ]);

        $lines = array_values(array_filter(array_map('trim', explode("\n", $data['csv_data']))));
        $insertedIds = [];
        $classId = DB::table('classes')->where('school_id', $data['school_id'])->value('id');
        if (!$classId && $data['module'] === 'students') {
            $classId = DB::table('classes')->insertGetId([
                'school_id' => $data['school_id'], 'name' => 'Imported Class', 'year' => '2026-27',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ($lines as $idx => $line) {
            $cols = str_getcsv($line);
            if ($idx === 0 && str_contains(strtolower($cols[0] ?? ''), 'name')) {
                continue; // skip header row
            }
            if (empty($cols[0])) continue;

            if ($data['module'] === 'classes') {
                $insertedIds[] = DB::table('classes')->insertGetId([
                    'school_id' => $data['school_id'], 'name' => $cols[0], 'year' => $cols[1] ?? '2026-27',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            } elseif ($data['module'] === 'staff') {
                $insertedIds[] = DB::table('staff')->insertGetId([
                    'school_id' => $data['school_id'], 'name' => $cols[0],
                    'email' => $cols[1] ?? strtolower(str_replace(' ', '', $cols[0])).'@school.edu',
                    'position' => $cols[2] ?? 'Teacher', 'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                $adm = $cols[1] ?? ('IMP-'.random_int(1000, 9999));
                $insertedIds[] = DB::table('students')->insertGetId([
                    'school_id' => $data['school_id'], 'class_id' => $classId, 'name' => $cols[0],
                    'admission' => $adm, 'guardian' => $cols[2] ?? 'Parent', 'phone' => $cols[3] ?? '9999999999',
                    'status' => 'Enrolled', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        DB::table('import_batches')->insert([
            'school_id' => $data['school_id'],
            'module' => $data['module'],
            'file_name' => 'bulk-'.$data['module'].'-'.now()->format('His').'.csv',
            'rows_count' => count($insertedIds),
            'inserted_ids' => json_encode($insertedIds),
            'created_by' => Auth::user()->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Imported '.count($insertedIds).' '.$data['module'].' records.');
    }

    public function importUndo(int $batchId)
    {
        $batch = DB::table('import_batches')->find($batchId) ?? abort(404);
        if (!$batch->undone_at) {
            $ids = json_decode($batch->inserted_ids ?: '[]', true);
            if (!empty($ids)) {
                DB::table($batch->module)->whereIn('id', $ids)->delete();
            }
            DB::table('import_batches')->where('id', $batchId)->update(['undone_at' => now()]);
        }
        return back()->with('status', "Import batch #{$batchId} undone.");
    }

    public function undoCenter()
    {
        $history = DB::table('settings_history')->latest('id')->limit(30)->get();
        $deletedStudents = DB::table('students')->whereNotNull('deleted_at')->get();
        return view('suite.undo-center', compact('history', 'deletedStudents'));
    }

    public function undoSetting(int $historyId)
    {
        $item = DB::table('settings_history')->find($historyId) ?? abort(404);
        DB::table('platform_settings')->updateOrInsert(
            ['key' => $item->setting_key],
            ['value' => (string) $item->old_value, 'updated_at' => now()]
        );
        DB::table('settings_history')->where('id', $historyId)->update(['reverted_at' => now()]);
        return back()->with('status', "Reverted setting '{$item->setting_key}' to previous value.");
    }

    public function restoreStudent(int $studentId)
    {
        DB::table('students')->where('id', $studentId)->update(['deleted_at' => null, 'status' => 'Enrolled']);
        return back()->with('status', "Student #{$studentId} restored from Recycle Bin.");
    }

    public function reports360(Request $request)
    {
        $tab = $request->query('tab', 'fees');
        $fees = DB::table('fees')->join('students', 'students.id', '=', 'fees.student_id')
            ->join('schools', 'schools.id', '=', 'fees.school_id')
            ->select('fees.*', 'students.name as student_name', 'schools.name as school_name')
            ->latest('fees.id')->limit(50)->get();
        $attendance = DB::table('attendance')->join('students', 'students.id', '=', 'attendance.student_id')
            ->select('attendance.*', 'students.name as student_name')
            ->latest('attendance.id')->limit(50)->get();
        $transport = DB::table('transport')->join('schools', 'schools.id', '=', 'transport.school_id')
            ->select('transport.*', 'schools.name as school_name')->get();
        $staff = DB::table('staff')->join('schools', 'schools.id', '=', 'staff.school_id')
            ->select('staff.*', 'schools.name as school_name')->get();
        $marksheet = DB::table('results')->join('students', 'students.id', '=', 'results.student_id')
            ->join('exams', 'exams.id', '=', 'results.exam_id')
            ->select('results.*', 'students.name as student_name', 'exams.name as exam_name', 'exams.maximum')
            ->orderByDesc('results.marks')->limit(50)->get();

        return view('suite.reports-360', compact('tab', 'fees', 'attendance', 'transport', 'staff', 'marksheet'));
    }

    public function navigator()
    {
        $user = auth()->user();
        $sid = session('impersonating_school_id') ?: ((!$user->isSuperAdmin() && !$user->hasPermission('platform.schools') && $user->school_id) ? (int) $user->school_id : null);
        $school = $sid ? DB::table('schools')->find($sid) : null;

        $subLinks = [
            'fees' => [['Finance Hub', route('suite.fees.workspace')], ['Collect Fees', route('suite.fees.workspace', ['tab' => 'collect'])], ['Challans', route('suite.fees.workspace', ['tab' => 'challans'])]],
            'students' => [['ID Cards', route('suite.id-cards')], ['Promotions', route('suite.promotions')], ['HPC', route('suite.hpc')]],
            'attendance' => [['QR & Biometric', route('suite.smart-attendance')]],
            'canteen_wallets' => [['Canteen POS', route('suite.canteen-pos')]],
            'library' => [['Library Issues', route('suite.library-issues')]],
            'transport' => [['Boarding Log', route('suite.transport-boarding')]],
            'hostels' => [['Bed Allocations', route('suite.hostel-allocations')]],
            'labs' => [['Lab Issue Desk', route('suite.lab-desk')]],
            'rooms' => [['Free-Room Finder', route('suite.rooms-finder')], ['Bookings', route('suite.room-bookings')]],
            'alumni' => [['Reunions & RSVP', route('suite.reunions')]],
            'results' => [['Certificates', route('suite.certificates')], ['HPC', route('suite.hpc')]],
        ];

        $suiteTools = collect([
            ['label' => 'Finance & Fees Hub', 'desc' => 'Collection, challans, assign & audit', 'url' => route('suite.fees.workspace'), 'icon' => 'wallet', 'tone' => 'green', 'allow' => $user->hasPermission('module.fees')],
            ['label' => '360° Reports', 'desc' => 'Cross-module analytics & saved views', 'url' => route('suite.reports-360'), 'icon' => 'chart', 'tone' => 'teal', 'allow' => $user->hasPermission('reports.view')],
            ['label' => 'AI Assistant', 'desc' => 'Natural-language campus insights', 'url' => route('suite.ai-assistant'), 'icon' => 'activity', 'tone' => 'rose', 'allow' => true],
            ['label' => 'Import Hub', 'desc' => 'CSV dry-run & bulk batch import', 'url' => route('suite.import-hub'), 'icon' => 'database', 'tone' => 'blue', 'allow' => $user->hasPermission('records.write')],
            ['label' => 'Undo Center', 'desc' => 'Reverse recent bulk actions safely', 'url' => route('suite.undo-center'), 'icon' => 'lock', 'tone' => 'amber', 'allow' => $user->hasPermission('records.write')],
            ['label' => 'Apps Center', 'desc' => 'Integrations & campus extensions', 'url' => route('suite.apps-center'), 'icon' => 'globe', 'tone' => 'cyan', 'allow' => true],
        ])->filter(fn ($t) => $t['allow'])->values();

        $modules = collect(config('erp'))
            ->filter(fn ($def, $key) => $user->hasPermission($key === 'schools' ? 'platform.schools' : "module.{$key}"))
            ->map(function ($def, $key) use ($sid, $subLinks) {
                $q = DB::table($key);
                if ($sid && $key !== 'schools' && \Illuminate\Support\Facades\Schema::hasColumn($key, 'school_id')) {
                    $q->where('school_id', $sid);
                }
                if ($key === 'students') {
                    $q->whereNull('deleted_at');
                }
                return [
                    'key' => $key,
                    'label' => $def[0],
                    'icon' => $def[1],
                    'color' => $def[2],
                    'group' => $def[3],
                    'count' => $q->count(),
                    'subs' => $subLinks[$key] ?? [],
                ];
            })->groupBy('group');

        return view('suite.navigator', compact('modules', 'school', 'suiteTools'));
    }

    public function payrollSlip(int $id)
    {
        $payroll = DB::table('payrolls')->find($id) ?? abort(404);
        $staff = DB::table('staff')->find($payroll->staff_id);
        $school = DB::table('schools')->find($payroll->school_id);
        return view('suite.payroll-slip', compact('payroll', 'staff', 'school'));
    }

    public function courseManage(int $id)
    {
        $course = DB::table('online_courses')->find($id) ?? abort(404);
        $school = DB::table('schools')->find($course->school_id);
        $lessons = DB::table('course_lessons')->where('online_course_id', $id)->orderBy('id')->get();
        return view('suite.course-manage', compact('course', 'school', 'lessons'));
    }

    public function courseLessonAdd(Request $request, int $id)
    {
        DB::table('online_courses')->find($id) ?? abort(404);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'lesson_type' => 'required|string|max:40',
            'content_url' => 'nullable|string|max:500',
            'duration_min' => 'required|integer|min:1',
        ]);
        DB::table('course_lessons')->insert($data + [
            'online_course_id' => $id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', "Lesson '{$data['title']}' added.");
    }

    public function examQuestions(int $id)
    {
        $exam = DB::table('online_exams')->find($id) ?? abort(404);
        $questions = DB::table('online_exam_questions')->where('online_exam_id', $id)->orderBy('id')->get();
        return view('suite.exam-questions', compact('exam', 'questions'));
    }

    public function examQuestionAdd(Request $request, int $id)
    {
        DB::table('online_exams')->find($id) ?? abort(404);
        $data = $request->validate([
            'question' => 'required|string|max:2000',
            'option_a' => 'required|string|max:255',
            'option_b' => 'required|string|max:255',
            'option_c' => 'nullable|string|max:255',
            'option_d' => 'nullable|string|max:255',
            'correct_option' => 'required|in:A,B,C,D',
            'marks' => 'required|integer|min:1',
        ]);
        DB::table('online_exam_questions')->insert($data + [
            'online_exam_id' => $id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', 'Question added to CBT bank.');
    }

    public function roomsFinder(Request $request)
    {
        $minCap = $request->integer('capacity');
        $type = $request->query('room_type');
        $query = DB::table('rooms')->join('schools', 'schools.id', '=', 'rooms.school_id')
            ->select('rooms.*', 'schools.name as school_name')
            ->where('rooms.status', 'Available');
        if ($minCap > 0) $query->where('rooms.capacity', '>=', $minCap);
        if ($type) $query->where('rooms.room_type', $type);
        $rooms = $query->orderBy('rooms.capacity')->get();
        return view('suite.rooms-finder', compact('rooms'));
    }
}
