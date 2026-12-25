<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SuiteController extends Controller
{
    public function convertLead(Request $request, int $id)
    {
        $lead = DB::table('leads')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $lead->school_id);

        if ($request->filled('class_id')) {
            $requestedClassId = $request->integer('class_id');
            $cls = DB::table('classes')->find($requestedClassId);
            if (!$cls) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'class_id' => "Requested class #{$requestedClassId} does not exist.",
                ]);
            }
            if ((int) $cls->school_id !== (int) $lead->school_id) {
                abort(403, 'Requested class does not belong to the lead school.');
            }
        }

        $outcome = DB::transaction(function () use ($request, $id) {
            $lockedLead = DB::table('leads')->where('id', $id)->lockForUpdate()->first() ?? abort(404);

            if ($lockedLead->status === 'Converted' || !empty($lockedLead->converted_student_id)) {
                return [
                    'alreadyConverted' => true,
                    'studentId' => (int) ($lockedLead->converted_student_id ?? 0),
                    'leadName' => $lockedLead->name,
                    'adm' => null,
                ];
            }

            $classId = null;
            if ($request->filled('class_id')) {
                $classId = $request->integer('class_id');
            } elseif (!empty(trim((string) $lockedLead->target_class))) {
                $targetName = strtolower(trim((string) $lockedLead->target_class));
                $classId = DB::table('classes')
                    ->where('school_id', $lockedLead->school_id)
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$targetName])
                    ->value('id');

                if (!$classId) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'class_id' => "Target class '{$lockedLead->target_class}' does not exist in this school.",
                    ]);
                }
            } else {
                $classId = DB::table('classes')
                    ->where('school_id', $lockedLead->school_id)
                    ->orderBy('id')
                    ->value('id');

                if (!$classId) {
                    $classId = DB::table('classes')->insertGetId([
                        'school_id' => $lockedLead->school_id,
                        'name' => 'Class 1 - A',
                        'year' => '2026-27',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $adm = 'ADM-' . str_pad((string) (DB::table('students')->max('id') + 1), 4, '0', STR_PAD_LEFT);
            $studentId = DB::table('students')->insertGetId([
                'school_id' => $lockedLead->school_id,
                'class_id' => $classId,
                'name' => $lockedLead->name,
                'admission' => $adm,
                'guardian' => $lockedLead->name . ' Guardian',
                'phone' => $lockedLead->phone,
                'status' => 'Enrolled',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('leads')->where('id', $id)->update([
                'status' => 'Converted',
                'converted_student_id' => $studentId,
                'converted_at' => now(),
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Converted lead '{$lockedLead->name}' to Student #{$studentId} ({$adm})",
                (int) $lockedLead->school_id
            );

            return [
                'alreadyConverted' => false,
                'studentId' => $studentId,
                'leadName' => $lockedLead->name,
                'adm' => $adm,
            ];
        });

        if ($outcome['alreadyConverted']) {
            return back()->with('status', "Lead '{$outcome['leadName']}' is already converted (Student #{$outcome['studentId']}).");
        }

        return back()->with('status', "Lead '{$outcome['leadName']}' converted to Student ({$outcome['adm']}).");
    }

    public function hpc(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);
        $linkedIds = $user?->linkedStudentIds();

        if ($linkedIds !== null && $request->filled('student_id') && !in_array($request->integer('student_id'), $linkedIds, true)) {
            abort(403, 'You can only view progress cards for your linked student(s).');
        }

        $students = DB::table('students')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedIds))
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();
        $studentId = $request->integer('student_id') ?: $students->first()?->id;
        $student = $studentId ? $students->firstWhere('id', $studentId) : null;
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
        $sid = \App\Support\SchoolContext::resolve();
        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();
        $wallets = DB::table('canteen_wallets')
            ->join('students', 'students.id', '=', 'canteen_wallets.student_id')
            ->whereNull('students.deleted_at')
            ->when($sid, fn ($q) => $q->where('canteen_wallets.school_id', $sid)->where('students.school_id', $sid))
            ->select('canteen_wallets.*', 'students.name as student_name', 'students.admission')
            ->orderBy('students.name')
            ->get();
        $menuItems = DB::table('canteen_items')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->orderBy('name')
            ->get();
        $orders = DB::table('canteen_orders')
            ->leftJoin('students', 'students.id', '=', 'canteen_orders.student_id')
            ->when($sid, fn ($q) => $q->where('canteen_orders.school_id', $sid))
            ->select('canteen_orders.*', 'students.name as student_name')
            ->latest('canteen_orders.id')->limit(20)->get();
        $zTotal = (float) DB::table('canteen_orders')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->whereDate('created_at', now()->toDateString())
            ->sum('total_amount');

        return view('suite.canteen-pos', compact('schools', 'wallets', 'menuItems', 'orders', 'zTotal'));
    }

    public function canteenCharge(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'items_summary' => 'required|string|max:255',
            'total_amount' => 'required|numeric|min:1',
            'payment_mode' => 'required|in:Campus Wallet,Cash,UPI',
            'idempotency_key' => 'nullable|string|max:80',
        ]);

        $student = DB::table('students')->whereNull('deleted_at')->find($data['student_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $student->school_id);

        $amount = round((float) $data['total_amount'], 2);
        $requestKey = !empty($data['idempotency_key'])
            ? 'canteen:' . sha1($student->school_id . '|' . $student->id . '|' . trim((string) $data['idempotency_key']))
            : null;

        $outcome = DB::transaction(function () use ($data, $student, $amount, $requestKey) {
            if ($requestKey !== null && DB::table('canteen_orders')->where('request_key', $requestKey)->exists()) {
                return ['duplicate' => true, 'insufficient' => false];
            }

            if ($data['payment_mode'] === 'Campus Wallet') {
                $wallet = DB::table('canteen_wallets')
                    ->where('student_id', $student->id)
                    ->where('school_id', $student->school_id)
                    ->where('status', 'Active')
                    ->lockForUpdate()
                    ->first();

                if (!$wallet || (float) $wallet->balance < $amount) {
                    return ['duplicate' => false, 'insufficient' => true];
                }

                $debited = DB::table('canteen_wallets')
                    ->where('id', $wallet->id)
                    ->where('school_id', $student->school_id)
                    ->where('status', 'Active')
                    ->where('balance', '>=', $amount)
                    ->decrement('balance', $amount);

                if ($debited === 0) {
                    return ['duplicate' => false, 'insufficient' => true];
                }
            }

            DB::table('canteen_orders')->insert([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'items_summary' => $data['items_summary'],
                'total_amount' => $amount,
                'payment_mode' => $data['payment_mode'],
                'request_key' => $requestKey,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Canteen order ₹" . number_format($amount, 2) . " ({$data['payment_mode']}) for student #{$student->id}",
                (int) $student->school_id
            );

            return ['duplicate' => false, 'insufficient' => false];
        });

        if ($outcome['duplicate']) {
            return back()->with('status', 'Duplicate canteen order ignored — already recorded.');
        }

        if ($outcome['insufficient']) {
            return back()->withErrors(['canteen' => 'Insufficient Campus Wallet balance for this student.']);
        }

        return back()->with('status', "Canteen order ₹{$data['total_amount']} recorded ({$data['payment_mode']}).");
    }

    public function idCards(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);
        $linkedIds = $user?->linkedStudentIds();

        $type = $request->query('type') === 'staff' ? 'staff' : 'students';
        if ($type === 'staff') {
            abort_unless($user && !$user->isStudentParent() && $user->hasPermission('module.staff'), 403);
        }

        $q = trim((string) $request->query('q', ''));
        $classId = $request->integer('class_id');
        $position = trim((string) $request->query('position', ''));

        $schools = DB::table('schools')
            ->when($sid, fn ($qr) => $qr->where('id', $sid))
            ->orderBy('name')->get()->keyBy('id');

        $classes = $type === 'students'
            ? DB::table('classes')->when($sid, fn ($qr) => $qr->where('school_id', $sid))->orderBy('name')->get()
            : collect();
        $classMap = $classes->keyBy('id');

        $records = $type === 'staff'
            ? DB::table('staff')
                ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
                ->when($position !== '' && in_array($position, ['Teacher', 'Administrator', 'Accountant', 'Support'], true), fn ($qr) => $qr->where('position', $position))
                ->when($q !== '', fn ($qr) => $qr->where(fn ($sub) => $sub->whereLike('name', "%{$q}%")->orWhereLike('email', "%{$q}%")))
                ->orderBy('name')->limit(30)->get()
            : DB::table('students')
                ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
                ->when($linkedIds !== null, fn ($qr) => empty($linkedIds) ? $qr->whereRaw('1 = 0') : $qr->whereIn('id', $linkedIds))
                ->when($classId > 0, fn ($qr) => $qr->where('class_id', $classId))
                ->when($q !== '', fn ($qr) => $qr->where(fn ($sub) => $sub->whereLike('name', "%{$q}%")->orWhereLike('admission', "%{$q}%")->orWhereLike('guardian', "%{$q}%")))
                ->whereNull('deleted_at')->orderBy('name')->limit(30)->get();

        return view('suite.id-cards', compact('type', 'schools', 'classes', 'classMap', 'records', 'q', 'classId', 'position'));
    }

    public function aiAssistant(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);
        $linkedIds = $user?->linkedStudentIds();

        $canStudents = $user && $user->hasPermission('module.students');
        $canStaff = $user && $user->hasPermission('module.staff');
        $canFees = $user && $user->hasPermission('module.fees');
        $canAttendance = $user && $user->hasPermission('module.attendance');
        $canExams = $user && $user->hasPermission('module.exams');
        $canLibrary = $user && $user->hasPermission('module.library');
        $canTransport = $user && $user->hasPermission('module.transport');

        $scopeLabel = $sid
            ? (DB::table('schools')->where('id', $sid)->value('name') ?? 'your school')
            : 'all schools';

        $schools = $sid ? 1 : DB::table('schools')->count();

        $students = $canStudents
            ? DB::table('students')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedIds))
                ->whereNull('deleted_at')
                ->count()
            : null;

        $staff = $canStaff
            ? DB::table('staff')->when($sid, fn ($q) => $q->where('school_id', $sid))->count()
            : null;

        $paidFees = null;
        $dueFees = null;
        if ($canFees) {
            $collectedSql = \App\Support\FeeDiscountHelper::collectedSql('fees');
            $netPaySql = \App\Support\FeeDiscountHelper::netPayableSql('fees');
            $feeBase = DB::table('fees')
                ->join('students', 'students.id', '=', 'fees.student_id')
                ->whereNull('students.deleted_at')
                ->when($sid, fn ($q) => $q->where('fees.school_id', $sid))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('fees.student_id', $linkedIds));
            $paidFees = (float) ((clone $feeBase)->where('fees.status', 'Paid')->selectRaw("COALESCE(SUM({$collectedSql}), 0) as agg")->value('agg') ?? 0);
            $dueFees = (float) ((clone $feeBase)->where('fees.status', 'Pending')->selectRaw("COALESCE(SUM({$netPaySql}), 0) as agg")->value('agg') ?? 0);
        }

        $presentToday = $canAttendance
            ? DB::table('attendance')
                ->join('students', 'students.id', '=', 'attendance.student_id')
                ->whereNull('students.deleted_at')
                ->when($sid, fn ($q) => $q->where('attendance.school_id', $sid))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('attendance.student_id', $linkedIds))
                ->where('attendance.day', today('Asia/Kolkata')->toDateString())
                ->where('attendance.status', 'Present')
                ->count()
            : null;

        $kbArticles = DB::table('kb_articles')
            ->when($sid, fn ($q) => $q->where(fn ($sub) => $sub->where('school_id', $sid)->orWhereNull('school_id')))
            ->where('status', 'Published')
            ->latest('id')
            ->limit(12)
            ->get();

        $prompt = trim((string) $request->input('prompt', ''));
        $answer = null;
        if ($prompt !== '') {
            $lower = strtolower($prompt);

            if (str_contains($lower, 'fee') || str_contains($lower, 'due') || str_contains($lower, 'revenue')) {
                $answer = $canFees
                    ? 'Grounded Fee Summary: ₹'.number_format($paidFees, 2).' collected, with ₹'.number_format($dueFees, 2)." currently pending ({$scopeLabel})."
                    : 'Fee data is not accessible for your role.';
            } elseif (str_contains($lower, 'attend') || str_contains($lower, 'present')) {
                $answer = $canAttendance
                    ? "Today's Attendance: {$presentToday} students marked Present ({$scopeLabel})."
                    : 'Attendance data is not accessible for your role.';
            } elseif (str_contains($lower, 'exam')) {
                if ($canExams) {
                    $upcomingExams = DB::table('exams')
                        ->when($sid, fn ($q) => $q->where('school_id', $sid))
                        ->whereDate('day', '>=', today('Asia/Kolkata')->toDateString())
                        ->count();
                    $answer = "Upcoming Exams: {$upcomingExams} scheduled exam(s) from today onward ({$scopeLabel}).";
                } else {
                    $answer = 'Exam schedule data is not accessible for your role.';
                }
            } elseif (str_contains($lower, 'library') || str_contains($lower, 'book') || str_contains($lower, 'transport') || str_contains($lower, 'bus')) {
                $parts = [];
                if ($canLibrary) {
                    $booksCount = DB::table('library')->when($sid, fn ($q) => $q->where('school_id', $sid))->count();
                    $parts[] = "{$booksCount} library book title(s)";
                }
                if ($canTransport) {
                    $routesCount = DB::table('transport')->when($sid, fn ($q) => $q->where('school_id', $sid))->count();
                    $parts[] = "{$routesCount} transport route(s)";
                }
                $answer = !empty($parts)
                    ? 'Campus Facilities: '.implode(' and ', $parts)." ({$scopeLabel})."
                    : 'Library and transport data are not accessible for your role.';
            } elseif (str_contains($lower, 'student') || str_contains($lower, 'staff')) {
                $parts = [];
                if ($canStudents) $parts[] = "{$students} active students";
                if ($canStaff) $parts[] = "{$staff} staff members";
                $answer = !empty($parts)
                    ? 'Directory Count: '.implode(' and ', $parts)." ({$scopeLabel})."
                    : 'Directory data is not accessible for your role.';
            } else {
                $kbHit = $kbArticles->first(fn ($kb) => str_contains(strtolower($kb->name.' '.$kb->answer.' '.$kb->category), $lower));
                if ($kbHit) {
                    $answer = "FAQ ({$kbHit->category}): {$kbHit->name} — {$kbHit->answer}";
                } else {
                    $parts = [$sid ? $scopeLabel : "{$schools} schools"];
                    if ($canStudents) $parts[] = "{$students} students";
                    if ($canStaff) $parts[] = "{$staff} staff";
                    if ($canFees) $parts[] = '₹'.number_format($paidFees, 2).' fees collected, ₹'.number_format($dueFees, 2).' pending';
                    $answer = 'Snapshot: '.implode(', ', $parts).'.';
                }
            }
        }

        $stats = [
            'scope' => $scopeLabel,
            'students' => $students,
            'staff' => $staff,
            'paid_fees' => $paidFees,
            'due_fees' => $dueFees,
            'present_today' => $presentToday,
            'faqs' => $kbArticles->count(),
        ];

        return view('suite.ai-assistant', compact('prompt', 'answer', 'kbArticles', 'stats'));
    }

    public function appsCenter()
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);

        $biometricCount = ($user && $user->hasPermission('module.biometric_devices'))
            ? DB::table('biometric_devices')->when($sid, fn ($q) => $q->where('school_id', $sid))->count()
            : null;
        $routesCount = ($user && $user->hasPermission('module.transport'))
            ? DB::table('transport')->when($sid, fn ($q) => $q->where('school_id', $sid))->count()
            : null;
        $appSettings = DB::table('platform_settings')
            ->whereIn('key', ['app_name', 'play_store_url', 'app_store_url', 'biometric_agent_url'])
            ->pluck('value', 'key');

        return view('suite.apps-center', compact('biometricCount', 'routesCount', 'appSettings'));
    }

    public function importHub()
    {
        return view('suite.import-hub', \App\Support\ImportUndoAuth::importHubData(Auth::user()));
    }

    public function importRun(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);

        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'module' => 'required|in:students,staff,classes',
            'csv_data' => 'required|string',
        ]);

        if ($sid !== null && (int) $data['school_id'] !== $sid) {
            abort(403, 'You are not authorized to import into this school.');
        }

        if (!\App\Support\ImportUndoAuth::canAccessModule($user, $data['module'], (int) $data['school_id'])) {
            abort(403, 'You do not have permission to import into this module.');
        }

        $parsed = \App\Support\CsvImportValidator::parseAndValidate(
            $data['csv_data'],
            $data['module'],
            (int) $data['school_id']
        );

        if (!$parsed['headerValid'] || $parsed['hasErrors'] || empty($parsed['rows'])) {
            $messages = [];
            if ($parsed['headerError']) {
                $messages[] = $parsed['headerError'];
            }
            foreach ($parsed['rows'] as $r) {
                if (!$r['valid']) {
                    $messages[] = 'Row ' . $r['row_number'] . ': ' . implode(' ', $r['errors']);
                }
            }
            if (empty($messages)) {
                $messages[] = 'No valid rows found to import.';
            }

            return redirect()->route('suite.import-hub')->withInput()->withErrors(['csv_data' => $messages]);
        }

        $insertedCount = DB::transaction(function () use ($data, $parsed) {
            $insertedIds = [];
            $classId = DB::table('classes')->where('school_id', $data['school_id'])->value('id');
            if (!$classId && $data['module'] === 'students') {
                $classId = DB::table('classes')->insertGetId([
                    'school_id' => $data['school_id'],
                    'name' => 'Imported Class',
                    'year' => '2026-27',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($parsed['rows'] as $row) {
                $n = $row['normalized'];
                if ($data['module'] === 'classes') {
                    $insertedIds[] = DB::table('classes')->insertGetId([
                        'school_id' => $data['school_id'],
                        'name' => $n['name'],
                        'year' => $n['year'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } elseif ($data['module'] === 'staff') {
                    $insertedIds[] = DB::table('staff')->insertGetId([
                        'school_id' => $data['school_id'],
                        'name' => $n['name'],
                        'email' => $n['email'],
                        'position' => $n['position'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $insertedIds[] = DB::table('students')->insertGetId([
                        'school_id' => $data['school_id'],
                        'class_id' => $classId,
                        'name' => $n['name'],
                        'admission' => $n['admission'],
                        'guardian' => $n['guardian'],
                        'phone' => $n['phone'],
                        'status' => 'Enrolled',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $batchId = DB::table('import_batches')->insertGetId([
                'school_id' => $data['school_id'],
                'module' => $data['module'],
                'file_name' => 'bulk-' . $data['module'] . '-' . now()->format('His') . '.csv',
                'rows_count' => count($insertedIds),
                'inserted_ids' => json_encode($insertedIds),
                'created_by' => Auth::user()->name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Imported " . count($insertedIds) . " {$data['module']} record(s) (Batch #{$batchId})",
                (int) $data['school_id']
            );

            return count($insertedIds);
        });

        return redirect()->route('suite.import-hub')->with('status', "Imported {$insertedCount} {$data['module']} records.");
    }

    public function importUndo(int $batchId)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);

        $batch = DB::table('import_batches')->find($batchId) ?? abort(404);
        if ($sid !== null && (int) $batch->school_id !== $sid) {
            abort(403, 'You are not authorized to undo imports for this school.');
        }
        if (!\App\Support\ImportUndoAuth::canAccessModule($user, (string) $batch->module, (int) $batch->school_id)) {
            abort(403, 'You do not have permission to undo imports for this module.');
        }

        if (!$batch->undone_at) {
            $ids = json_decode($batch->inserted_ids ?: '[]', true);
            if (!empty($ids) && array_key_exists((string) $batch->module, \App\Support\ImportUndoAuth::IMPORT_MODULES)) {
                DB::table($batch->module)
                    ->where('school_id', $batch->school_id)
                    ->whereIn('id', $ids)
                    ->delete();
            }
            DB::table('import_batches')->where('id', $batchId)->update(['undone_at' => now()]);
        }
        return redirect()->route('suite.import-hub')->with('status', "Import batch #{$batchId} undone.");
    }

    public function undoCenter()
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);

        $canRollbackSettings = \App\Support\ImportUndoAuth::canRollbackSettings($user);
        $canRestoreStudents = \App\Support\ImportUndoAuth::canRestoreStudents($user, $sid);

        if (!$canRollbackSettings && !$canRestoreStudents) {
            abort(403, 'You do not have permission to access Undo Center.');
        }

        $history = $canRollbackSettings
            ? DB::table('settings_history')->latest('id')->limit(30)->get()
            : collect();
        $deletedStudents = $canRestoreStudents
            ? DB::table('students')
                ->leftJoin('schools', 'schools.id', '=', 'students.school_id')
                ->whereNotNull('students.deleted_at')
                ->when($sid !== null, fn ($q) => $q->where('students.school_id', $sid))
                ->select('students.*', 'schools.name as school_name')
                ->orderByDesc('students.deleted_at')
                ->get()
            : collect();

        return view('suite.undo-center', compact('history', 'deletedStudents', 'canRollbackSettings', 'canRestoreStudents'));
    }

    public function undoSetting(int $historyId)
    {
        $user = Auth::user();
        if (!\App\Support\ImportUndoAuth::canRollbackSettings($user)) {
            abort(403, 'Only authorized platform operators can rollback settings.');
        }

        $item = DB::table('settings_history')->find($historyId) ?? abort(404);
        if ($item->reverted_at !== null) {
            return back()->with('status', "Setting '{$item->setting_key}' was already reverted.");
        }

        DB::transaction(function () use ($historyId, $item) {
            DB::table('platform_settings')->updateOrInsert(
                ['key' => $item->setting_key],
                ['value' => (string) $item->old_value, 'updated_at' => now()]
            );
            DB::table('settings_history')->where('id', $historyId)->update(['reverted_at' => now()]);
            \App\Support\ActivityLog::record("Reverted platform setting '{$item->setting_key}'");
        });

        return back()->with('status', "Reverted setting '{$item->setting_key}' to previous value.");
    }

    public function restoreStudent(int $studentId)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);

        $student = DB::table('students')->where('id', $studentId)->first() ?? abort(404);
        if ($sid !== null && (int) $student->school_id !== $sid) {
            abort(403, 'You are not authorized to restore students from another school.');
        }
        if (!\App\Support\ImportUndoAuth::canRestoreStudents($user, (int) $student->school_id)) {
            abort(403, 'You do not have permission to restore students.');
        }
        if ($student->deleted_at === null) {
            abort(404, 'Student is not in the Recycle Bin.');
        }

        DB::transaction(function () use ($studentId, $student) {
            DB::table('students')
                ->where('id', $studentId)
                ->whereNotNull('deleted_at')
                ->update(['deleted_at' => null, 'status' => 'Enrolled']);
            \App\Support\ActivityLog::record(
                "Restored student #{$studentId} ({$student->name}) from Recycle Bin",
                (int) $student->school_id
            );
        });

        return back()->with('status', "Student #{$studentId} restored from Recycle Bin.");
    }

    public function reports360(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);

        $allowedTabs = [];
        foreach (\App\Support\ReportViewHelper::TAB_PERMISSIONS as $k => [$lbl, $perm]) {
            if ($user && $user->hasPermission($perm)) {
                $allowedTabs[$k] = $lbl;
            }
        }

        if (empty($allowedTabs)) {
            abort(403, 'You do not have permission to view any 360° report tab.');
        }

        $activeViewId = null;
        $savedFilters = [];
        $requestedTab = $request->query('tab');

        if ($request->filled('view')) {
            $savedView = DB::table('saved_report_views')->find($request->integer('view')) ?? abort(404);
            if ((int) $savedView->user_id !== (int) $user->id) {
                abort(403, 'You are not authorized to open another user\'s saved report view.');
            }
            if ($sid !== null ? (int) $savedView->school_id !== $sid : $savedView->school_id !== null) {
                abort(403, 'You are not authorized to open a saved report view from another school scope.');
            }
            if (!array_key_exists($savedView->report_tab, $allowedTabs)) {
                abort(403, 'You no longer have permission to view this saved report tab.');
            }
            $activeViewId = (int) $savedView->id;
            $requestedTab = $savedView->report_tab;
            $savedFilters = \App\Support\ReportViewHelper::parseFiltersQuery($savedView->filters_query);
        }

        if ($requestedTab !== null && !array_key_exists($requestedTab, $allowedTabs)) {
            abort(403, 'You do not have permission to view this report tab.');
        }
        $tab = $requestedTab ?: array_key_first($allowedTabs);

        $directFilters = \App\Support\ReportViewHelper::sanitizeFilters($request->only(['q', 'status', 'from', 'to']));
        $filters = array_merge($savedFilters, $directFilters);
        $fq = $filters['q'] ?? '';
        $fStatus = $filters['status'] ?? '';
        $fFrom = $filters['from'] ?? '';
        $fTo = $filters['to'] ?? '';

        $savedViews = DB::table('saved_report_views')
            ->where('user_id', $user->id)
            ->when($sid !== null, fn ($q) => $q->where('school_id', $sid), fn ($q) => $q->whereNull('school_id'))
            ->whereIn('report_tab', array_keys($allowedTabs))
            ->latest('id')
            ->limit(15)
            ->get();

        $fees = ($tab === 'fees' && isset($allowedTabs['fees']))
            ? DB::table('fees')->join('students', 'students.id', '=', 'fees.student_id')
                ->join('schools', 'schools.id', '=', 'fees.school_id')
                ->whereNull('students.deleted_at')
                ->when($sid, fn ($q) => $q->where('fees.school_id', $sid))
                ->when($fq !== '', fn ($q) => $q->where(fn ($sub) => $sub->whereLike('students.name', "%{$fq}%")->orWhereLike('fees.name', "%{$fq}%")))
                ->when($fStatus !== '', fn ($q) => $q->where('fees.status', $fStatus))
                ->when($fFrom !== '', fn ($q) => $q->whereDate('fees.day', '>=', $fFrom))
                ->when($fTo !== '', fn ($q) => $q->whereDate('fees.day', '<=', $fTo))
                ->select('fees.*', 'students.name as student_name', 'schools.name as school_name')
                ->latest('fees.id')->limit(100)->get()
            : collect();

        $attendance = ($tab === 'attendance' && isset($allowedTabs['attendance']))
            ? DB::table('attendance')->join('students', 'students.id', '=', 'attendance.student_id')
                ->whereNull('students.deleted_at')
                ->when($sid, fn ($q) => $q->where('attendance.school_id', $sid))
                ->when($fq !== '', fn ($q) => $q->whereLike('students.name', "%{$fq}%"))
                ->when($fStatus !== '', fn ($q) => $q->where('attendance.status', $fStatus))
                ->when($fFrom !== '', fn ($q) => $q->whereDate('attendance.day', '>=', $fFrom))
                ->when($fTo !== '', fn ($q) => $q->whereDate('attendance.day', '<=', $fTo))
                ->select('attendance.*', 'students.name as student_name')
                ->latest('attendance.id')->limit(100)->get()
            : collect();

        $transport = ($tab === 'transport' && isset($allowedTabs['transport']))
            ? DB::table('transport')->join('schools', 'schools.id', '=', 'transport.school_id')
                ->when($sid, fn ($q) => $q->where('transport.school_id', $sid))
                ->when($fq !== '', fn ($q) => $q->where(fn ($sub) => $sub->whereLike('transport.name', "%{$fq}%")->orWhereLike('transport.vehicle', "%{$fq}%")->orWhereLike('transport.driver', "%{$fq}%")))
                ->select('transport.*', 'schools.name as school_name')->get()
            : collect();

        $staff = ($tab === 'staff' && isset($allowedTabs['staff']))
            ? DB::table('staff')->join('schools', 'schools.id', '=', 'staff.school_id')
                ->when($sid, fn ($q) => $q->where('staff.school_id', $sid))
                ->when($fq !== '', fn ($q) => $q->where(fn ($sub) => $sub->whereLike('staff.name', "%{$fq}%")->orWhereLike('staff.email', "%{$fq}%")->orWhereLike('staff.position', "%{$fq}%")))
                ->select('staff.*', 'schools.name as school_name')->get()
            : collect();

        $marksheet = ($tab === 'marksheet' && isset($allowedTabs['marksheet']))
            ? DB::table('results')->join('students', 'students.id', '=', 'results.student_id')
                ->join('exams', 'exams.id', '=', 'results.exam_id')
                ->whereNull('students.deleted_at')
                ->when($sid, fn ($q) => $q->where('results.school_id', $sid))
                ->when($fq !== '', fn ($q) => $q->where(fn ($sub) => $sub->whereLike('students.name', "%{$fq}%")->orWhereLike('exams.name', "%{$fq}%")))
                ->when($fFrom !== '', fn ($q) => $q->whereDate('exams.day', '>=', $fFrom))
                ->when($fTo !== '', fn ($q) => $q->whereDate('exams.day', '<=', $fTo))
                ->select('results.*', 'students.name as student_name', 'exams.name as exam_name', 'exams.maximum')
                ->orderByDesc('results.marks')->limit(100)->get()
            : collect();

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($tab, $fees, $attendance, $transport, $staff, $marksheet) {
                $out = fopen('php://output', 'w');
                if ($tab === 'fees') {
                    fputcsv($out, ['School', 'Student', 'Fee', 'Due Date', 'Amount', 'Status']);
                    foreach ($fees as $f) {
                        $amt = $f->status === 'Paid' ? ($f->paid_amount ?? $f->net_amount ?? $f->amount) : ($f->net_amount ?? $f->amount);
                        fputcsv($out, [$f->school_name, $f->student_name, $f->name, $f->day, number_format((float) $amt, 2, '.', ''), $f->status]);
                    }
                } elseif ($tab === 'attendance') {
                    fputcsv($out, ['Date', 'Student', 'Status']);
                    foreach ($attendance as $a) fputcsv($out, [$a->day, $a->student_name, $a->status]);
                } elseif ($tab === 'transport') {
                    fputcsv($out, ['School', 'Route', 'Vehicle', 'Driver']);
                    foreach ($transport as $t) fputcsv($out, [$t->school_name, $t->name, $t->vehicle, $t->driver]);
                } elseif ($tab === 'staff') {
                    fputcsv($out, ['School', 'Name', 'Email', 'Position']);
                    foreach ($staff as $s) fputcsv($out, [$s->school_name, $s->name, $s->email, $s->position]);
                } else {
                    fputcsv($out, ['Student', 'Exam', 'Marks', 'Max', 'Percent']);
                    foreach ($marksheet as $m) {
                        $pct = $m->maximum ? round(($m->marks / $m->maximum) * 100) : 0;
                        fputcsv($out, [$m->student_name, $m->exam_name, $m->marks, $m->maximum, $pct . '%']);
                    }
                }
                fclose($out);
            }, "reports-360-{$tab}.csv", ['Content-Type' => 'text/csv']);
        }

        return view('suite.reports-360', compact('tab', 'allowedTabs', 'fees', 'attendance', 'transport', 'staff', 'marksheet', 'savedViews', 'filters', 'activeViewId'));
    }

    public function navigator()
    {
        $user = auth()->user();
        $sid = \App\Support\SchoolContext::resolve($user);
        $school = $sid ? DB::table('schools')->find($sid) : null;

        $canWrite = $user->hasPermission('records.write');
        $linkedIds = $user->linkedStudentIds();
        $linkedNames = $user->linkedParticipantNames();
        $linkedClassIds = $linkedIds === null
            ? null
            : (empty($linkedIds)
                ? []
                : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all());

        $subLinks = [
            'fees' => $canWrite
                ? [['Finance Hub', route('suite.fees.workspace')], ['Collect Fees', route('suite.fees.workspace', ['tab' => 'collect'])], ['Challans', route('suite.fees.workspace', ['tab' => 'challans'])]]
                : [['Finance Hub', route('suite.fees.workspace')], ['Due Fees', route('suite.fees.workspace', ['tab' => 'due'])], ['Challans', route('suite.fees.workspace', ['tab' => 'challans'])]],
            'students' => array_values(array_filter([
                ['ID Cards', route('suite.id-cards')],
                $canWrite ? ['Promotions', route('suite.promotions')] : null,
                $user->hasPermission('module.results') ? ['HPC', route('suite.hpc')] : null,
            ])),
            'attendance' => [['QR & Biometric', route('suite.smart-attendance')]],
            'canteen_wallets' => [['Canteen POS', route('suite.canteen-pos')]],
            'library' => [['Library Issues', route('suite.library-issues')]],
            'transport' => [['Boarding Log', route('suite.transport-boarding')]],
            'hostels' => [['Bed Allocations', route('suite.hostel-allocations')]],
            'labs' => [['Lab Issue Desk', route('suite.lab-desk')]],
            'rooms' => [['Free-Room Finder', route('suite.rooms-finder')], ['Bookings', route('suite.room-bookings')]],
            'alumni' => [['Reunions & RSVP', route('suite.reunions')]],
            'results' => [['Certificates', route('suite.certificates')], ['HPC', route('suite.hpc')]],
            'biometric_devices' => $user->hasPermission('module.attendance') ? [['QR & Biometric', route('suite.smart-attendance')]] : [],
            'late_fine_rules' => $user->hasPermission('module.fees') ? [['Overdue Fees', route('suite.fees.workspace', ['tab' => 'due'])]] : [],
            'accounts_ledger' => $user->hasPermission('reports.income-expense') ? [['Income & Expense', route('platform.reports.income-expense')]] : [],
            'payrolls' => $user->hasPermission('module.staff') ? [['Staff', route('erp.index', 'staff')]] : [],
            'inventory_items' => $user->hasPermission('module.assets') ? [['Assets', route('erp.index', 'assets')]] : [],
            'kb_articles' => [['AI Assistant', route('suite.ai-assistant')]],
        ];

        $suiteTools = collect([
            ['label' => 'Finance & Fees Hub', 'desc' => 'Collection, challans, assign & audit', 'url' => route('suite.fees.workspace'), 'icon' => 'wallet', 'tone' => 'green', 'allow' => $user->hasPermission('module.fees')],
            ['label' => 'QR & Biometric', 'desc' => 'Scan QR passes & punch logs', 'url' => route('suite.smart-attendance'), 'icon' => 'check', 'tone' => 'teal', 'allow' => $user->hasPermission('module.attendance')],
            ['label' => 'ID Cards', 'desc' => 'Printable student & staff QR passes', 'url' => route('suite.id-cards'), 'icon' => 'badge', 'tone' => 'blue', 'allow' => $user->hasPermission('module.students')],
            ['label' => '360° Reports', 'desc' => 'Cross-module analytics & saved views', 'url' => route('suite.reports-360'), 'icon' => 'chart', 'tone' => 'teal', 'allow' => $user->hasPermission('reports.view')],
            ['label' => 'AI Assistant', 'desc' => 'Natural-language campus insights', 'url' => route('suite.ai-assistant'), 'icon' => 'activity', 'tone' => 'rose', 'allow' => true],
            ['label' => 'Import Hub', 'desc' => 'CSV dry-run & bulk batch import', 'url' => route('suite.import-hub'), 'icon' => 'database', 'tone' => 'blue', 'allow' => \App\Support\ImportUndoAuth::canAccessImportHub($user)],
            ['label' => 'Undo Center', 'desc' => 'Reverse recent bulk actions safely', 'url' => route('suite.undo-center'), 'icon' => 'lock', 'tone' => 'amber', 'allow' => \App\Support\ImportUndoAuth::canAccessUndoCenter($user)],
            ['label' => 'Apps Center', 'desc' => 'Integrations & campus extensions', 'url' => route('suite.apps-center'), 'icon' => 'globe', 'tone' => 'cyan', 'allow' => !$user->isStudentParent()],
        ])->filter(fn ($t) => $t['allow'])->values();

        $modules = collect(config('erp'))
            ->filter(fn ($def, $key) => $user->hasPermission($key === 'schools' ? 'platform.schools' : "module.{$key}"))
            ->map(function ($def, $key) use ($sid, $subLinks, $linkedIds, $linkedNames, $linkedClassIds) {
                $q = DB::table($key);
                if ($sid && $key !== 'schools' && \Illuminate\Support\Facades\Schema::hasColumn($key, 'school_id')) {
                    $q->where('school_id', $sid);
                }
                if ($key === 'students') {
                    $q->whereNull('deleted_at');
                }
                if (isset($def[4]['student_id'])) {
                    $q->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', "{$key}.student_id")->whereNull('students.deleted_at'));
                }
                if ($linkedIds !== null) {
                    if ($key === 'students') {
                        empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedIds);
                    } elseif (isset($def[4]['student_id'])) {
                        empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds);
                    } elseif (in_array($key, ['classes', 'timetable', 'exams', 'homework', 'lesson_plans', 'study_materials', 'online_exams', 'live_classes'], true)) {
                        if ($key === 'classes') {
                            empty($linkedClassIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedClassIds);
                        } else {
                            empty($linkedClassIds) ? $q->whereRaw('1 = 0') : $q->whereIn('class_id', $linkedClassIds);
                        }
                        if ($key === 'online_exams') {
                            $q->where('status', '!=', 'Draft');
                        }
                    } elseif ($key === 'online_courses') {
                        $q->where('status', 'Published')->where(function ($sub) use ($linkedClassIds) {
                            $sub->whereNull('class_id');
                            if (!empty($linkedClassIds)) {
                                $sub->orWhereIn('class_id', $linkedClassIds);
                            }
                        });
                    } elseif ($key === 'chat_messages') {
                        empty($linkedNames)
                            ? $q->whereRaw('1 = 0')
                            : $q->where(fn ($sub) => $sub->whereIn('sender_name', $linkedNames)->orWhereIn('recipient_name', $linkedNames));
                    }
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
        \App\Support\SchoolContext::enforce((int) $payroll->school_id);
        $staff = DB::table('staff')->find($payroll->staff_id);
        $school = DB::table('schools')->find($payroll->school_id);
        return view('suite.payroll-slip', compact('payroll', 'staff', 'school'));
    }

    public function courseManage(int $id)
    {
        $course = DB::table('online_courses')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $course->school_id);
        $school = DB::table('schools')->find($course->school_id);
        $lessons = DB::table('course_lessons')->where('online_course_id', $id)->orderBy('id')->get();
        return view('suite.course-manage', compact('course', 'school', 'lessons'));
    }

    public function courseLessonAdd(Request $request, int $id)
    {
        $course = DB::table('online_courses')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $course->school_id);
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
        $user = Auth::user();
        abort_unless($user && $user->hasPermission('records.write'), 403);
        $exam = DB::table('online_exams')->find($id) ?? abort(404);
        $sid = \App\Support\SchoolContext::resolve($user);
        if ($sid && (int) $exam->school_id !== $sid) {
            abort(403, 'You cannot author questions for another school.');
        }
        $questions = DB::table('online_exam_questions')->where('online_exam_id', $id)->orderBy('id')->get();
        return view('suite.exam-questions', compact('exam', 'questions'));
    }

    public function examQuestionAdd(Request $request, int $id)
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission('records.write'), 403);
        $exam = DB::table('online_exams')->find($id) ?? abort(404);
        $sid = \App\Support\SchoolContext::resolve($user);
        if ($sid && (int) $exam->school_id !== $sid) {
            abort(403, 'You cannot author questions for another school.');
        }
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
        $sid = \App\Support\SchoolContext::resolve();
        $minCap = $request->integer('capacity');
        $type = $request->query('room_type');
        $query = DB::table('rooms')->join('schools', 'schools.id', '=', 'rooms.school_id')
            ->select('rooms.*', 'schools.name as school_name')
            ->where('rooms.status', 'Available')
            ->when($sid, fn ($q) => $q->where('rooms.school_id', $sid));
        if ($minCap > 0) $query->where('rooms.capacity', '>=', $minCap);
        if ($type) $query->where('rooms.room_type', $type);
        $rooms = $query->orderBy('rooms.capacity')->get();
        return view('suite.rooms-finder', compact('rooms'));
    }
}
