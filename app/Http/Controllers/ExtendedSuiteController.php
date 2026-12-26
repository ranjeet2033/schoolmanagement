<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ExtendedSuiteController extends Controller
{
    // ─── PHASE A: LMS, CBT ATTEMPT & CERTIFICATE GENERATOR ─────────────────────
    public function courseEnroll(Request $request, int $id)
    {
        $course = DB::table('online_courses')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $course->school_id);
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'coupon_code' => 'nullable|string|max:40',
        ]);
        $student = DB::table('students')->whereNull('deleted_at')->find($data['student_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $student->school_id);
        if ((int) $student->school_id !== (int) $course->school_id) {
            abort(403, 'Selected student does not belong to this course school.');
        }

        $outcome = DB::transaction(function () use ($id, $course, $student, $data) {
            $existing = DB::table('course_enrollments')
                ->where('online_course_id', $id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $preservedProgress = $existing->completed_at !== null
                    ? 100
                    : max(10, (int) $existing->progress_percent);

                $updates = ['updated_at' => now()];
                if (!empty($data['coupon_code']) && empty($existing->coupon_code)) {
                    $updates['coupon_code'] = $data['coupon_code'];
                }
                if ((int) $existing->progress_percent !== $preservedProgress) {
                    $updates['progress_percent'] = $preservedProgress;
                }
                if (count($updates) > 1) {
                    DB::table('course_enrollments')->where('id', $existing->id)->update($updates);
                }

                return ['existing' => true, 'progress' => $preservedProgress];
            }

            DB::table('course_enrollments')->insert([
                'online_course_id' => $id,
                'student_id' => $student->id,
                'coupon_code' => $data['coupon_code'] ?? null,
                'progress_percent' => 10,
                'completed_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Enrolled student #{$student->id} in course '{$course->name}'",
                (int) $course->school_id
            );

            return ['existing' => false, 'progress' => 10];
        });

        if ($outcome['existing']) {
            return back()->with('status', "Student already enrolled (progress {$outcome['progress']}% preserved).");
        }

        return back()->with('status', 'Student enrolled in course.');
    }

    public function courseComplete(int $enrollmentId)
    {
        $enrollment = DB::table('course_enrollments')
            ->join('online_courses', 'online_courses.id', '=', 'course_enrollments.online_course_id')
            ->where('course_enrollments.id', $enrollmentId)
            ->select('course_enrollments.*', 'online_courses.school_id', 'online_courses.name as course_name')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $enrollment->school_id);

        $alreadyCompleted = DB::transaction(function () use ($enrollmentId, $enrollment) {
            $locked = DB::table('course_enrollments')->where('id', $enrollmentId)->lockForUpdate()->first() ?? abort(404);
            if ($locked->completed_at !== null && (int) $locked->progress_percent === 100) {
                return true;
            }

            DB::table('course_enrollments')->where('id', $enrollmentId)->update([
                'progress_percent' => 100,
                'completed_at' => $locked->completed_at ?? now(),
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Completed course '{$enrollment->course_name}' for enrollment #{$enrollmentId}",
                (int) $enrollment->school_id
            );

            return false;
        });

        if ($alreadyCompleted) {
            return back()->with('status', 'Course already completed — QR certificate preserved.');
        }

        return back()->with('status', 'Course marked 100% complete — QR certificate unlocked.');
    }

    private function certificateTemplateCatalog(): array
    {
        $catalog = [
            'Bonafide Student Certificate' => [
                'name' => 'Bonafide Student Certificate',
                'accent' => '#0284c7',
                'badge' => 'Bonafide',
                'subtitle' => 'Official Enrollment Attestation',
            ],
            'Transfer Certificate (TC)' => [
                'name' => 'Transfer Certificate (TC)',
                'accent' => '#dc2626',
                'badge' => 'Transfer',
                'subtitle' => 'Institutional Migration & Clearance',
            ],
            'Merit Certificate' => [
                'name' => 'Merit Certificate',
                'accent' => '#ca8a04',
                'badge' => 'Merit',
                'subtitle' => 'Certificate of Academic Excellence',
            ],
            'Course Completion Certificate' => [
                'name' => 'Course Completion Certificate',
                'accent' => '#0f766e',
                'badge' => 'Completion',
                'subtitle' => 'Curriculum & Coursework Achievement',
            ],
            'Character & Conduct Certificate' => [
                'name' => 'Character & Conduct Certificate',
                'accent' => '#059669',
                'badge' => 'Conduct',
                'subtitle' => 'Official Moral & Disciplinary Testimonial',
            ],
        ];

        $ready = DB::table('ready_templates')
            ->whereIn('category', ['Certificate', 'Course Certificate', 'Character Certificate'])
            ->orderBy('title')
            ->get();

        foreach ($ready as $tpl) {
            if (!isset($catalog[$tpl->title])) {
                $catalog[$tpl->title] = [
                    'name' => $tpl->title,
                    'accent' => $tpl->accent_color ?: '#0284c7',
                    'badge' => $tpl->category ?: 'Certificate',
                    'subtitle' => $tpl->preview_text ?: 'Official Academic Certificate',
                ];
            }
        }

        return $catalog;
    }

    public function certificateGenerator(Request $request)
    {
        $sid = $this->activeSchoolId();
        $linkedIds = Auth::user()?->linkedStudentIds();

        if ($linkedIds !== null && $request->filled('student_id') && !in_array($request->integer('student_id'), $linkedIds, true)) {
            abort(403, 'You can only view certificates for your linked student(s).');
        }

        $classId = $request->integer('class_id') ?: null;
        $search = trim((string) $request->query('q', ''));

        $classes = DB::table('classes')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->orderBy('name')
            ->get(['id', 'name']);

        $allStudentsQuery = DB::table('students')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedIds))
            ->whereNull('deleted_at');

        $students = (clone $allStudentsQuery)
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('admission', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $certificateTemplates = $this->certificateTemplateCatalog();
        $templates = DB::table('ready_templates')->orderBy('title')->get();

        $activeIssued = null;
        if ($request->filled('cert_id') && Schema::hasTable('issued_certificates')) {
            $certRow = DB::table('issued_certificates')->find($request->integer('cert_id'));
            if ($certRow) {
                if ($sid && (int) $certRow->school_id !== $sid) {
                    abort(403, 'You cannot access a certificate from another school.');
                }
                if ($linkedIds !== null && !in_array((int) $certRow->student_id, $linkedIds, true)) {
                    abort(403, 'You can only view certificates for your linked student(s).');
                }
                $activeIssued = $certRow;
            }
        }

        $studentId = $activeIssued?->student_id
            ?: ($request->integer('student_id') ?: $students->first()?->id);
        $student = $studentId ? ($students->firstWhere('id', $studentId) ?: (clone $allStudentsQuery)->where('id', $studentId)->first()) : null;
        $school = $student ? DB::table('schools')->find($student->school_id) : ($sid ? DB::table('schools')->find($sid) : null);
        $class = $student ? DB::table('classes')->find($student->class_id) : null;

        $selectedTpl = $activeIssued?->template_name ?: (string) $request->query('template', 'Bonafide Student Certificate');
        if (!isset($certificateTemplates[$selectedTpl])) {
            $certificateTemplates[$selectedTpl] = [
                'name' => $selectedTpl,
                'accent' => '#0284c7',
                'badge' => 'Certificate',
                'subtitle' => 'Official Academic Certificate',
            ];
        }
        $templateMeta = $certificateTemplates[$selectedTpl];

        if (!$activeIssued && $student && Schema::hasTable('issued_certificates')) {
            $activeIssued = DB::table('issued_certificates')
                ->where('student_id', $student->id)
                ->where('template_name', $selectedTpl)
                ->where('status', 'issued')
                ->orderByDesc('id')
                ->first();
        }

        $session = $activeIssued?->academic_session ?: trim((string) $request->query('session', '2026–27'));
        $issueDate = $activeIssued?->issue_date ?: trim((string) $request->query('issue_date', now()->toDateString()));
        $purpose = $activeIssued?->purpose ?? trim((string) $request->query('purpose', ''));
        $remarks = $activeIssued?->remarks ?? trim((string) $request->query('remarks', ''));
        $signatory = $activeIssued?->signatory ?: trim((string) $request->query('signatory', 'Principal'));

        $issuedCertificates = collect();
        $issuedTotal = 0;
        $issuedMonth = 0;
        if (Schema::hasTable('issued_certificates')) {
            $issuedBase = DB::table('issued_certificates as ic')
                ->join('students as s', 's.id', '=', 'ic.student_id')
                ->leftJoin('classes as c', 'c.id', '=', 's.class_id')
                ->when($sid, fn ($q) => $q->where('ic.school_id', $sid))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('ic.student_id', $linkedIds));

            $issuedTotal = (clone $issuedBase)->where('ic.status', 'issued')->count();
            $issuedMonth = (clone $issuedBase)
                ->where('ic.status', 'issued')
                ->whereBetween('ic.issue_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->count();

            $issuedCertificates = (clone $issuedBase)
                ->select('ic.*', 's.name as student_name', 's.admission as student_admission', 'c.name as class_name')
                ->orderByDesc('ic.id')
                ->limit(20)
                ->get();
        }

        $summary = [
            'students_count' => $students->count(),
            'issued_total' => $issuedTotal,
            'issued_month' => $issuedMonth,
            'templates_count' => count($certificateTemplates),
        ];

        $previewCode = $activeIssued?->certificate_code
            ?: ($student ? 'DRAFT-' . ($student->school_id ?? 0) . '-' . $student->id . '-' . date('Y') : 'DRAFT-0-0-' . date('Y'));
        $verifyUrl = route('certificate.verify', ['code' => $previewCode]);

        return view('suite.certificate-generator', compact(
            'students',
            'classes',
            'templates',
            'certificateTemplates',
            'templateMeta',
            'student',
            'school',
            'class',
            'selectedTpl',
            'activeIssued',
            'issuedCertificates',
            'summary',
            'classId',
            'search',
            'session',
            'issueDate',
            'purpose',
            'remarks',
            'signatory',
            'previewCode',
            'verifyUrl'
        ));
    }

    public function certificateIssue(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'template' => ['required', 'string', 'max:150'],
            'academic_session' => ['nullable', 'string', 'max:40'],
            'issue_date' => ['nullable', 'date'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'signatory' => ['nullable', 'string', 'max:100'],
        ]);

        $student = DB::table('students')->whereNull('deleted_at')->find((int) $data['student_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $student->school_id);

        $code = 'CERT-' . date('Y') . '-' . str_pad((string) $student->id, 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(4));
        $now = now();

        $certId = DB::table('issued_certificates')->insertGetId([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'issued_by' => Auth::id(),
            'certificate_code' => $code,
            'template_name' => trim($data['template']),
            'academic_session' => trim((string) ($data['academic_session'] ?? '2026–27')) ?: '2026–27',
            'issue_date' => $data['issue_date'] ?: $now->toDateString(),
            'purpose' => ($p = trim((string) ($data['purpose'] ?? ''))) !== '' ? $p : null,
            'remarks' => ($r = trim((string) ($data['remarks'] ?? ''))) !== '' ? $r : null,
            'signatory' => trim((string) ($data['signatory'] ?? 'Principal')) ?: 'Principal',
            'status' => 'issued',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return redirect()
            ->route('suite.certificates', [
                'student_id' => $student->id,
                'template' => $data['template'],
                'cert_id' => $certId,
            ])
            ->with('status', "Certificate {$code} issued and registered for {$student->name}.");
    }

    public function certificateRevoke(Request $request, int $id)
    {
        $cert = DB::table('issued_certificates')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $cert->school_id);

        DB::table('issued_certificates')->where('id', $id)->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', "Certificate {$cert->certificate_code} has been marked as revoked.");
    }

    public function certificateVerify(string $code)
    {
        $certificate = Schema::hasTable('issued_certificates')
            ? DB::table('issued_certificates as ic')
                ->join('students as s', 's.id', '=', 'ic.student_id')
                ->leftJoin('classes as c', 'c.id', '=', 's.class_id')
                ->leftJoin('schools as sc', 'sc.id', '=', 'ic.school_id')
                ->where('ic.certificate_code', $code)
                ->select(
                    'ic.*',
                    's.name as student_name',
                    's.admission as student_admission',
                    's.guardian as student_guardian',
                    'c.name as class_name',
                    'sc.name as school_name',
                    'sc.city as school_city'
                )
                ->first()
            : null;

        return view('suite.certificate-verify', compact('certificate', 'code'));
    }

    public function examAttempt(int $id)
    {
        $user = Auth::user();
        $exam = DB::table('online_exams')->find($id) ?? abort(404);
        $sid = \App\Support\SchoolContext::resolve($user);
        if ($sid && (int) $exam->school_id !== $sid) {
            abort(403, 'You cannot access an exam from another school.');
        }

        $isStaffReviewer = $user && !$user->isStudentParent() && $user->hasPermission('records.write');
        abort_if($user?->isStudentParent() && $exam->status === 'Draft', 403, 'This exam has not been published.');
        $canSubmit = $isStaffReviewer || ($user?->isStudentParent() && $exam->status === 'Published');

        if ($user && $user->isStudentParent()) {
            $linkedIds = $user->linkedStudentIds() ?? [];
            $students = empty($linkedIds)
                ? collect()
                : DB::table('students')
                    ->whereIn('id', $linkedIds)
                    ->where('school_id', $exam->school_id)
                    ->whereNull('deleted_at')
                    ->when($exam->class_id, fn ($q) => $q->where('class_id', $exam->class_id))
                    ->orderBy('name')
                    ->get();

            if ($students->isEmpty()) {
                abort(403, 'You are not eligible for this online exam.');
            }
        } else {
            $students = DB::table('students')
                ->where('school_id', $exam->school_id)
                ->when($exam->class_id, fn ($q) => $q->where('class_id', $exam->class_id))
                ->whereNull('deleted_at')
                ->orderBy('name')
                ->get();
        }

        $questionCols = $isStaffReviewer
            ? ['id', 'online_exam_id', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'marks']
            : ['id', 'online_exam_id', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'marks'];

        $questions = DB::table('online_exam_questions')
            ->where('online_exam_id', $id)
            ->orderBy('id')
            ->get($questionCols);

        $eligibleIds = $students->pluck('id')->all();
        $attempts = DB::table('online_exam_attempts')
            ->join('students', 'students.id', '=', 'online_exam_attempts.student_id')
            ->where('online_exam_id', $id)
            ->when(!$isStaffReviewer, fn ($q) => empty($eligibleIds) ? $q->whereRaw('1 = 0') : $q->whereIn('online_exam_attempts.student_id', $eligibleIds))
            ->select('online_exam_attempts.*', 'students.name as student_name')
            ->latest('online_exam_attempts.id')
            ->get();

        return view('suite.exam-attempt', compact('exam', 'questions', 'students', 'attempts', 'isStaffReviewer', 'canSubmit'));
    }

    public function examSubmit(Request $request, int $id)
    {
        $user = Auth::user();
        $exam = DB::table('online_exams')->find($id) ?? abort(404);
        $sid = \App\Support\SchoolContext::resolve($user);
        if ($sid && (int) $exam->school_id !== $sid) {
            abort(403, 'You cannot submit an exam from another school.');
        }

        $isStaffReviewer = $user && !$user->isStudentParent() && $user->hasPermission('records.write');

        if ($user && $user->isStudentParent()) {
            abort_unless($exam->status === 'Published', 403, 'This exam is not accepting submissions.');
            $linkedIds = $user->linkedStudentIds() ?? [];
            $eligibleStudents = empty($linkedIds)
                ? collect()
                : DB::table('students')
                    ->whereIn('id', $linkedIds)
                    ->where('school_id', $exam->school_id)
                    ->whereNull('deleted_at')
                    ->when($exam->class_id, fn ($q) => $q->where('class_id', $exam->class_id))
                    ->get(['id']);

            if ($eligibleStudents->isEmpty()) {
                abort(403, 'You are not eligible for this online exam.');
            }

            $eligibleIds = $eligibleStudents->pluck('id')->map(fn ($v) => (int) $v)->all();
            if ($request->filled('student_id') && !in_array($request->integer('student_id'), $eligibleIds, true)) {
                abort(403, 'You can only submit attempts for your own eligible student record.');
            }

            $data = $request->validate([
                'answers' => 'required|array',
            ]);
            $targetStudentId = $request->integer('student_id') ?: $eligibleIds[0];
        } else {
            abort_unless($isStaffReviewer, 403, 'You do not have permission to submit attempts for other students.');
            $data = $request->validate([
                'student_id' => 'required|exists:students,id',
                'answers' => 'required|array',
            ]);
            $targetStudentId = (int) $data['student_id'];
            $validStudent = DB::table('students')
                ->where('id', $targetStudentId)
                ->where('school_id', $exam->school_id)
                ->when($exam->class_id, fn ($query) => $query->where('class_id', $exam->class_id))
                ->whereNull('deleted_at')
                ->exists();
            if (!$validStudent) {
                abort(403, 'Selected student is not eligible for this exam.');
            }
        }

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
            'student_id' => $targetStudentId,
            'score' => $score,
            'total_marks' => $total ?: $exam->maximum,
            'answers' => json_encode($data['answers']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', "CBT Exam submitted! Auto-graded score: {$score} / ".($total ?: $exam->maximum).'.');
    }

    // ─── PHASE B: LAB DESK, ROOM BOOKINGS, ALUMNI REUNIONS, CANTEEN TOPUP ──────
    public function labDesk(Request $request)
    {
        $sid = \App\Support\SchoolContext::resolve();
        $labId = $request->integer('lab_id') ?: null;
        $logType = trim((string) $request->query('log_type', ''));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $openCounts = DB::table('lab_logs')
            ->join('labs', 'labs.id', '=', 'lab_logs.lab_id')
            ->when($sid, fn ($q) => $q->where('labs.school_id', $sid))
            ->whereIn('lab_logs.status', ['Issued', 'Open'])
            ->select('lab_logs.lab_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('lab_logs.lab_id')
            ->pluck('cnt', 'lab_id');

        $labs = DB::table('labs')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->orderBy('name')
            ->get()
            ->map(function ($lab) use ($openCounts) {
                $lab->open_count = (int) ($openCounts[$lab->id] ?? 0);
                return $lab;
            });

        $baseLogs = DB::table('lab_logs')
            ->join('labs', 'labs.id', '=', 'lab_logs.lab_id')
            ->when($sid, fn ($q) => $q->where('labs.school_id', $sid));

        $summary = [
            'total_labs' => $labs->count(),
            'total_logs' => (clone $baseLogs)->count(),
            'issued_active' => (clone $baseLogs)->where('lab_logs.status', 'Issued')->count(),
            'open_incidents' => (clone $baseLogs)->where('lab_logs.status', 'Open')->count(),
            'practicals_month' => (clone $baseLogs)
                ->where('lab_logs.log_type', 'Practical')
                ->whereBetween('lab_logs.log_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->count(),
        ];

        $logs = (clone $baseLogs)
            ->when($labId, fn ($q) => $q->where('lab_logs.lab_id', $labId))
            ->when($logType !== '', fn ($q) => $q->where('lab_logs.log_type', $logType))
            ->when($status !== '', fn ($q) => $q->where('lab_logs.status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('lab_logs.title', 'like', "%{$search}%")
                        ->orWhere('lab_logs.person_name', 'like', "%{$search}%")
                        ->orWhere('labs.name', 'like', "%{$search}%");
                });
            })
            ->select('lab_logs.*', 'labs.name as lab_name', 'labs.lab_type as lab_type', 'labs.in_charge as lab_in_charge')
            ->latest('lab_logs.id')
            ->get();

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="lab-desk-logs-' . now()->format('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($logs) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['ID', 'Lab', 'Lab Type', 'Log Type', 'Title / Apparatus', 'Person', 'Date', 'Status'], ',', '"', '');
                foreach ($logs as $row) {
                    $cells = [
                        $row->id,
                        $row->lab_name,
                        $row->lab_type ?? '',
                        $row->log_type,
                        $row->title,
                        $row->person_name,
                        $row->log_date,
                        $row->status,
                    ];
                    fputcsv($out, array_map(fn ($v) => preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', (string) $v) ? "'" . $v : $v, $cells), ',', '"', '');
                }
                fclose($out);
            }, 200, $headers);
        }

        return view('suite.lab-desk', compact('labs', 'logs', 'summary', 'labId', 'logType', 'status', 'search'));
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
        $lab = DB::table('labs')->find($data['lab_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $lab->school_id);
        if (in_array((string) ($lab->status ?? ''), ['Inactive', 'Closed'], true)) {
            return back()->withInput()->withErrors(['lab_id' => 'Selected lab is currently inactive or closed.']);
        }
        if ((string) ($lab->status ?? '') === 'Maintenance' && $data['log_type'] !== 'Incident') {
            return back()->withInput()->withErrors(['lab_id' => 'Selected lab is under maintenance. Only Incident reports can be logged.']);
        }
        DB::table('lab_logs')->insert($data + [
            'status' => $data['log_type'] === 'Apparatus Issue' ? 'Issued' : ($data['log_type'] === 'Incident' ? 'Open' : 'Completed'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('status', "{$data['log_type']} recorded for {$lab->name}.");
    }

    public function labLogReturn(int $id)
    {
        $log = DB::table('lab_logs')
            ->join('labs', 'labs.id', '=', 'lab_logs.lab_id')
            ->where('lab_logs.id', $id)
            ->select('lab_logs.*', 'labs.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $log->school_id);

        if (!in_array((string) $log->status, ['Issued', 'Open'], true)) {
            return back()->with('status', 'This lab entry is already closed.');
        }

        $nextStatus = ($log->log_type === 'Incident' || $log->status === 'Open') ? 'Resolved' : 'Returned';
        DB::table('lab_logs')->where('id', $id)->update(['status' => $nextStatus, 'updated_at' => now()]);
        return back()->with('status', $nextStatus === 'Resolved' ? 'Incident marked Resolved.' : 'Apparatus marked Returned.');
    }

    public function labLogDestroy(int $id)
    {
        $log = DB::table('lab_logs')
            ->join('labs', 'labs.id', '=', 'lab_logs.lab_id')
            ->where('lab_logs.id', $id)
            ->select('lab_logs.*', 'labs.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $log->school_id);

        DB::table('lab_logs')->where('id', $id)->delete();
        return back()->with('status', 'Lab log entry deleted.');
    }

    public function roomBookings(Request $request)
    {
        $sid = \App\Support\SchoolContext::resolve();
        $roomId = $request->integer('room_id') ?: null;
        $bookingType = trim((string) $request->query('booking_type', ''));
        $status = trim((string) $request->query('status', ''));
        $date = trim((string) $request->query('date', ''));
        $search = trim((string) $request->query('q', ''));

        $pendingCounts = DB::table('room_bookings')
            ->join('rooms', 'rooms.id', '=', 'room_bookings.room_id')
            ->when($sid, fn ($q) => $q->where('rooms.school_id', $sid))
            ->where('room_bookings.status', 'Pending')
            ->select('room_bookings.room_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('room_bookings.room_id')
            ->pluck('cnt', 'room_id');

        $rooms = DB::table('rooms')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->orderBy('name')
            ->get()
            ->map(function ($rm) use ($pendingCounts) {
                $rm->pending_count = (int) ($pendingCounts[$rm->id] ?? 0);
                return $rm;
            });

        $baseBookings = DB::table('room_bookings')
            ->join('rooms', 'rooms.id', '=', 'room_bookings.room_id')
            ->when($sid, fn ($q) => $q->where('rooms.school_id', $sid));

        $summary = [
            'total_rooms' => $rooms->count(),
            'pending_requests' => (clone $baseBookings)->where('room_bookings.status', 'Pending')->count(),
            'approved_bookings' => (clone $baseBookings)->where('room_bookings.status', 'Approved')->count(),
            'open_maintenance' => (clone $baseBookings)->where('room_bookings.booking_type', 'Maintenance')->where('room_bookings.status', 'Pending')->count(),
            'today_bookings' => (clone $baseBookings)->whereDate('room_bookings.booking_date', now()->toDateString())->where('room_bookings.status', 'Approved')->count(),
        ];

        $bookings = (clone $baseBookings)
            ->when($roomId, fn ($q) => $q->where('room_bookings.room_id', $roomId))
            ->when($bookingType !== '', fn ($q) => $q->where('room_bookings.booking_type', $bookingType))
            ->when($status !== '', fn ($q) => $q->where('room_bookings.status', $status))
            ->when($date !== '', fn ($q) => $q->whereDate('room_bookings.booking_date', $date))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('room_bookings.requested_by', 'like', "%{$search}%")
                        ->orWhere('room_bookings.purpose', 'like', "%{$search}%")
                        ->orWhere('rooms.name', 'like', "%{$search}%");
                });
            })
            ->select('room_bookings.*', 'rooms.name as room_name', 'rooms.room_type as room_type', 'rooms.floor as room_floor', 'rooms.capacity as room_capacity')
            ->latest('room_bookings.id')
            ->get();

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="room-bookings-' . now()->format('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($bookings) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, ['ID', 'Room', 'Type', 'Requested By', 'Purpose', 'Date', 'Time Slot', 'Status'], ',', '"', '');
                foreach ($bookings as $row) {
                    $cells = [
                        $row->id,
                        $row->room_name,
                        $row->booking_type,
                        $row->requested_by,
                        $row->purpose,
                        $row->booking_date,
                        $row->time_slot,
                        $row->status,
                    ];
                    fputcsv($out, array_map(fn ($v) => preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', (string) $v) ? "'" . $v : $v, $cells), ',', '"', '');
                }
                fclose($out);
            }, 200, $headers);
        }

        return view('suite.room-bookings', compact('rooms', 'bookings', 'summary', 'roomId', 'bookingType', 'status', 'date', 'search'));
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
        $room = DB::table('rooms')->find($data['room_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $room->school_id);
        DB::table('room_bookings')->insert($data + ['status' => 'Pending', 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('status', "{$data['booking_type']} request submitted.");
    }

    public function roomBookingApprove(int $id)
    {
        $b = DB::table('room_bookings')
            ->join('rooms', 'rooms.id', '=', 'room_bookings.room_id')
            ->where('room_bookings.id', $id)
            ->select('room_bookings.*', 'rooms.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $b->school_id);

        $outcome = DB::transaction(function () use ($id, $b) {
            $locked = DB::table('room_bookings')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            if ($locked->status !== 'Pending') {
                return 'not_pending';
            }

            $room = DB::table('rooms')->where('id', $locked->room_id)->lockForUpdate()->first() ?? abort(404);

            if ($locked->booking_type === 'Booking') {
                if ($room->status === 'Maintenance') {
                    return 'maintenance';
                }

                $conflict = DB::table('room_bookings')
                    ->where('room_id', $locked->room_id)
                    ->whereDate('booking_date', $locked->booking_date)
                    ->where('time_slot', $locked->time_slot)
                    ->where('status', 'Approved')
                    ->where('id', '!=', $id)
                    ->exists();

                if ($conflict) {
                    return 'conflict';
                }
            }

            $newStatus = $locked->booking_type === 'Maintenance' ? 'Resolved' : 'Approved';
            DB::table('room_bookings')->where('id', $id)->update([
                'status' => $newStatus,
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Room booking #{$id} marked {$newStatus}",
                (int) $b->school_id
            );

            return 'ok';
        });

        if ($outcome === 'not_pending') {
            return back()->withErrors(['room' => 'Room request has already been processed.']);
        }
        if ($outcome === 'maintenance') {
            return back()->withErrors(['room' => 'Room is currently under maintenance.']);
        }
        if ($outcome === 'conflict') {
            return back()->withErrors(['room' => 'Room is already approved for this date and time slot.']);
        }

        return back()->with('status', 'Room request updated.');
    }

    public function roomBookingReject(int $id)
    {
        $b = DB::table('room_bookings')
            ->join('rooms', 'rooms.id', '=', 'room_bookings.room_id')
            ->where('room_bookings.id', $id)
            ->select('room_bookings.*', 'rooms.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $b->school_id);

        if (!in_array((string) $b->status, ['Pending', 'Approved'], true)) {
            return back()->with('status', 'This booking or ticket is already closed.');
        }

        $nextStatus = $b->status === 'Approved' ? 'Cancelled' : 'Rejected';
        DB::table('room_bookings')->where('id', $id)->update([
            'status' => $nextStatus,
            'updated_at' => now(),
        ]);

        \App\Support\ActivityLog::record(
            "Room booking #{$id} marked {$nextStatus}",
            (int) $b->school_id
        );

        return back()->with('status', "Request marked {$nextStatus}.");
    }

    public function roomBookingDestroy(int $id)
    {
        $b = DB::table('room_bookings')
            ->join('rooms', 'rooms.id', '=', 'room_bookings.room_id')
            ->where('room_bookings.id', $id)
            ->select('room_bookings.*', 'rooms.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $b->school_id);

        DB::table('room_bookings')->where('id', $id)->delete();
        return back()->with('status', 'Room booking entry deleted.');
    }

    public function reunions(Request $request)
    {
        $sid = \App\Support\SchoolContext::resolve();
        $eventId = $request->integer('event_id') ?: null;
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();

        $eventCounts = DB::table('reunion_rsvps')
            ->join('reunion_events', 'reunion_events.id', '=', 'reunion_rsvps.reunion_event_id')
            ->when($sid, fn ($q) => $q->where('reunion_events.school_id', $sid))
            ->select(
                'reunion_rsvps.reunion_event_id',
                DB::raw("SUM(CASE WHEN reunion_rsvps.status IN ('Confirmed','Checked In') THEN 1 ELSE 0 END) as occupied_count"),
                DB::raw("SUM(CASE WHEN reunion_rsvps.status = 'Checked In' THEN 1 ELSE 0 END) as checked_in_count"),
                DB::raw("SUM(CASE WHEN reunion_rsvps.status = 'Waitlist' THEN 1 ELSE 0 END) as waitlist_count")
            )
            ->groupBy('reunion_rsvps.reunion_event_id')
            ->get()
            ->keyBy('reunion_event_id');

        $events = DB::table('reunion_events')->join('schools', 'schools.id', '=', 'reunion_events.school_id')
            ->when($sid, fn ($q) => $q->where('reunion_events.school_id', $sid))
            ->select('reunion_events.*', 'schools.name as school_name')
            ->latest('reunion_events.id')
            ->get()
            ->map(function ($ev) use ($eventCounts) {
                $c = $eventCounts->get($ev->id);
                $ev->occupied_count = (int) ($c->occupied_count ?? 0);
                $ev->checked_in_count = (int) ($c->checked_in_count ?? 0);
                $ev->waitlist_count = (int) ($c->waitlist_count ?? 0);
                return $ev;
            });

        $baseRsvps = DB::table('reunion_rsvps')->join('reunion_events', 'reunion_events.id', '=', 'reunion_rsvps.reunion_event_id')
            ->when($sid, fn ($q) => $q->where('reunion_events.school_id', $sid));

        $summary = [
            'total_events' => $events->count(),
            'total_rsvps' => (clone $baseRsvps)->count(),
            'confirmed' => (clone $baseRsvps)->where('reunion_rsvps.status', 'Confirmed')->count(),
            'checked_in' => (clone $baseRsvps)->where('reunion_rsvps.status', 'Checked In')->count(),
            'waitlist' => (clone $baseRsvps)->where('reunion_rsvps.status', 'Waitlist')->count(),
        ];

        $rsvps = (clone $baseRsvps)
            ->when($eventId, fn ($q) => $q->where('reunion_rsvps.reunion_event_id', $eventId))
            ->when($status !== '', fn ($q) => $q->where('reunion_rsvps.status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('reunion_rsvps.name', 'like', "%{$search}%")
                        ->orWhere('reunion_rsvps.email', 'like', "%{$search}%")
                        ->orWhere('reunion_rsvps.pass_code', 'like', "%{$search}%")
                        ->orWhere('reunion_rsvps.graduation_year', 'like', "%{$search}%");
                });
            })
            ->select('reunion_rsvps.*', 'reunion_events.title as event_title')
            ->latest('reunion_rsvps.id')
            ->get();

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="reunion-rsvps-' . now()->format('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($rsvps) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Pass Code', 'Name', 'Email', 'Event', 'Batch', 'Status']);
                foreach ($rsvps as $row) {
                    fputcsv($out, [
                        $row->pass_code,
                        $row->name,
                        $row->email,
                        $row->event_title,
                        $row->graduation_year,
                        $row->status,
                    ]);
                }
                fclose($out);
            }, 200, $headers);
        }

        return view('suite.reunions', compact('schools', 'events', 'rsvps', 'summary', 'eventId', 'status', 'search'));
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
        \App\Support\SchoolContext::enforce((int) $data['school_id']);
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

        $emailNormalized = strtolower(trim($data['email']));

        $result = DB::transaction(function () use ($event, $data, $emailNormalized) {
            $lockedEvent = DB::table('reunion_events')->where('id', $event->id)->lockForUpdate()->first() ?? abort(404);

            $existing = DB::table('reunion_rsvps')
                ->where('reunion_event_id', $lockedEvent->id)
                ->whereRaw('LOWER(TRIM(email)) = ?', [$emailNormalized])
                ->first();

            if ($existing) {
                return [
                    'duplicate' => true,
                    'status' => $existing->status,
                    'pass' => $existing->pass_code,
                ];
            }

            $occupiedCount = DB::table('reunion_rsvps')
                ->where('reunion_event_id', $lockedEvent->id)
                ->whereIn('status', ['Confirmed', 'Checked In'])
                ->count();

            $status = $occupiedCount >= (int) $lockedEvent->capacity ? 'Waitlist' : 'Confirmed';
            $pass = 'PASS-'.strtoupper(substr(md5($emailNormalized.microtime()), 0, 6));

            DB::table('reunion_rsvps')->insert([
                'reunion_event_id' => $lockedEvent->id,
                'name' => $data['name'],
                'email' => $emailNormalized,
                'graduation_year' => $data['graduation_year'],
                'status' => $status,
                'pass_code' => $pass,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'duplicate' => false,
                'status' => $status,
                'pass' => $pass,
            ];
        });

        if ($result['duplicate']) {
            return back()->with('status', "RSVP already recorded ({$result['status']})! Your Check-in Pass Code: {$result['pass']}");
        }

        return back()->with('status', "RSVP {$result['status']}! Your Check-in Pass Code: {$result['pass']}");
    }

    public function rsvpCheckin(int $id)
    {
        $rsvp = DB::table('reunion_rsvps')
            ->join('reunion_events', 'reunion_events.id', '=', 'reunion_rsvps.reunion_event_id')
            ->where('reunion_rsvps.id', $id)
            ->select('reunion_rsvps.*', 'reunion_events.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $rsvp->school_id);

        $outcome = DB::transaction(function () use ($id, $rsvp) {
            $locked = DB::table('reunion_rsvps')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            if ($locked->status === 'Checked In') {
                return 'already_checked_in';
            }
            if ($locked->status !== 'Confirmed') {
                return 'not_confirmed';
            }

            DB::table('reunion_rsvps')->where('id', $id)->update([
                'status' => 'Checked In',
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Checked in alumnus '{$locked->name}' (RSVP #{$id})",
                (int) $rsvp->school_id
            );

            return 'ok';
        });

        if ($outcome === 'already_checked_in') {
            return back()->with('status', 'Alumnus is already checked in.');
        }
        if ($outcome === 'not_confirmed') {
            return back()->withErrors(['reunion' => 'Only Confirmed RSVPs can check in. Waitlisted RSVPs cannot be checked in.']);
        }

        return back()->with('status', 'Alumnus checked in.');
    }

    public function rsvpPromote(int $id)
    {
        $rsvp = DB::table('reunion_rsvps')
            ->join('reunion_events', 'reunion_events.id', '=', 'reunion_rsvps.reunion_event_id')
            ->where('reunion_rsvps.id', $id)
            ->select('reunion_rsvps.*', 'reunion_events.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $rsvp->school_id);

        $outcome = DB::transaction(function () use ($id, $rsvp) {
            $lockedRsvp = DB::table('reunion_rsvps')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            if ($lockedRsvp->status !== 'Waitlist') {
                return 'not_waitlist';
            }

            $lockedEvent = DB::table('reunion_events')->where('id', $lockedRsvp->reunion_event_id)->lockForUpdate()->first() ?? abort(404);
            $occupiedCount = DB::table('reunion_rsvps')
                ->where('reunion_event_id', $lockedEvent->id)
                ->whereIn('status', ['Confirmed', 'Checked In'])
                ->count();

            if ($occupiedCount >= (int) $lockedEvent->capacity) {
                return 'at_capacity';
            }

            DB::table('reunion_rsvps')->where('id', $id)->update([
                'status' => 'Confirmed',
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Promoted waitlisted alumnus '{$lockedRsvp->name}' (RSVP #{$id})",
                (int) $rsvp->school_id
            );

            return 'ok';
        });

        if ($outcome === 'not_waitlist') {
            return back()->with('status', 'Only waitlisted RSVPs can be promoted.');
        }
        if ($outcome === 'at_capacity') {
            return back()->withErrors(['reunion' => 'Event is already at full capacity.']);
        }

        return back()->with('status', 'Waitlisted alumnus promoted to Confirmed.');
    }

    public function rsvpDestroy(int $id)
    {
        $rsvp = DB::table('reunion_rsvps')
            ->join('reunion_events', 'reunion_events.id', '=', 'reunion_rsvps.reunion_event_id')
            ->where('reunion_rsvps.id', $id)
            ->select('reunion_rsvps.*', 'reunion_events.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $rsvp->school_id);

        DB::table('reunion_rsvps')->where('id', $id)->delete();
        return back()->with('status', 'RSVP entry deleted.');
    }

    public function reunionDestroy(int $id)
    {
        $ev = DB::table('reunion_events')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $ev->school_id);

        DB::transaction(function () use ($id, $ev) {
            DB::table('reunion_rsvps')->where('reunion_event_id', $id)->delete();
            DB::table('reunion_events')->where('id', $id)->delete();
            \App\Support\ActivityLog::record("Deleted reunion event '{$ev->title}' (#{$id})", (int) $ev->school_id);
        });

        return back()->with('status', "Reunion event '{$ev->title}' deleted.");
    }

    public function canteenTopup(Request $request)
    {
        $data = $request->validate([
            'wallet_id' => 'required|exists:canteen_wallets,id',
            'amount' => 'required|numeric|min:1|max:100000',
        ]);
        $wallet = DB::table('canteen_wallets')->find($data['wallet_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $wallet->school_id);
        if (($wallet->status ?? 'Active') !== 'Active') {
            return back()->withErrors(['canteen' => 'Cannot top up an inactive or frozen wallet.']);
        }
        $amount = round((float) $data['amount'], 2);
        DB::transaction(function () use ($wallet, $amount) {
            DB::table('canteen_wallets')->where('id', $wallet->id)->lockForUpdate()->increment('balance', $amount);
            \App\Support\ActivityLog::record(
                "Topped up canteen wallet #{$wallet->id} by ₹" . number_format($amount, 2),
                (int) $wallet->school_id
            );
        });
        return back()->with('status', 'Wallet topped up by ₹' . number_format($amount, 2) . '.');
    }

    public function canteenItemStore(Request $request)
    {
        if (!$request->filled('school_id') && ($sid = \App\Support\SchoolContext::resolve())) {
            $request->merge(['school_id' => $sid]);
        }
        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'name' => 'required|string|max:120',
            'price' => 'required|numeric|min:1|max:10000',
            'stock' => 'required|integer|min:0|max:100000',
            'supplier' => 'nullable|string|max:120',
        ]);
        \App\Support\SchoolContext::enforce((int) $data['school_id']);
        DB::table('canteen_items')->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        \App\Support\ActivityLog::record("Added canteen menu item '{$data['name']}' (₹{$data['price']})", (int) $data['school_id']);
        return back()->with('status', "Menu item '{$data['name']}' added.");
    }

    // ─── PHASE C: LIBRARY, TRANSPORT, HOSTEL, PROMOTION, QR/BIOMETRIC, WEBSITE ─
    public function libraryIssues(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);
        $linkedIds = $user?->linkedStudentIds();

        $libraryId = $request->integer('library_id') ?: null;
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $today = now()->toDateString();

        $activeByBook = DB::table('library_issues')
            ->join('library', 'library.id', '=', 'library_issues.library_id')
            ->when($sid, fn ($q) => $q->where('library.school_id', $sid))
            ->whereNull('library_issues.returned_at')
            ->select('library_issues.library_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('library_issues.library_id')
            ->pluck('cnt', 'library_id');

        $books = DB::table('library')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->orderBy('name')
            ->get()
            ->map(function ($b) use ($activeByBook) {
                $issued = (int) ($activeByBook[$b->id] ?? 0);
                $b->issued_count = $issued;
                $b->available_copies = max(0, (int) $b->copies - $issued);
                return $b;
            });

        $students = DB::table('students')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedIds))
            ->whereNull('deleted_at')
            ->orderBy('name')->get();

        $baseIssues = DB::table('library_issues')
            ->join('library', 'library.id', '=', 'library_issues.library_id')
            ->join('students', 'students.id', '=', 'library_issues.student_id')
            ->when($sid, fn ($q) => $q->where('library.school_id', $sid)->where('students.school_id', $sid))
            ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('library_issues.student_id', $linkedIds));

        $summary = [
            'total_titles' => $books->count(),
            'available_copies' => (int) $books->sum('available_copies'),
            'currently_issued' => (clone $baseIssues)->whereNull('library_issues.returned_at')->count(),
            'overdue' => (clone $baseIssues)->whereNull('library_issues.returned_at')->whereDate('library_issues.due_at', '<', $today)->count(),
            'returned' => (clone $baseIssues)->whereNotNull('library_issues.returned_at')->count(),
        ];

        $issues = (clone $baseIssues)
            ->when($libraryId, fn ($q) => $q->where('library_issues.library_id', $libraryId))
            ->when($status === 'Issued', fn ($q) => $q->whereNull('library_issues.returned_at'))
            ->when($status === 'Overdue', fn ($q) => $q->whereNull('library_issues.returned_at')->whereDate('library_issues.due_at', '<', $today))
            ->when($status === 'Returned', fn ($q) => $q->whereNotNull('library_issues.returned_at'))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('library.name', 'like', "%{$search}%")
                        ->orWhere('students.name', 'like', "%{$search}%")
                        ->orWhere('students.admission', 'like', "%{$search}%")
                        ->orWhere('library_issues.isbn', 'like', "%{$search}%");
                });
            })
            ->select('library_issues.*', 'library.name as book_title', 'library.author as book_author', 'students.name as student_name', 'students.admission as student_admission')
            ->latest('library_issues.id')->get();

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="library-issues-' . now()->format('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($issues, $today) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'Book', 'Student', 'Admission', 'ISBN', 'Issued At', 'Due At', 'Returned At', 'Status']);
                foreach ($issues as $row) {
                    $st = $row->returned_at ? 'Returned' : ($row->due_at < $today ? 'Overdue' : 'Issued');
                    fputcsv($out, [
                        $row->id,
                        $row->book_title,
                        $row->student_name,
                        $row->student_admission ?? '',
                        $row->isbn ?? '',
                        $row->issued_at,
                        $row->due_at,
                        $row->returned_at ?? '',
                        $st,
                    ]);
                }
                fclose($out);
            }, 200, $headers);
        }

        return view('suite.library-issues', compact('books', 'students', 'issues', 'summary', 'libraryId', 'status', 'search', 'today'));
    }

    public function libraryIssueStore(Request $request)
    {
        $data = $request->validate([
            'library_id' => 'required|exists:library,id',
            'student_id' => 'required|exists:students,id',
            'isbn' => 'nullable|string|max:60',
            'due_at' => 'required|date',
        ]);
        $book = DB::table('library')->find($data['library_id']) ?? abort(404);
        $student = DB::table('students')->whereNull('deleted_at')->find($data['student_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $book->school_id);
        \App\Support\SchoolContext::enforce((int) $student->school_id);
        if ((int) $book->school_id !== (int) $student->school_id) {
            abort(403, 'Book and student must belong to the same school.');
        }

        $outcome = DB::transaction(function () use ($data, $book, $student) {
            $lockedBook = DB::table('library')->where('id', $book->id)->lockForUpdate()->first() ?? abort(404);
            $activeIssues = DB::table('library_issues')
                ->where('library_id', $lockedBook->id)
                ->whereNull('returned_at')
                ->count();

            if ($activeIssues >= (int) $lockedBook->copies) {
                return 'no_copies';
            }

            $alreadyIssued = DB::table('library_issues')
                ->where('library_id', $lockedBook->id)
                ->where('student_id', $student->id)
                ->whereNull('returned_at')
                ->exists();

            if ($alreadyIssued) {
                return 'duplicate_student';
            }

            DB::table('library_issues')->insert($data + [
                'issued_at' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Issued book '{$lockedBook->name}' to student #{$student->id}",
                (int) $lockedBook->school_id
            );

            return 'ok';
        });

        if ($outcome === 'no_copies') {
            return back()->withErrors(['library' => 'No copies of this book are currently available.']);
        }
        if ($outcome === 'duplicate_student') {
            return back()->withErrors(['library' => 'This student already has an unreturned copy of this book.']);
        }

        return back()->with('status', 'Book issued to student.');
    }

    public function libraryReturn(int $id)
    {
        $issue = DB::table('library_issues')
            ->join('library', 'library.id', '=', 'library_issues.library_id')
            ->where('library_issues.id', $id)
            ->select('library_issues.*', 'library.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $issue->school_id);

        $returned = DB::transaction(function () use ($id, $issue) {
            $locked = DB::table('library_issues')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            if ($locked->returned_at !== null) {
                return false;
            }

            DB::table('library_issues')
                ->where('id', $id)
                ->whereNull('returned_at')
                ->update(['returned_at' => now(), 'updated_at' => now()]);

            \App\Support\ActivityLog::record(
                "Returned library issue #{$id}",
                (int) $issue->school_id
            );

            return true;
        });

        if (!$returned) {
            return back()->withErrors(['library' => 'Book issue has already been returned.']);
        }

        return back()->with('status', 'Book returned.');
    }

    public function libraryIssueDestroy(int $id)
    {
        $issue = DB::table('library_issues')
            ->join('library', 'library.id', '=', 'library_issues.library_id')
            ->where('library_issues.id', $id)
            ->select('library_issues.*', 'library.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $issue->school_id);

        DB::table('library_issues')->where('id', $id)->delete();
        return back()->with('status', 'Library issue record deleted.');
    }

    public function transportBoarding(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);
        $linkedIds = $user?->linkedStudentIds();

        $transportId = $request->integer('transport_id') ?: null;
        $direction = trim((string) $request->query('direction', ''));
        $date = trim((string) $request->query('date', ''));
        $search = trim((string) $request->query('q', ''));
        $today = now()->toDateString();

        $todayByRoute = DB::table('transport_boardings')
            ->join('transport', 'transport.id', '=', 'transport_boardings.transport_id')
            ->when($sid, fn ($q) => $q->where('transport.school_id', $sid))
            ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('transport_boardings.student_id', $linkedIds))
            ->whereDate('transport_boardings.boarding_date', $today)
            ->select('transport_boardings.transport_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('transport_boardings.transport_id')
            ->pluck('cnt', 'transport_id');

        $routes = DB::table('transport')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->orderBy('name')
            ->get()
            ->map(function ($r) use ($todayByRoute) {
                $r->today_count = (int) ($todayByRoute[$r->id] ?? 0);
                return $r;
            });

        $students = DB::table('students')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedIds))
            ->whereNull('deleted_at')
            ->orderBy('name')->get();

        $baseBoardings = DB::table('transport_boardings')
            ->join('transport', 'transport.id', '=', 'transport_boardings.transport_id')
            ->join('students', 'students.id', '=', 'transport_boardings.student_id')
            ->when($sid, fn ($q) => $q->where('transport.school_id', $sid)->where('students.school_id', $sid))
            ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('transport_boardings.student_id', $linkedIds));

        $summary = [
            'total_routes' => $routes->count(),
            'today_total' => (clone $baseBoardings)->whereDate('transport_boardings.boarding_date', $today)->count(),
            'today_pickups' => (clone $baseBoardings)->whereDate('transport_boardings.boarding_date', $today)->where('transport_boardings.direction', 'Pickup')->count(),
            'today_drops' => (clone $baseBoardings)->whereDate('transport_boardings.boarding_date', $today)->where('transport_boardings.direction', 'Drop')->count(),
            'total_logs' => (clone $baseBoardings)->count(),
        ];

        $boardings = (clone $baseBoardings)
            ->when($transportId, fn ($q) => $q->where('transport_boardings.transport_id', $transportId))
            ->when($direction !== '', fn ($q) => $q->where('transport_boardings.direction', $direction))
            ->when($date !== '', fn ($q) => $q->whereDate('transport_boardings.boarding_date', $date))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('students.name', 'like', "%{$search}%")
                        ->orWhere('students.admission', 'like', "%{$search}%")
                        ->orWhere('transport.name', 'like', "%{$search}%")
                        ->orWhere('transport.vehicle', 'like', "%{$search}%");
                });
            })
            ->select('transport_boardings.*', 'transport.name as route_name', 'transport.vehicle as route_vehicle', 'transport.driver as route_driver', 'students.name as student_name', 'students.admission as student_admission')
            ->latest('transport_boardings.id')->get();

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="transport-boarding-' . now()->format('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($boardings) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'Route', 'Vehicle', 'Student', 'Admission', 'Date', 'Direction', 'Status']);
                foreach ($boardings as $row) {
                    fputcsv($out, [
                        $row->id,
                        $row->route_name,
                        $row->route_vehicle ?? '',
                        $row->student_name,
                        $row->student_admission ?? '',
                        $row->boarding_date,
                        $row->direction,
                        $row->status,
                    ]);
                }
                fclose($out);
            }, 200, $headers);
        }

        return view('suite.transport-boarding', compact('routes', 'students', 'boardings', 'summary', 'transportId', 'direction', 'date', 'search'));
    }

    public function transportBoardStore(Request $request)
    {
        $data = $request->validate([
            'transport_id' => 'required|exists:transport,id',
            'student_id' => 'required|exists:students,id',
            'direction' => 'required|in:Pickup,Drop',
            'boarding_date' => 'nullable|date',
        ]);
        $route = DB::table('transport')->find($data['transport_id']) ?? abort(404);
        $student = DB::table('students')->whereNull('deleted_at')->find($data['student_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $route->school_id);
        \App\Support\SchoolContext::enforce((int) $student->school_id);
        if ((int) $route->school_id !== (int) $student->school_id) {
            abort(403, 'Route and student must belong to the same school.');
        }

        $boardingDate = !empty($data['boarding_date']) ? $data['boarding_date'] : now()->toDateString();
        $duplicate = DB::table('transport_boardings')
            ->where('transport_id', $route->id)
            ->where('student_id', $student->id)
            ->whereDate('boarding_date', $boardingDate)
            ->where('direction', $data['direction'])
            ->exists();
        if ($duplicate) {
            return back()->withErrors(['transport' => "{$student->name} is already marked {$data['direction']} on {$route->name} for {$boardingDate}."]);
        }

        DB::table('transport_boardings')->insert([
            'transport_id' => $route->id,
            'student_id' => $student->id,
            'direction' => $data['direction'],
            'boarding_date' => $boardingDate,
            'status' => 'Boarded',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \App\Support\ActivityLog::record(
            "Marked {$data['direction']} boarding for student #{$student->id} on route '{$route->name}'",
            (int) $route->school_id
        );
        return back()->with('status', 'Boarding marked.');
    }

    public function transportBoardDestroy(int $id)
    {
        $row = DB::table('transport_boardings')
            ->join('transport', 'transport.id', '=', 'transport_boardings.transport_id')
            ->where('transport_boardings.id', $id)
            ->select('transport_boardings.*', 'transport.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $row->school_id);

        DB::table('transport_boardings')->where('id', $id)->delete();
        return back()->with('status', 'Boarding log deleted.');
    }

    public function hostelAllocations(Request $request)
    {
        $sid = \App\Support\SchoolContext::resolve();
        $hostelId = $request->integer('hostel_id') ?: null;
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $hostels = DB::table('hostels')->when($sid, fn ($q) => $q->where('school_id', $sid))->orderBy('name')->get();
        $students = DB::table('students')->when($sid, fn ($q) => $q->where('school_id', $sid))->whereNull('deleted_at')->orderBy('name')->get();

        $totalBeds = (int) $hostels->sum('capacity');
        $occupiedBeds = (int) $hostels->sum('occupied');

        $baseAllocations = DB::table('hostel_allocations')
            ->join('hostels', 'hostels.id', '=', 'hostel_allocations.hostel_id')
            ->join('students', 'students.id', '=', 'hostel_allocations.student_id')
            ->when($sid, fn ($q) => $q->where('hostels.school_id', $sid)->where('students.school_id', $sid));

        $summary = [
            'total_hostels' => $hostels->count(),
            'total_beds' => $totalBeds,
            'occupied_beds' => $occupiedBeds,
            'available_beds' => max(0, $totalBeds - $occupiedBeds),
            'active_residents' => (clone $baseAllocations)->where('hostel_allocations.status', 'Active')->count(),
        ];

        $allocations = (clone $baseAllocations)
            ->when($hostelId, fn ($q) => $q->where('hostel_allocations.hostel_id', $hostelId))
            ->when($status !== '', fn ($q) => $q->where('hostel_allocations.status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('students.name', 'like', "%{$search}%")
                        ->orWhere('students.admission', 'like', "%{$search}%")
                        ->orWhere('hostels.name', 'like', "%{$search}%")
                        ->orWhere('hostel_allocations.bed_number', 'like', "%{$search}%");
                });
            })
            ->select('hostel_allocations.*', 'hostels.name as hostel_name', 'hostels.room_type as room_type', 'students.name as student_name', 'students.admission as student_admission')
            ->latest('hostel_allocations.id')->get();

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="hostel-allocations-' . now()->format('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($allocations) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'Hostel & Room', 'Student', 'Admission', 'Bed Number', 'Allocated At', 'Status']);
                foreach ($allocations as $row) {
                    fputcsv($out, [
                        $row->id,
                        $row->hostel_name,
                        $row->student_name,
                        $row->student_admission ?? '',
                        $row->bed_number,
                        $row->allocated_at,
                        $row->status,
                    ]);
                }
                fclose($out);
            }, 200, $headers);
        }

        return view('suite.hostel-allocations', compact('hostels', 'students', 'allocations', 'summary', 'hostelId', 'status', 'search'));
    }

    public function hostelAllocate(Request $request)
    {
        $data = $request->validate([
            'hostel_id' => 'required|exists:hostels,id',
            'student_id' => 'required|exists:students,id',
            'bed_number' => 'required|string|max:30',
        ]);
        $hostel = DB::table('hostels')->find($data['hostel_id']) ?? abort(404);
        $student = DB::table('students')->whereNull('deleted_at')->find($data['student_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $hostel->school_id);
        \App\Support\SchoolContext::enforce((int) $student->school_id);
        if ((int) $hostel->school_id !== (int) $student->school_id) {
            abort(403, 'Hostel and student must belong to the same school.');
        }

        $outcome = DB::transaction(function () use ($data, $hostel, $student) {
            $lockedHostel = DB::table('hostels')->where('id', $hostel->id)->lockForUpdate()->first() ?? abort(404);

            $bedTaken = DB::table('hostel_allocations')
                ->where('hostel_id', $lockedHostel->id)
                ->where('bed_number', $data['bed_number'])
                ->where('status', 'Active')
                ->exists();
            if ($bedTaken) {
                return 'bed_taken';
            }

            $studentAllocated = DB::table('hostel_allocations')
                ->where('student_id', $student->id)
                ->where('status', 'Active')
                ->exists();
            if ($studentAllocated) {
                return 'student_allocated';
            }

            $incremented = DB::table('hostels')
                ->where('id', $lockedHostel->id)
                ->whereColumn('occupied', '<', 'capacity')
                ->increment('occupied');

            if ($incremented === 0) {
                return 'full';
            }

            DB::table('hostel_allocations')->insert($data + [
                'allocated_at' => now()->toDateString(),
                'status' => 'Active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Allocated bed '{$data['bed_number']}' in '{$lockedHostel->name}' to student #{$student->id}",
                (int) $lockedHostel->school_id
            );

            return 'ok';
        });

        if ($outcome === 'bed_taken') {
            return back()->withErrors(['hostel' => "Bed '{$data['bed_number']}' is already occupied."]);
        }
        if ($outcome === 'student_allocated') {
            return back()->withErrors(['hostel' => 'Student already has an active hostel bed allocation.']);
        }
        if ($outcome === 'full') {
            return back()->withErrors(['hostel' => 'Hostel is at full capacity.']);
        }

        return back()->with('status', 'Hostel bed allocated.');
    }

    public function hostelVacate(int $id)
    {
        $alloc = DB::table('hostel_allocations')
            ->join('hostels', 'hostels.id', '=', 'hostel_allocations.hostel_id')
            ->where('hostel_allocations.id', $id)
            ->select('hostel_allocations.*', 'hostels.school_id', 'hostels.name as hostel_name')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $alloc->school_id);

        $vacated = DB::transaction(function () use ($id, $alloc) {
            $locked = DB::table('hostel_allocations')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            if ($locked->status !== 'Active') {
                return false;
            }

            DB::table('hostel_allocations')->where('id', $id)->update([
                'status' => 'Vacated',
                'updated_at' => now(),
            ]);

            DB::table('hostels')
                ->where('id', $locked->hostel_id)
                ->where('occupied', '>', 0)
                ->decrement('occupied');

            \App\Support\ActivityLog::record(
                "Vacated bed '{$locked->bed_number}' in '{$alloc->hostel_name}' (allocation #{$id})",
                (int) $alloc->school_id
            );

            return true;
        });

        if (!$vacated) {
            return back()->with('status', 'This bed allocation is already vacated.');
        }

        return back()->with('status', 'Bed vacated and occupancy updated.');
    }

    public function hostelDestroy(int $id)
    {
        $alloc = DB::table('hostel_allocations')
            ->join('hostels', 'hostels.id', '=', 'hostel_allocations.hostel_id')
            ->where('hostel_allocations.id', $id)
            ->select('hostel_allocations.*', 'hostels.school_id')
            ->first() ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $alloc->school_id);

        DB::transaction(function () use ($id, $alloc) {
            $locked = DB::table('hostel_allocations')->where('id', $id)->lockForUpdate()->first();
            if (!$locked) {
                return;
            }
            if ($locked->status === 'Active') {
                DB::table('hostels')->where('id', $locked->hostel_id)->where('occupied', '>', 0)->decrement('occupied');
            }
            DB::table('hostel_allocations')->where('id', $id)->delete();
            \App\Support\ActivityLog::record("Deleted hostel allocation #{$id}", (int) $alloc->school_id);
        });

        return back()->with('status', 'Hostel allocation record deleted.');
    }

    public function promotions(Request $request)
    {
        $sid = \App\Support\SchoolContext::resolve();
        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();

        $studentCounts = DB::table('students')
            ->when($sid, fn ($q) => $q->where('school_id', $sid))
            ->whereNull('deleted_at')
            ->select('class_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('class_id')
            ->pluck('cnt', 'class_id');

        $classes = DB::table('classes')
            ->leftJoin('schools', 'schools.id', '=', 'classes.school_id')
            ->when($sid, fn ($q) => $q->where('classes.school_id', $sid))
            ->select('classes.*', 'schools.name as school_name')
            ->orderBy('classes.name')
            ->get()
            ->map(function ($c) use ($studentCounts) {
                $c->student_count = (int) ($studentCounts[$c->id] ?? 0);
                return $c;
            });

        $history = DB::table('student_promotions')
            ->join('classes as fc', 'fc.id', '=', 'student_promotions.from_class_id')
            ->join('classes as tc', 'tc.id', '=', 'student_promotions.to_class_id')
            ->leftJoin('schools', 'schools.id', '=', 'student_promotions.school_id')
            ->when($sid, fn ($q) => $q->where('student_promotions.school_id', $sid))
            ->select('student_promotions.*', 'fc.name as from_class', 'tc.name as to_class', 'schools.name as school_name')
            ->latest('student_promotions.id')
            ->get()
            ->map(function ($h) {
                $ids = json_decode($h->student_ids, true);
                $h->student_count = is_array($ids) ? count($ids) : 0;
                return $h;
            });

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="student-promotions-' . now()->format('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($history) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'School', 'From Class', 'To Class', 'Students Promoted', 'Promoted By', 'Status', 'Created At', 'Undone At']);
                foreach ($history as $row) {
                    fputcsv($out, [
                        $row->id,
                        $row->school_name ?? '',
                        $row->from_class,
                        $row->to_class,
                        $row->student_count,
                        $row->promoted_by,
                        $row->undone_at ? 'Undone' : 'Active',
                        $row->created_at,
                        $row->undone_at ?? '',
                    ]);
                }
                fclose($out);
            }, 200, $headers);
        }

        $summary = [
            'total_classes' => $classes->count(),
            'active_students' => (int) $studentCounts->sum(),
            'active_batches' => $history->whereNull('undone_at')->count(),
            'students_promoted' => (int) $history->whereNull('undone_at')->sum('student_count'),
        ];

        return view('suite.promotions', compact('schools', 'classes', 'history', 'summary'));
    }

    public function promoteStore(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'from_class_id' => 'required|exists:classes,id',
            'to_class_id' => 'required|exists:classes,id|different:from_class_id',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'integer',
        ]);
        \App\Support\SchoolContext::enforce((int) $data['school_id']);
        $fromClass = DB::table('classes')->find($data['from_class_id']) ?? abort(404);
        $toClass = DB::table('classes')->find($data['to_class_id']) ?? abort(404);
        if ((int) $fromClass->school_id !== (int) $data['school_id'] || (int) $toClass->school_id !== (int) $data['school_id']) {
            abort(403, 'Source and target classes must belong to the selected school.');
        }

        $query = DB::table('students')
            ->where('school_id', $data['school_id'])
            ->where('class_id', $data['from_class_id'])
            ->whereNull('deleted_at');

        if (!empty($data['student_ids'])) {
            $query->whereIn('id', array_map('intval', $data['student_ids']));
        }

        $studentIds = $query->pluck('id')->all();
        if (empty($studentIds)) {
            return back()->withErrors(['promotion' => 'No active students found in the source class.']);
        }
        DB::transaction(function () use ($data, $studentIds) {
            DB::table('students')
                ->where('school_id', $data['school_id'])
                ->whereIn('id', $studentIds)
                ->update(['class_id' => $data['to_class_id'], 'updated_at' => now()]);

            $promoId = DB::table('student_promotions')->insertGetId([
                'school_id' => $data['school_id'],
                'from_class_id' => $data['from_class_id'],
                'to_class_id' => $data['to_class_id'],
                'student_ids' => json_encode($studentIds),
                'promoted_by' => Auth::user()->name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Promoted " . count($studentIds) . " student(s) (Promotion #{$promoId})",
                (int) $data['school_id']
            );
        });

        return back()->with('status', 'Promoted '.count($studentIds).' students to target class.');
    }

    public function promoteUndo(int $id)
    {
        $p = DB::table('student_promotions')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $p->school_id);

        if ($p->undone_at) {
            return back()->with('status', 'Student promotion already undone.');
        }

        $ids = array_values(array_unique(array_map('intval', json_decode($p->student_ids, true) ?: [])));

        $outcome = DB::transaction(function () use ($id, $p, $ids) {
            $locked = DB::table('student_promotions')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
            if ($locked->undone_at) {
                return 'already_undone';
            }

            $newerActive = DB::table('student_promotions')
                ->where('school_id', $locked->school_id)
                ->where('id', '>', $locked->id)
                ->whereNull('undone_at')
                ->get();

            foreach ($newerActive as $newer) {
                $newerIds = array_map('intval', json_decode($newer->student_ids, true) ?: []);
                if (!empty(array_intersect($ids, $newerIds))) {
                    return 'stale_transition';
                }
            }

            if (!empty($ids)) {
                $eligibleCount = DB::table('students')
                    ->where('school_id', $locked->school_id)
                    ->whereIn('id', $ids)
                    ->where('class_id', $locked->to_class_id)
                    ->whereNull('deleted_at')
                    ->count();

                if ($eligibleCount === 0) {
                    return 'stale_transition';
                }

                DB::table('students')
                    ->where('school_id', $locked->school_id)
                    ->whereIn('id', $ids)
                    ->where('class_id', $locked->to_class_id)
                    ->update(['class_id' => $locked->from_class_id, 'updated_at' => now()]);
            }

            DB::table('student_promotions')->where('id', $id)->update(['undone_at' => now(), 'updated_at' => now()]);

            \App\Support\ActivityLog::record(
                "Undid student promotion #{$id}",
                (int) $locked->school_id
            );

            return 'undone';
        });

        if ($outcome === 'stale_transition') {
            return back()->withErrors(['promotion' => 'Cannot undo an older promotion while a newer promotion is active. Undo the latest promotion first.']);
        }

        return back()->with('status', 'Student promotion undone.');
    }

    public function feeRevert(Request $request, int $id)
    {
        $fee = DB::table('fees')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $fee->school_id);
        $data = $request->validate(['reason' => 'required|string|max:255']);

        if ($fee->status !== 'Paid') {
            return back()->withErrors(['fee' => 'Only Paid fees can be reversed.']);
        }

        $reverted = DB::transaction(function () use ($id, $fee, $data) {
            $count = DB::table('fees')
                ->where('id', $id)
                ->where('school_id', $fee->school_id)
                ->where('status', 'Paid')
                ->update([
                    'status' => 'Pending',
                    'paid_amount' => null,
                    'paid_at' => null,
                    'revert_reason' => $data['reason'],
                    'reverted_at' => now(),
                    'updated_at' => now(),
                ]);

            if ($count > 0) {
                \App\Support\ActivityLog::record(
                    "Reverted fee #{$id} ({$fee->name}, ₹" . number_format((float) $fee->amount, 2) . ") to Pending — Reason: {$data['reason']}",
                    (int) $fee->school_id
                );
            }

            return $count;
        });

        if ($reverted === 0) {
            return back()->withErrors(['fee' => 'Only Paid fees can be reversed.']);
        }

        return back()->with('status', "Fee #{$id} reverted to Pending (Reason: {$data['reason']}).");
    }

    public function smartAttendance(Request $request)
    {
        $sid = \App\Support\SchoolContext::resolve();
        $checkinSchools = $sid === null ? DB::table('schools')->orderBy('name')->pluck('name', 'id') : collect();
        $students = DB::table('students')->when($sid, fn ($q) => $q->where('school_id', $sid))->whereNull('deleted_at')->orderBy('name')->get();
        $devices = DB::table('biometric_devices')->when($sid, fn ($q) => $q->where('school_id', $sid))->orderBy('name')->get();

        $baseLogs = DB::table('biometric_logs')
            ->leftJoin('students', 'students.id', '=', 'biometric_logs.student_id')
            ->when($sid, fn ($q) => $q->where('biometric_logs.school_id', $sid));

        $today = today('Asia/Kolkata')->toDateString();
        $summary = [
            'total_punches' => (clone $baseLogs)->count(),
            'today_punches' => (clone $baseLogs)->whereDate('biometric_logs.punched_at', $today)->count(),
            'qr_punches' => (clone $baseLogs)->where('biometric_logs.punch_mode', 'QR')->count(),
            'devices' => $devices->count(),
        ];

        $logsQuery = (clone $baseLogs)
            ->when($request->filled('punch_mode') && in_array($request->query('punch_mode'), ['QR', 'Fingerprint', 'Face'], true), fn ($q) => $q->where('biometric_logs.punch_mode', $request->query('punch_mode')))
            ->when($request->filled('day') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('day')), fn ($q) => $q->whereDate('biometric_logs.punched_at', $request->query('day')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . trim((string) $request->query('q')) . '%';
                $q->where(fn ($sub) => $sub->whereLike('students.name', $term)->orWhereLike('students.admission', $term)->orWhereLike('biometric_logs.device_serial', $term));
            });

        $logs = $logsQuery
            ->select('biometric_logs.*', 'students.name as student_name', 'students.admission as student_admission')
            ->latest('biometric_logs.id')->limit(30)->get();

        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="smart-attendance-' . now()->format('Y-m-d') . '.csv"',
            ];
            return response()->stream(function () use ($logs) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'Student', 'Admission', 'Device Serial', 'Mode', 'Punched At']);
                foreach ($logs as $row) {
                    fputcsv($out, [
                        $row->id,
                        $row->student_name ?? 'Unknown',
                        $row->student_admission ?? '',
                        $row->device_serial,
                        $row->punch_mode,
                        $row->punched_at,
                    ]);
                }
                fclose($out);
            }, 200, $headers);
        }

        $q = trim((string) $request->query('q', ''));
        $passStudents = $q !== ''
            ? $students->filter(fn ($s) => stripos((string) $s->name, $q) !== false || stripos((string) $s->admission, $q) !== false)->take(24)
            : $students->take(24);

        return view('suite.smart-attendance', compact('students', 'passStudents', 'devices', 'logs', 'summary', 'checkinSchools'));
    }

    public function qrCheckin(Request $request)
    {
        $data = $request->validate([
            'admission' => 'required|string|max:120',
            'punch_mode' => 'required|in:QR,Fingerprint,Face',
            'device_serial' => 'nullable|string|max:80',
            'school_id' => 'nullable|integer|exists:schools,id',
        ]);

        $admission = trim((string) $data['admission']);
        if (preg_match('/^(?:ADM|QR|STUDENT)\s*:\s*(.+)$/i', $admission, $m)) {
            $admission = trim($m[1]);
        }

        $sid = \App\Support\SchoolContext::resolve();
        $selectedSchool = isset($data['school_id']) ? (int) $data['school_id'] : null;
        abort_if($sid !== null && $selectedSchool !== null && $selectedSchool !== $sid, 403);
        $schoolId = $sid ?? $selectedSchool;
        $matches = DB::table('students')
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->where('admission', $admission)
            ->whereNull('deleted_at')
            ->limit(2)
            ->get();

        if ($matches->count() > 1) {
            return back()->withInput()->withErrors(['qr' => 'This admission number is used by multiple schools. Choose a school before checking in.']);
        }
        $student = $matches->first();

        if (!$student && $sid !== null) {
            $existsElsewhere = DB::table('students')
                ->where('admission', $admission)
                ->whereNull('deleted_at')
                ->exists();
            if ($existsElsewhere) {
                abort(403, 'You are not authorized to record attendance for another school.');
            }
        }

        if (!$student) {
            return back()->withErrors(['qr' => "Student admission '{$admission}' not found."]);
        }

        \App\Support\SchoolContext::enforce((int) $student->school_id);

        $deviceSerial = trim((string) ($data['device_serial'] ?? ''));
        if ($deviceSerial !== '') {
            $dev = DB::table('biometric_devices')
                ->where('school_id', $student->school_id)
                ->where('serial_number', $deviceSerial)
                ->first();
            $deviceSerial = $dev ? $dev->serial_number : $data['punch_mode'].'-GATE-01';
        } else {
            $deviceSerial = $data['punch_mode'].'-GATE-01';
        }

        DB::transaction(function () use ($student, $data, $deviceSerial) {
            DB::table('biometric_logs')->insert([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'device_serial' => $deviceSerial,
                'punch_mode' => $data['punch_mode'],
                'punched_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('attendance')->updateOrInsert(
                ['student_id' => $student->id, 'day' => today('Asia/Kolkata')->toDateString()],
                ['school_id' => $student->school_id, 'status' => 'Present', 'created_at' => now(), 'updated_at' => now()]
            );
            \App\Support\ActivityLog::record(
                "{$student->name} checked in via {$data['punch_mode']}",
                (int) $student->school_id
            );
        });

        return back()->with('status', "{$student->name} marked Present via {$data['punch_mode']}.");
    }

    public function smartAttendanceDestroy(int $id)
    {
        $log = DB::table('biometric_logs')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $log->school_id);

        DB::table('biometric_logs')->where('id', $id)->delete();
        return back()->with('status', 'Attendance punch log deleted.');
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
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);

        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'module' => 'required|in:students,staff,classes',
            'csv_data' => 'required|string',
        ]);

        if ($sid !== null && (int) $data['school_id'] !== $sid) {
            abort(403, 'You are not authorized to preview imports for this school.');
        }

        if (!\App\Support\ImportUndoAuth::canAccessModule($user, $data['module'], (int) $data['school_id'])) {
            abort(403, 'You do not have permission to preview imports for this module.');
        }

        $parsed = \App\Support\CsvImportValidator::parseAndValidate(
            $data['csv_data'],
            $data['module'],
            (int) $data['school_id']
        );

        $hubData = \App\Support\ImportUndoAuth::importHubData($user);

        return view('suite.import-hub', array_merge($hubData, [
            'dryRun' => $parsed['rows'],
            'dryRunHeaderError' => $parsed['headerError'],
            'draft' => $data,
        ]));
    }

    public function saveReportView(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'report_tab' => 'required|in:fees,attendance,transport,staff,marksheet',
            'filters_query' => 'nullable|string|max:255',
        ]);

        $requiredPerm = \App\Support\ReportViewHelper::TAB_PERMISSIONS[$data['report_tab']][1] ?? null;
        if (!$requiredPerm || !$user || !$user->hasPermission($requiredPerm)) {
            abort(403, 'You do not have permission to save a view for this report tab.');
        }

        $parsed = \App\Support\ReportViewHelper::parseFiltersQuery($data['filters_query'] ?? '');
        $direct = \App\Support\ReportViewHelper::sanitizeFilters($request->only(['q', 'status', 'from', 'to']));
        $cleanFilters = array_merge($parsed, $direct);

        $viewId = DB::table('saved_report_views')->insertGetId([
            'school_id' => $sid,
            'user_id' => $user->id,
            'name' => $data['name'],
            'report_tab' => $data['report_tab'],
            'filters_query' => http_build_query($cleanFilters),
            'created_by' => $user->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \App\Support\ActivityLog::record("Saved 360° report view '{$data['name']}'", $sid);

        return redirect()->route('suite.reports-360', ['view' => $viewId])
            ->with('status', "Saved 360° report view '{$data['name']}'.");
    }

    // ─── FINANCE & FEES WORKSPACE ─────────────────────────────────────────────
    private function activeSchoolId(): ?int
    {
        return \App\Support\SchoolContext::resolve(null, true);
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
        $linkedIds = Auth::user()?->linkedStudentIds();
        $scopeFees = fn ($qr) => $linkedIds === null
            ? $qr
            : (empty($linkedIds) ? $qr->whereRaw('1 = 0') : $qr->whereIn('fees.student_id', $linkedIds));

        $netPaySql = \App\Support\FeeDiscountHelper::netPayableSql('fees');
        $collectedSql = \App\Support\FeeDiscountHelper::collectedSql('fees');
        $schoolTz = ($school && isset($school->timezone) && in_array($school->timezone, timezone_identifiers_list(), true))
            ? $school->timezone
            : 'Asia/Kolkata';
        $schoolNow = now($schoolTz);

        $baseFees = $scopeFees(
            DB::table('fees')
                ->join('students', 'students.id', '=', 'fees.student_id')
                ->whereNull('students.deleted_at')
                ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
        );
        $totalAssigned = (float) (clone $baseFees)->selectRaw("COALESCE(SUM(CASE WHEN fees.status = 'Paid' THEN {$collectedSql} ELSE {$netPaySql} END), 0) as total")->value('total');
        $totalCollected = (float) (clone $baseFees)->where('fees.status', 'Paid')->selectRaw("COALESCE(SUM({$collectedSql}), 0) as total")->value('total');
        $totalDue = (float) (clone $baseFees)->where('fees.status', 'Pending')->selectRaw("COALESCE(SUM({$netPaySql}), 0) as total")->value('total');
        $defaultersCount = (int) (clone $baseFees)->where('fees.status', 'Pending')->distinct()->count('fees.student_id');
        $today = $schoolNow->toDateString();
        $collectedToday = (float) (clone $baseFees)->where('fees.status', 'Paid')->whereNotNull('fees.paid_at')->whereDate('fees.paid_at', $today)->selectRaw("COALESCE(SUM({$collectedSql}), 0) as total")->value('total');
        $collectionPct = $totalAssigned > 0 ? round(($totalCollected / $totalAssigned) * 100, 1) : 0;

        $trendSeries = [];
        for ($i = 14; $i >= 0; $i--) {
            $d = $schoolNow->copy()->subDays($i);
            $amt = (float) (clone $baseFees)->where('fees.status', 'Paid')->whereNotNull('fees.paid_at')->whereDate('fees.paid_at', $d->toDateString())->selectRaw("COALESCE(SUM({$collectedSql}), 0) as total")->value('total');
            $trendSeries[] = ['label' => $d->format('d M'), 'value' => $amt];
        }

        $topDefaulters = $scopeFees(DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->whereNull('students.deleted_at')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid)))
            ->where('fees.status', 'Pending')
            ->selectRaw("students.id as student_id, students.name as student_name, students.admission, classes.name as class_name, MIN(fees.day) as earliest_due, SUM({$netPaySql}) as due_total, COUNT(fees.id) as due_count")
            ->groupBy('students.id', 'students.name', 'students.admission', 'classes.name')
            ->orderByDesc('due_total')
            ->limit(10)
            ->get();

        $classBreakdown = $scopeFees(DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->whereNull('students.deleted_at')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid)))
            ->selectRaw("COALESCE(classes.name, 'Unassigned') as class_name, SUM(CASE WHEN fees.status = 'Paid' THEN {$collectedSql} ELSE 0 END) as paid_total, SUM(CASE WHEN fees.status = 'Pending' THEN {$netPaySql} ELSE 0 END) as due_total")
            ->groupBy('classes.name')
            ->get();

        $recentTx = $scopeFees(DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->whereNull('students.deleted_at')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid)))
            ->where('fees.status', 'Paid')
            ->select('fees.*', 'students.name as student_name', 'students.admission')
            ->orderByDesc('fees.paid_at')
            ->orderByDesc('fees.id')
            ->limit(8)
            ->get();

        $classes = DB::table('classes')->when($sid, fn ($qr) => $qr->where('school_id', $sid))->orderBy('name')->get();
        $students = DB::table('students')
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->when($linkedIds !== null, fn ($qr) => empty($linkedIds) ? $qr->whereRaw('1 = 0') : $qr->whereIn('id', $linkedIds))
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        $dueFilter = $request->query('due_filter', 'all');
        $historyMonth = trim((string) $request->query('month', ''));
        $historyYear = $request->integer('year');
        $monthMap = [
            'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
            'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
            'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
        ];
        $historyMonthNum = $monthMap[strtolower($historyMonth)] ?? null;
        $studentsWithDueQuery = $scopeFees(DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->whereNull('students.deleted_at')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid)))
            ->where('fees.status', 'Pending')
            ->when($dueFilter === 'overdue', fn ($qr) => $qr->whereDate('fees.day', '<', $today))
            ->when($dueFilter === 'month', fn ($qr) => $qr->whereMonth('fees.day', now('Asia/Kolkata')->month)->whereYear('fees.day', now('Asia/Kolkata')->year))
            ->when($dueFilter === 'week', fn ($qr) => $qr->whereBetween('fees.day', [$today, now('Asia/Kolkata')->addDays(7)->toDateString()]))
            ->when($tab === 'due-history' && $historyMonthNum !== null, fn ($qr) => $qr->whereMonth('fees.day', $historyMonthNum))
            ->when($tab === 'due-history' && $historyYear > 0, fn ($qr) => $qr->whereYear('fees.day', $historyYear))
            ->when($classFilter > 0, fn ($qr) => $qr->where('students.class_id', $classFilter))
            ->when($q !== '', fn ($qr) => $qr->where(fn ($sub) => $sub->whereLike('students.name', "%{$q}%")->orWhereLike('students.admission', "%{$q}%")))
            ->selectRaw("students.id as student_id, students.name as student_name, students.admission, students.guardian, students.phone, classes.name as class_name, COUNT(fees.id) as fee_groups_count, MIN(fees.day) as min_due, MAX(fees.day) as max_due, SUM({$netPaySql}) as due_total, SUM(CASE WHEN DATE(fees.day) < ? THEN {$netPaySql} ELSE 0 END) as overdue_due, SUM(CASE WHEN DATE(fees.day) >= ? THEN {$netPaySql} ELSE 0 END) as current_due", [$today, $today])
            ->groupBy('students.id', 'students.name', 'students.admission', 'students.guardian', 'students.phone', 'classes.name')
            ->orderByDesc('due_total');
        $studentsWithDue = $studentsWithDueQuery->get();

        $dueStudentIds = $studentsWithDue->pluck('student_id')->all();
        $perStudentTotals = !empty($dueStudentIds)
            ? DB::table('fees')->whereIn('student_id', $dueStudentIds)
                ->selectRaw("student_id, SUM(amount) as total_amt, SUM(COALESCE(discount_amount, 0)) as discount_amt, SUM(CASE WHEN status = 'Paid' THEN {$collectedSql} ELSE 0 END) as paid_amt")
                ->groupBy('student_id')->get()->keyBy('student_id')
            : collect();
        foreach ($studentsWithDue as $st) {
            $t = $perStudentTotals->get($st->student_id);
            $st->total_amount = (float) ($t->total_amt ?? $st->due_total);
            $st->discount_amount = (float) ($t->discount_amt ?? 0);
            $st->paid_amount = (float) ($t->paid_amt ?? 0);
        }
        $dueDemandTotal = (float) $studentsWithDue->sum('total_amount');
        $dueDiscountTotal = (float) $studentsWithDue->sum('discount_amount');
        $duePaidSoFar = (float) $studentsWithDue->sum('paid_amount');
        $dueStillOutstanding = (float) $studentsWithDue->sum('due_total');

        $feeTypesSummary = $scopeFees(DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->whereNull('students.deleted_at')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid)))
            ->selectRaw("fees.name, COUNT(*) as item_count, SUM(fees.amount) as total_amount, SUM(COALESCE(fees.discount_amount, 0)) as discount_amount, SUM(CASE WHEN fees.status = 'Paid' THEN {$collectedSql} ELSE 0 END) as paid_amount, SUM(CASE WHEN fees.status = 'Pending' THEN {$netPaySql} ELSE 0 END) as due_amount")
            ->groupBy('fees.name')
            ->orderByDesc('total_amount')
            ->get();

        $lateFineRules = DB::table('late_fine_rules')->when($sid, fn ($qr) => $qr->where('school_id', $sid))->get();
        $auditLogs = DB::table('erp_activity')
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->where(fn ($qr) => $qr
                ->whereLike('event', '%Fee%')
                ->orWhereLike('event', '%fee%')
                ->orWhereLike('event', '%discount%')
                ->orWhereLike('event', '%Unassign%')
                ->orWhereLike('event', '%Revert%')
                ->orWhereLike('event', '%Collect%'))
            ->latest('id')
            ->limit(50)
            ->get();

        $orphanFeesQuery = DB::table('fees')
            ->leftJoin('students', 'students.id', '=', 'fees.student_id')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
            ->where(fn ($qr) => $qr->whereNull('students.id')->orWhereNotNull('students.deleted_at'));

        $auditSummary = [
            'paid_count' => (int) (clone $baseFees)->where('fees.status', 'Paid')->count(),
            'paid_total' => (float) ((clone $baseFees)->where('fees.status', 'Paid')->selectRaw("COALESCE(SUM({$collectedSql}), 0) as agg")->value('agg') ?? 0),
            'missing_paid_at_count' => (int) (clone $baseFees)->where('fees.status', 'Paid')->whereNull('fees.paid_at')->count(),
            'missing_paid_at_total' => (float) ((clone $baseFees)->where('fees.status', 'Paid')->whereNull('fees.paid_at')->selectRaw("COALESCE(SUM({$collectedSql}), 0) as agg")->value('agg') ?? 0),
            'reverted_count' => (int) (clone $baseFees)->whereNotNull('fees.reverted_at')->count(),
            'orphan_count' => (int) (clone $orphanFeesQuery)->count(),
            'orphan_total' => (float) ((clone $orphanFeesQuery)->selectRaw('COALESCE(SUM(fees.amount), 0) as agg')->value('agg') ?? 0),
            'events_count' => (int) $auditLogs->count(),
        ];

        $challanStats = [
            'pending' => (int) (clone $baseFees)->where('fees.status', 'Pending')->count(),
            'paid' => (int) (clone $baseFees)->where('fees.status', 'Paid')->count(),
            'overdue' => (int) (clone $baseFees)->where('fees.status', 'Pending')->whereDate('fees.day', '<', $today)->count(),
            'total' => (int) (clone $baseFees)->count(),
        ];

        $perPage = $request->integer('per_page', 20);
        if (!in_array($perPage, [10, 20, 25, 50, 100], true)) {
            $perPage = 20;
        }
        $allFeesBase = $scopeFees(DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->whereNull('students.deleted_at')
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid)))
            ->when($tab === 'due', fn ($qr) => $qr->where('fees.status', 'Pending'))
            ->when($request->filled('from'), fn ($qr) => $tab === 'transactions'
                ? $qr->whereRaw('DATE(COALESCE(fees.paid_at, fees.day)) >= ?', [$request->query('from')])
                : $qr->whereDate('fees.day', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($qr) => $tab === 'transactions'
                ? $qr->whereRaw('DATE(COALESCE(fees.paid_at, fees.day)) <= ?', [$request->query('to')])
                : $qr->whereDate('fees.day', '<=', $request->query('to')))
            ->when($request->filled('status_filter') && $request->query('status_filter') !== 'all', fn ($qr) => $qr->where('fees.status', $request->query('status_filter')))
            ->when($classFilter > 0, fn ($qr) => $qr->where('students.class_id', $classFilter))
            ->when($q !== '', fn ($qr) => $qr->where(fn ($sub) => $sub->whereLike('students.name', "%{$q}%")->orWhereLike('students.admission', "%{$q}%")->orWhereLike('fees.name', "%{$q}%")));

        $txStats = [
            'count' => (int) (clone $allFeesBase)->count(),
            'paid_count' => (int) (clone $allFeesBase)->where('fees.status', 'Paid')->count(),
            'pending_count' => (int) (clone $allFeesBase)->where('fees.status', 'Pending')->count(),
            'collected' => (float) ((clone $allFeesBase)->where('fees.status', 'Paid')->selectRaw("COALESCE(SUM({$collectedSql}), 0) as agg")->value('agg') ?? 0),
            'pending' => (float) ((clone $allFeesBase)->where('fees.status', 'Pending')->selectRaw("COALESCE(SUM({$netPaySql}), 0) as agg")->value('agg') ?? 0),
            'discounts' => (float) ((clone $allFeesBase)->selectRaw("COALESCE(SUM(COALESCE(fees.discount_amount, 0)), 0) as agg")->value('agg') ?? 0),
        ];

        $allFees = (clone $allFeesBase)
            ->select('fees.*', 'students.name as student_name', 'students.admission', 'students.phone', 'classes.name as class_name')
            ->orderByDesc('fees.id')
            ->paginate($perPage)
            ->withQueryString();

        $assignClassId = $classes->contains('id', $classFilter) ? $classFilter : ($classes->first()->id ?? null);
        $assignFeeStatus = $request->query('fee_status', 'all');
        $assignStudentsAll = $assignClassId
            ? DB::table('students')
                ->where('class_id', $assignClassId)
                ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
                ->whereNull('deleted_at')
                ->whereNotIn('status', ['Archived', 'Inactive'])
                ->when(in_array($tab, ['assign', 'carry-forward'], true) && $q !== '', fn ($qr) => $qr->where(fn ($sub) => $sub->whereLike('name', "%{$q}%")->orWhereLike('admission', "%{$q}%")))
                ->orderBy('name')
                ->get()
            : collect();
        $assignAllIds = $assignStudentsAll->pluck('id')->all();
        $assignStats = !empty($assignAllIds)
            ? DB::table('fees')->whereIn('student_id', $assignAllIds)
                ->selectRaw("student_id, COUNT(*) as items_count, SUM(amount) as billed, SUM(CASE WHEN status = 'Paid' THEN {$collectedSql} ELSE 0 END) as paid, SUM(CASE WHEN status = 'Pending' THEN {$netPaySql} ELSE 0 END) as due")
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
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->where(fn ($qr) => $qr->whereLike('event', '%Unassign%')->orWhereLike('event', '%Revert%'))
            ->latest('id')
            ->limit(25)
            ->get();

        $slipMonth = (string) $request->query('month', now('Asia/Kolkata')->format('F'));
        $slipYear = (int) $request->query('year', (int) now('Asia/Kolkata')->format('Y'));
        if ($slipYear < 2000 || $slipYear > 2100) {
            $slipYear = (int) now('Asia/Kolkata')->format('Y');
        }
        $slipBasis = (string) $request->query('basis', 'Full Outstanding (all unpaid)');
        try {
            $slipCutoffDate = \Illuminate\Support\Carbon::parse("1 {$slipMonth} {$slipYear}")->endOfMonth()->toDateString();
        } catch (\Throwable $e) {
            $slipMonth = now('Asia/Kolkata')->format('F');
            $slipCutoffDate = now('Asia/Kolkata')->endOfMonth()->toDateString();
        }

        $slipDueByClass = DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->whereNull('students.deleted_at')
            ->whereNotIn('students.status', ['Archived', 'Inactive'])
            ->when($sid, fn ($qr) => $qr->where('fees.school_id', $sid))
            ->where('fees.status', 'Pending')
            ->when($slipBasis === 'Till Selected Month', fn ($qr) => $qr->whereDate('fees.day', '<=', $slipCutoffDate))
            ->selectRaw("students.class_id, COUNT(DISTINCT fees.student_id) as due_students_count, COALESCE(SUM({$netPaySql}), 0) as due_amount")
            ->groupBy('students.class_id')
            ->get()
            ->keyBy('class_id');

        $classSlipGroups = DB::table('classes')
            ->leftJoin('students', function ($j) {
                $j->on('students.class_id', '=', 'classes.id')
                    ->whereNull('students.deleted_at')
                    ->whereNotIn('students.status', ['Archived', 'Inactive']);
            })
            ->when($sid, fn ($qr) => $qr->where('classes.school_id', $sid))
            ->selectRaw('classes.id, classes.name, COUNT(students.id) as student_count')
            ->groupBy('classes.id', 'classes.name')
            ->orderBy('classes.name')
            ->get()
            ->map(function ($cg) use ($slipDueByClass) {
                $d = $slipDueByClass->get($cg->id);
                $cg->due_students_count = (int) ($d->due_students_count ?? 0);
                $cg->due_amount = (float) ($d->due_amount ?? 0);
                return $cg;
            });

        $importBatches = DB::table('import_batches')
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->latest('id')->limit(10)->get();

        $selectedStudent = null;
        $studentFees = collect();
        if ($request->integer('student_id') > 0) {
            $selectedStudent = DB::table('students')
                ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
                ->whereNull('students.deleted_at')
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

        $feeDiscounts = DB::table('fee_discounts')
            ->when($sid, fn ($qr) => $qr->where('school_id', $sid))
            ->where('status', 'Active')
            ->orderBy('name')
            ->get();
        $discountIds = $feeDiscounts->pluck('id')->all();
        $discountUsage = !empty($discountIds)
            ? DB::table('fees')
                ->join('students', 'students.id', '=', 'fees.student_id')
                ->whereNull('students.deleted_at')
                ->whereIn('fees.discount_id', $discountIds)
                ->selectRaw('fees.discount_id, COUNT(*) as usage_count, COALESCE(SUM(fees.discount_amount), 0) as total_saved')
                ->groupBy('fees.discount_id')
                ->get()
                ->keyBy('discount_id')
            : collect();
        foreach ($feeDiscounts as $fd) {
            $u = $discountUsage->get($fd->id);
            $fd->usage_count = (int) ($u->usage_count ?? 0);
            $fd->total_saved = (float) ($u->total_saved ?? 0);
        }
        $selectedDiscountId = $request->integer('discount_id');

        return view('suite.fees-workspace', compact(
            'school', 'tab', 'totalAssigned', 'totalCollected', 'totalDue', 'defaultersCount', 'collectedToday', 'collectionPct',
            'trendSeries', 'topDefaulters', 'classBreakdown', 'recentTx', 'classes', 'students',
            'studentsWithDue', 'dueDemandTotal', 'dueDiscountTotal', 'duePaidSoFar', 'dueStillOutstanding',
            'feeTypesSummary', 'lateFineRules', 'auditLogs', 'auditSummary', 'allFees', 'challanStats', 'txStats', 'selectedStudent', 'studentFees',
            'assignClassId', 'assignFeeStatus', 'assignStudents', 'assignStats', 'assignStudentFees', 'assignUnassignLogs', 'classSlipGroups', 'slipMonth', 'slipYear', 'slipBasis', 'slipCutoffDate', 'importBatches',
            'feeDiscounts', 'selectedDiscountId'
        ));
    }

    public function feeDiscountStore(Request $request)
    {
        $sid = $this->activeSchoolId();
        $schoolId = $request->integer('school_id') ?: $sid;
        if (!$schoolId) {
            abort(403, 'Target school is required to create a fee discount.');
        }
        \App\Support\SchoolContext::enforce((int) $schoolId);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:40',
            'discount_type' => 'required|in:Fixed,Percentage',
            'value' => 'required|numeric|min:0.01',
        ]);

        if ($data['discount_type'] === 'Percentage' && (float) $data['value'] > 100) {
            return back()->withErrors(['value' => 'Percentage discount cannot exceed 100%.']);
        }

        $code = strtoupper(trim($data['code']));
        $duplicateCode = DB::table('fee_discounts')
            ->where('school_id', $schoolId)
            ->where('code', $code)
            ->where('status', 'Active')
            ->exists();
        if ($duplicateCode) {
            return back()->withErrors(['code' => "Discount code '{$code}' already exists for this school."]);
        }

        DB::table('fee_discounts')->insert([
            'school_id' => $schoolId,
            'name' => trim($data['name']),
            'code' => $code,
            'discount_type' => $data['discount_type'],
            'value' => round((float) $data['value'], 2),
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \App\Support\ActivityLog::record(
            "Created fee discount '{$data['name']}' ({$data['discount_type']}: {$data['value']})",
            (int) $schoolId
        );

        return redirect()->route('suite.fees.workspace', ['tab' => 'discounts'])
            ->with('status', "Fee discount '{$data['name']}' created.");
    }

    public function feeDiscountUpdate(Request $request, int $id)
    {
        $discount = DB::table('fee_discounts')->where('status', 'Active')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $discount->school_id);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:40',
            'discount_type' => 'required|in:Fixed,Percentage',
            'value' => 'required|numeric|min:0.01',
        ]);

        if ($data['discount_type'] === 'Percentage' && (float) $data['value'] > 100) {
            return back()->withErrors(['value' => 'Percentage discount cannot exceed 100%.']);
        }

        $code = strtoupper(trim($data['code']));
        $duplicateCode = DB::table('fee_discounts')
            ->where('school_id', $discount->school_id)
            ->where('code', $code)
            ->where('status', 'Active')
            ->where('id', '!=', $id)
            ->exists();
        if ($duplicateCode) {
            return back()->withErrors(['code' => "Discount code '{$code}' already exists for this school."]);
        }

        DB::table('fee_discounts')->where('id', $id)->update([
            'name' => trim($data['name']),
            'code' => $code,
            'discount_type' => $data['discount_type'],
            'value' => round((float) $data['value'], 2),
            'updated_at' => now(),
        ]);

        \App\Support\ActivityLog::record(
            "Updated fee discount '{$data['name']}' ({$data['discount_type']}: {$data['value']})",
            (int) $discount->school_id
        );

        return redirect()->route('suite.fees.workspace', ['tab' => 'discounts'])
            ->with('status', "Fee discount '{$data['name']}' updated.");
    }

    public function feeDiscountDelete(Request $request, int $id)
    {
        $discount = DB::table('fee_discounts')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $discount->school_id);

        $isUsed = DB::table('fees')->where('discount_id', $id)->exists();
        if ($isUsed) {
            DB::table('fee_discounts')->where('id', $id)->update([
                'status' => 'Inactive',
                'updated_at' => now(),
            ]);
            $msg = "Fee discount '{$discount->name}' deactivated (existing fee records preserved).";
        } else {
            DB::table('fee_discounts')->where('id', $id)->delete();
            $msg = "Fee discount '{$discount->name}' deleted.";
        }

        \App\Support\ActivityLog::record($msg, (int) $discount->school_id);

        return redirect()->route('suite.fees.workspace', ['tab' => 'discounts'])
            ->with('status', $msg);
    }

    public function feeDiscountApply(Request $request)
    {
        $data = $request->validate([
            'discount_id' => 'required|integer|exists:fee_discounts,id',
            'student_id' => 'required|integer|exists:students,id',
            'fee_ids' => 'nullable|array',
            'fee_ids.*' => 'integer|exists:fees,id',
        ]);

        $discount = DB::table('fee_discounts')->where('status', 'Active')->find($data['discount_id']) ?? abort(404);
        $student = DB::table('students')->whereNull('deleted_at')->find($data['student_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $discount->school_id);
        \App\Support\SchoolContext::enforce((int) $student->school_id);

        if ((int) $discount->school_id !== (int) $student->school_id) {
            abort(403, 'Discount rule and student must belong to the same school.');
        }

        if (!empty($data['fee_ids'])) {
            $requestedFees = DB::table('fees')->whereIn('id', $data['fee_ids'])->get();
            foreach ($requestedFees as $rf) {
                \App\Support\SchoolContext::enforce((int) $rf->school_id);
                if ((int) $rf->student_id !== (int) $student->id || (int) $rf->school_id !== (int) $student->school_id) {
                    abort(403, 'Selected fee item does not belong to this student or school.');
                }
            }
        }

        $applied = DB::transaction(function () use ($data, $discount, $student) {
            $pendingFees = DB::table('fees')
                ->where('student_id', $student->id)
                ->where('school_id', $student->school_id)
                ->where('status', 'Pending')
                ->when(!empty($data['fee_ids']), fn ($q) => $q->whereIn('id', $data['fee_ids']))
                ->get();

            $count = 0;
            foreach ($pendingFees as $fee) {
                $discAmt = \App\Support\FeeDiscountHelper::calculateDiscountAmount(
                    (float) $fee->amount,
                    (string) $discount->discount_type,
                    (float) $discount->value
                );
                $net = round(max(0.0, (float) $fee->amount - $discAmt), 2);
                DB::table('fees')->where('id', $fee->id)->update([
                    'discount_id' => $discount->id,
                    'discount_code' => $discount->code,
                    'discount_amount' => $discAmt,
                    'net_amount' => $net,
                    'updated_at' => now(),
                ]);
                $count++;
            }

            if ($count > 0) {
                \App\Support\ActivityLog::record(
                    "Applied discount '{$discount->code}' to {$count} pending fee item(s) for student #{$student->id}",
                    (int) $student->school_id
                );
            }

            return $count;
        });

        if ($applied === 0) {
            return back()->withErrors(['discount' => 'No pending fee items were eligible for this discount.']);
        }

        return redirect()->route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $student->id])
            ->with('status', "Applied discount '{$discount->code}' to {$applied} fee item(s).");
    }

    public function feesCollect(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'fee_ids' => 'required|array|min:1',
            'fee_ids.*' => 'integer|exists:fees,id',
            'discount_id' => 'nullable|integer|exists:fee_discounts,id',
        ]);

        $student = DB::table('students')->whereNull('deleted_at')->find($data['student_id']) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $student->school_id);

        $discount = null;
        if (!empty($data['discount_id'])) {
            $discount = DB::table('fee_discounts')->where('status', 'Active')->find($data['discount_id']) ?? abort(404);
            \App\Support\SchoolContext::enforce((int) $discount->school_id);
            if ((int) $discount->school_id !== (int) $student->school_id) {
                abort(403, 'Selected discount rule does not belong to this student school.');
            }
        }

        $requestedFees = DB::table('fees')->whereIn('id', $data['fee_ids'])->get();
        foreach ($requestedFees as $rf) {
            \App\Support\SchoolContext::enforce((int) $rf->school_id);
            if ((int) $rf->student_id !== (int) $student->id || (int) $rf->school_id !== (int) $student->school_id) {
                abort(403, 'Selected fee item does not belong to this student or school.');
            }
        }

        $result = DB::transaction(function () use ($data, $student, $discount) {
            $pendingFees = DB::table('fees')
                ->whereIn('id', $data['fee_ids'])
                ->where('student_id', $student->id)
                ->where('school_id', $student->school_id)
                ->where('status', 'Pending')
                ->get();

            $count = 0;
            $collectedTotal = 0.0;
            foreach ($pendingFees as $fee) {
                $discId = $fee->discount_id;
                $discCode = $fee->discount_code;
                $discAmt = (float) ($fee->discount_amount ?? 0);

                if ($discount) {
                    $discId = $discount->id;
                    $discCode = $discount->code;
                    $discAmt = \App\Support\FeeDiscountHelper::calculateDiscountAmount(
                        (float) $fee->amount,
                        (string) $discount->discount_type,
                        (float) $discount->value
                    );
                }

                $netPayable = round(max(0.0, (float) $fee->amount - $discAmt), 2);
                $updatedRow = DB::table('fees')
                    ->where('id', $fee->id)
                    ->where('status', 'Pending')
                    ->update([
                        'discount_id' => $discId,
                        'discount_code' => $discCode,
                        'discount_amount' => $discAmt,
                        'net_amount' => $netPayable,
                        'status' => 'Paid',
                        'paid_amount' => $netPayable,
                        'paid_at' => now(),
                        'reverted_at' => null,
                        'revert_reason' => null,
                        'updated_at' => now(),
                    ]);

                if ($updatedRow > 0) {
                    $count++;
                    $collectedTotal += $netPayable;
                }
            }

            if ($count > 0) {
                \App\Support\ActivityLog::record(
                    "Collected {$count} fee item(s) (₹" . number_format($collectedTotal, 2) . ") for student #{$student->id}",
                    (int) $student->school_id
                );
            }

            return ['count' => $count, 'total' => $collectedTotal];
        });

        if ($result['count'] === 0) {
            return back()->withErrors(['fees' => 'No pending fee items were eligible for collection.']);
        }

        return redirect()->route('suite.fees.workspace', ['tab' => 'collect', 'student_id' => $data['student_id']])
            ->with('status', "Collected {$result['count']} fee item(s) (₹" . number_format($result['total'], 2) . ") successfully.");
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
            'idempotency_key' => 'nullable|string|max:80',
        ]);

        $sid = \App\Support\SchoolContext::resolve();

        if (!empty($data['student_ids'])) {
            $requestedIds = array_values(array_unique(array_map('intval', $data['student_ids'])));
            $targetStudents = DB::table('students')->whereIn('id', $requestedIds)->get();
            if ($targetStudents->count() !== count($requestedIds)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'student_ids' => 'One or more selected students could not be found.',
                ]);
            }
            foreach ($targetStudents as $st) {
                \App\Support\SchoolContext::enforce((int) $st->school_id);
                if ($st->deleted_at !== null || in_array($st->status, ['Archived', 'Inactive'], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'student_ids' => "Cannot assign fees to archived or inactive student '{$st->name}'.",
                    ]);
                }
            }
            if ($targetStudents->pluck('school_id')->unique()->count() > 1) {
                abort(403, 'All selected students must belong to the same school.');
            }
        } elseif (!empty($data['student_id'])) {
            $st = DB::table('students')->where('id', $data['student_id'])->first();
            if (!$st) {
                throw \Illuminate\Validation\ValidationException::withMessages(['student_id' => 'Selected student not found.']);
            }
            \App\Support\SchoolContext::enforce((int) $st->school_id);
            if ($st->deleted_at !== null || in_array($st->status, ['Archived', 'Inactive'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'student_id' => "Cannot assign fees to archived or inactive student '{$st->name}'.",
                ]);
            }
            $targetStudents = collect([$st]);
        } elseif (!empty($data['class_id'])) {
            $cls = DB::table('classes')->find($data['class_id']);
            if (!$cls) {
                throw \Illuminate\Validation\ValidationException::withMessages(['class_id' => 'Selected class not found.']);
            }
            \App\Support\SchoolContext::enforce((int) $cls->school_id);
            $targetStudents = DB::table('students')
                ->where('class_id', $data['class_id'])
                ->where('school_id', $cls->school_id)
                ->whereNull('deleted_at')
                ->whereNotIn('status', ['Archived', 'Inactive'])
                ->get();
        } else {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'student_ids' => 'Select at least one active student or class.',
            ]);
        }

        if ($targetStudents->isEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'student_ids' => 'No active students found for fee assignment.',
            ]);
        }

        $schoolId = (int) $targetStudents->first()->school_id;
        if ($sid !== null && $schoolId !== $sid) {
            abort(403, 'You are not authorized to assign fees for this school.');
        }

        $sortedIds = $targetStudents->pluck('id')->map(fn ($v) => (int) $v)->sort()->values()->all();
        $batchKey = !empty($data['idempotency_key'])
            ? 'key:' . sha1($schoolId . '|' . trim((string) $data['idempotency_key']))
            : 'assign:' . sha1($schoolId . '|' . trim($data['name']) . '|' . $data['day'] . '|' . number_format((float) $data['amount'], 2, '.', '') . '|' . implode(',', $sortedIds));

        $outcome = DB::transaction(function () use ($data, $targetStudents, $schoolId, $batchKey) {
            $existingBatch = DB::table('fee_assignment_batches')->where('batch_key', $batchKey)->first();
            if ($existingBatch) {
                return ['retried' => true, 'count' => 0, 'batch_id' => $existingBatch->id];
            }

            $batchId = DB::table('fee_assignment_batches')->insertGetId([
                'school_id' => $schoolId,
                'batch_key' => $batchKey,
                'name' => $data['name'],
                'amount' => round((float) $data['amount'], 2),
                'due_date' => $data['day'],
                'assigned_count' => 0,
                'created_by' => Auth::user()->name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $count = 0;
            foreach ($targetStudents as $st) {
                $alreadyExists = DB::table('fees')
                    ->where('school_id', $schoolId)
                    ->where('student_id', $st->id)
                    ->where('name', $data['name'])
                    ->whereDate('day', $data['day'])
                    ->exists();
                if ($alreadyExists) {
                    continue;
                }

                DB::table('fees')->insert([
                    'school_id' => $st->school_id,
                    'assignment_batch_id' => $batchId,
                    'student_id' => $st->id,
                    'name' => $data['name'],
                    'amount' => round((float) $data['amount'], 2),
                    'net_amount' => round((float) $data['amount'], 2),
                    'day' => $data['day'],
                    'status' => 'Pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $count++;
            }

            if ($count === 0) {
                DB::table('fee_assignment_batches')->where('id', $batchId)->delete();
                return ['retried' => true, 'count' => 0, 'batch_id' => $batchId];
            }

            DB::table('fee_assignment_batches')->where('id', $batchId)->update([
                'assigned_count' => $count,
                'updated_at' => now(),
            ]);

            \App\Support\ActivityLog::record(
                "Assigned '{$data['name']}' (Batch #{$batchId}) to {$count} student(s)",
                $schoolId
            );

            return ['retried' => false, 'count' => $count, 'batch_id' => $batchId];
        });

        $redirectParams = !empty($data['student_id']) && empty($data['class_id'])
            ? ['tab' => 'collect', 'student_id' => $data['student_id']]
            : array_filter(['tab' => 'assign', 'class_id' => $data['class_id'] ?? null], fn ($v) => $v !== null);

        if ($outcome['retried']) {
            return redirect()->route('suite.fees.workspace', $redirectParams)
                ->with('status', "Fee assignment batch #{$outcome['batch_id']} already processed (retry-safe, 0 duplicates).");
        }

        return redirect()->route('suite.fees.workspace', $redirectParams)
            ->with('status', "Assigned '{$data['name']}' (₹" . number_format((float) $data['amount'], 2) . ") to {$outcome['count']} student(s).");
    }

    public function feesUnassign(Request $request)
    {
        $data = $request->validate([
            'name' => 'required_without_all:assignment_batch_id,fee_ids|nullable|string|max:150',
            'day' => 'nullable|date',
            'assignment_batch_id' => 'nullable|integer|exists:fee_assignment_batches,id',
            'fee_ids' => 'nullable|array|min:1',
            'fee_ids.*' => 'integer|exists:fees,id',
            'class_id' => 'nullable|integer|exists:classes,id',
            'student_ids' => 'required_without:fee_ids|nullable|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        $schoolId = null;
        $allowedStudentIds = [];

        if (!empty($data['student_ids'])) {
            $requestedIds = array_values(array_unique(array_map('intval', $data['student_ids'])));
            $students = DB::table('students')->whereIn('id', $requestedIds)->get();
            if ($students->count() !== count($requestedIds)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'student_ids' => 'One or more selected students could not be found.',
                ]);
            }
            foreach ($students as $st) {
                \App\Support\SchoolContext::enforce((int) $st->school_id);
                if ($st->deleted_at !== null || in_array($st->status, ['Archived', 'Inactive'], true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'student_ids' => "Cannot unassign fees for archived or inactive student '{$st->name}'.",
                    ]);
                }
            }
            if ($students->pluck('school_id')->unique()->count() > 1) {
                abort(403, 'All selected students must belong to the same school.');
            }
            $schoolId = (int) $students->first()->school_id;
            $allowedStudentIds = $requestedIds;
        }

        if (!empty($data['assignment_batch_id'])) {
            $batch = DB::table('fee_assignment_batches')->find($data['assignment_batch_id']) ?? abort(404);
            \App\Support\SchoolContext::enforce((int) $batch->school_id);
            if ($schoolId !== null && (int) $batch->school_id !== $schoolId) {
                abort(403, 'Selected batch does not belong to the target students school.');
            }
            $schoolId = (int) $batch->school_id;
        }

        if (!empty($data['fee_ids'])) {
            $feeRows = DB::table('fees')->whereIn('id', $data['fee_ids'])->get();
            if ($feeRows->count() !== count(array_unique($data['fee_ids']))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'fee_ids' => 'One or more selected fee items could not be found.',
                ]);
            }
            foreach ($feeRows as $fr) {
                \App\Support\SchoolContext::enforce((int) $fr->school_id);
                if ($schoolId !== null && (int) $fr->school_id !== $schoolId) {
                    abort(403, 'All selected fee items must belong to the same school.');
                }
                if (!empty($allowedStudentIds) && !in_array((int) $fr->student_id, $allowedStudentIds, true)) {
                    abort(403, 'Selected fee item does not belong to the selected student.');
                }
                $schoolId = (int) $fr->school_id;
            }
        }

        if ($schoolId === null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'student_ids' => 'Select at least one valid active student or fee item to unassign.',
            ]);
        }

        $result = DB::transaction(function () use ($data, $schoolId, $allowedStudentIds) {
            $scopeQuery = DB::table('fees')
                ->where('school_id', $schoolId)
                ->when(!empty($allowedStudentIds), fn ($q) => $q->whereIn('student_id', $allowedStudentIds))
                ->when(!empty($data['fee_ids']), fn ($q) => $q->whereIn('id', $data['fee_ids']))
                ->when(!empty($data['assignment_batch_id']), fn ($q) => $q->where('assignment_batch_id', $data['assignment_batch_id']))
                ->when(empty($data['fee_ids']) && empty($data['assignment_batch_id']) && !empty($data['name']), fn ($q) => $q->where('name', $data['name']))
                ->when(!empty($data['day']), fn ($q) => $q->whereDate('day', $data['day']));

            $skippedPaid = (clone $scopeQuery)->where('status', 'Paid')->count();
            $removed = (clone $scopeQuery)->where('status', 'Pending')->delete();

            if ($removed > 0 || $skippedPaid > 0) {
                $label = !empty($data['assignment_batch_id'])
                    ? "Batch #{$data['assignment_batch_id']}"
                    : ($data['name'] ?? 'Selected fee item(s)');
                \App\Support\ActivityLog::record(
                    "Unassigned '{$label}' from {$removed} pending item(s)" . ($skippedPaid > 0 ? " ({$skippedPaid} paid skipped)" : ''),
                    $schoolId
                );
            }

            return ['removed' => $removed, 'skippedPaid' => $skippedPaid];
        });

        $label = $data['name'] ?? (!empty($data['assignment_batch_id']) ? "Batch #{$data['assignment_batch_id']}" : 'Selected fees');
        $msg = "Unassigned '{$label}' ({$result['removed']} pending item(s) removed).";
        if ($result['skippedPaid'] > 0) {
            $msg .= " {$result['skippedPaid']} already-paid item(s) were protected.";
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
            'class_id' => 'nullable|integer|exists:classes,id',
            'idempotency_key' => 'nullable|string|max:80',
            'amounts' => 'required|array',
            'amounts.*' => 'nullable|numeric|min:0',
        ]);

        $entries = [];
        foreach ($data['amounts'] as $studentId => $amt) {
            $val = round((float) $amt, 2);
            if ($val > 0) {
                $entries[(int) $studentId] = $val;
            }
        }

        if (empty($entries)) {
            return redirect()->route('suite.fees.workspace', [
                'tab' => 'carry-forward',
                'class_id' => $data['class_id'] ?? null,
                'fee_group' => $data['name'],
            ])->with('error', 'Enter a positive amount for at least one active student.');
        }

        $students = DB::table('students')
            ->whereIn('id', array_keys($entries))
            ->get()
            ->keyBy('id');

        if ($students->count() !== count($entries)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'amounts' => 'One or more selected students could not be found.',
            ]);
        }

        foreach ($students as $st) {
            \App\Support\SchoolContext::enforce((int) $st->school_id);
            if ($st->deleted_at !== null || in_array($st->status, ['Archived', 'Inactive'], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amounts' => "Cannot carry forward fees for archived or inactive student '{$st->name}'.",
                ]);
            }
        }

        if ($students->pluck('school_id')->unique()->count() > 1) {
            abort(403, 'All carry-forward entries must belong to the same school.');
        }

        $schoolId = (int) $students->first()->school_id;
        $batchKey = !empty($data['idempotency_key'])
            ? 'cf:' . sha1($schoolId . '|' . trim((string) $data['idempotency_key']))
            : 'cf:' . sha1($schoolId . '|' . trim($data['name']) . '|' . $data['day'] . '|' . json_encode($entries));

        $outcome = DB::transaction(function () use ($data, $entries, $students, $schoolId, $batchKey) {
            $existingBatch = DB::table('fee_assignment_batches')->where('batch_key', $batchKey)->first();
            if ($existingBatch) {
                return ['retried' => true, 'count' => 0, 'batch_id' => $existingBatch->id];
            }

            $batchId = DB::table('fee_assignment_batches')->insertGetId([
                'school_id' => $schoolId,
                'batch_key' => $batchKey,
                'name' => $data['name'],
                'amount' => round((float) array_sum($entries), 2),
                'due_date' => $data['day'],
                'assigned_count' => count($entries),
                'created_by' => Auth::user()->name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($entries as $studentId => $val) {
                $st = $students->get($studentId);
                DB::table('fees')->insert([
                    'school_id' => $st->school_id,
                    'assignment_batch_id' => $batchId,
                    'student_id' => $st->id,
                    'name' => $data['name'],
                    'amount' => $val,
                    'net_amount' => $val,
                    'day' => $data['day'],
                    'status' => 'Pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            \App\Support\ActivityLog::record(
                "Bulk fee entry '{$data['name']}' (Batch #{$batchId}) saved for " . count($entries) . " student(s)",
                $schoolId
            );

            return ['retried' => false, 'count' => count($entries), 'batch_id' => $batchId];
        });

        $msg = $outcome['retried']
            ? "Carry-forward batch #{$outcome['batch_id']} already processed (retry-safe, 0 duplicates)."
            : "Saved bulk fee '{$data['name']}' for {$outcome['count']} student(s).";

        return redirect()->route('suite.fees.workspace', [
            'tab' => 'carry-forward',
            'class_id' => $data['class_id'] ?? null,
            'fee_group' => $data['name'],
        ])->with('status', $msg);
    }

    // ─── STUDENT PROFILE ──────────────────────────────────────────────────────
    public function studentProfile(Request $request, int $id)
    {
        $user = Auth::user();
        $linkedIds = $user?->linkedStudentIds();
        if ($linkedIds !== null && !in_array($id, $linkedIds, true)) {
            abort(403, 'You can only view your own student profile.');
        }
        $student = DB::table('students')
            ->leftJoin('classes', 'classes.id', '=', 'students.class_id')
            ->leftJoin('schools', 'schools.id', '=', 'students.school_id')
            ->where('students.id', $id)
            ->whereNull('students.deleted_at')
            ->select('students.*', 'classes.name as class_name', 'schools.name as school_name')
            ->first() ?? abort(404);

        \App\Support\SchoolContext::enforce((int) $student->school_id, $user, 'You cannot view a student profile from another school.');

        $canFees = $user && $user->hasPermission('module.fees');
        $canResults = $user && $user->hasPermission('module.results');
        $canAttendance = $user && $user->hasPermission('module.attendance');
        $canHealth = $user && $user->hasPermission('module.health_records');
        $canLibrary = $user && $user->hasPermission('module.library');
        $canHostel = $user && $user->hasPermission('module.hostels');

        $tabPermissions = [
            'profile' => true,
            'fees' => $canFees,
            'exams' => $canResults,
            'attendance' => $canAttendance,
            'health' => $canHealth,
            'library' => $canLibrary,
            'hostel' => $canHostel,
        ];

        $tab = (string) $request->query('tab', 'profile');
        if (!array_key_exists($tab, $tabPermissions)) {
            abort(404);
        }
        if (!$tabPermissions[$tab]) {
            abort(403, 'You do not have permission to view this student profile tab.');
        }

        $fees = $canFees
            ? DB::table('fees')->where('student_id', $id)->orderByDesc('day')->get()
            : collect();
        $totalFees = $canFees ? (float) $fees->sum('amount') : 0.0;
        $paidFees = $canFees ? (float) $fees->where('status', 'Paid')->sum('amount') : 0.0;
        $dueFees = $canFees ? (float) $fees->where('status', 'Pending')->sum('amount') : 0.0;
        $paidPct = ($canFees && $totalFees > 0) ? round(($paidFees / $totalFees) * 100) : 0;

        $results = $canResults
            ? DB::table('results')
                ->join('exams', 'exams.id', '=', 'results.exam_id')
                ->where('results.student_id', $id)
                ->select('results.*', 'exams.name as exam_name', 'exams.maximum', 'exams.day')
                ->orderByDesc('exams.day')
                ->get()
            : collect();

        $avgPct = ($canResults && $results->isNotEmpty())
            ? round($results->avg(fn ($r) => $r->maximum > 0 ? ($r->marks / $r->maximum) * 100 : 0), 1)
            : 0;

        $attendance = $canAttendance
            ? DB::table('attendance')->where('student_id', $id)->orderByDesc('day')->limit(30)->get()
            : collect();
        $attSummary = $canAttendance
            ? [
                'present' => DB::table('attendance')->where('student_id', $id)->where('status', 'Present')->count(),
                'absent' => DB::table('attendance')->where('student_id', $id)->where('status', 'Absent')->count(),
                'late' => DB::table('attendance')->where('student_id', $id)->where('status', 'Late')->count(),
            ]
            : ['present' => 0, 'absent' => 0, 'late' => 0];

        $healthRecords = $canHealth
            ? DB::table('health_records')->where('student_id', $id)->latest('id')->get()
            : collect();
        $libraryIssues = $canLibrary
            ? DB::table('library_issues')
                ->join('library', 'library.id', '=', 'library_issues.library_id')
                ->where('library_issues.student_id', $id)
                ->select('library_issues.*', 'library.name as book_name', 'library.author')
                ->latest('library_issues.id')
                ->get()
            : collect();
        $hostelAllocations = $canHostel
            ? DB::table('hostel_allocations')
                ->join('hostels', 'hostels.id', '=', 'hostel_allocations.hostel_id')
                ->where('hostel_allocations.student_id', $id)
                ->select('hostel_allocations.*', 'hostels.name as hostel_name')
                ->latest('hostel_allocations.id')
                ->get()
            : collect();

        return view('suite.student-profile', compact(
            'student', 'tab', 'fees', 'totalFees', 'paidFees', 'dueFees', 'paidPct',
            'results', 'avgPct', 'attendance', 'attSummary', 'healthRecords', 'libraryIssues', 'hostelAllocations',
            'canFees', 'canResults', 'canAttendance', 'canHealth', 'canLibrary', 'canHostel', 'tabPermissions'
        ));
    }
}
