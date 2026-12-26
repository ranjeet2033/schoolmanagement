<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PlatformController extends Controller
{
    private function activity(string $event, ?int $schoolId = null): void
    {
        \App\Support\ActivityLog::record($event, $schoolId);
    }

    public function dashboard()
    {
        $user = Auth::user();
        $impersonatingId = session('impersonating_school_id');
        if ($impersonatingId || ($user && \App\Support\SchoolContext::userScope($user) === 'school')) {
            return $this->schoolDashboard(\App\Support\SchoolContext::resolve($user, true));
        }

        $schoolsCount = DB::table('schools')->count();
        $activeSubs = DB::table('schools')->where('status', 'Active')->count();
        $inactiveSubs = $schoolsCount - $activeSubs;

        $collectedExpr = \App\Support\InvoiceBilling::collectedSql('invoices');
        $monthRevenue = (float) DB::table('invoices')
            ->whereIn('status', ['Paid', 'Partial'])
            ->whereNotNull('paid_at')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->selectRaw("COALESCE(SUM({$collectedExpr}), 0) as total")
            ->value('total');

        $lifetimeRevenue = (float) DB::table('invoices')
            ->whereIn('status', ['Paid', 'Partial'])
            ->selectRaw("COALESCE(SUM({$collectedExpr}), 0) as total")
            ->value('total');
        $pendingOrdersCount = DB::table('invoices')->whereIn('status', ['Pending', 'Partial'])->count();
        $onlineUsers = max(1, DB::table('sessions')->where('last_activity', '>=', now()->subMinutes(15)->timestamp)->count());

        $studentsCount = DB::table('students')->count();
        $staffCount = DB::table('staff')->count();
        $usersCount = DB::table('users')->count() + $studentsCount + $staffCount;

        $activity = DB::table('erp_activity')->latest('id')->limit(9)->get();

        $pendingOrders = DB::table('invoices')
            ->join('schools', 'schools.id', '=', 'invoices.school_id')
            ->leftJoin('plans', 'plans.id', '=', 'invoices.plan_id')
            ->where('invoices.status', 'Pending')
            ->orderByDesc('invoices.id')
            ->limit(6)
            ->get(['invoices.*', 'schools.name as school_name', 'plans.name as plan_name']);

        $largestSchools = DB::table('schools')
            ->leftJoin('students', 'students.school_id', '=', 'schools.id')
            ->select('schools.id', 'schools.name', 'schools.email', DB::raw('COUNT(students.id) as user_count'))
            ->groupBy('schools.id', 'schools.name', 'schools.email')
            ->orderByDesc('user_count')
            ->limit(6)
            ->get();

        $newRegistrations = DB::table('schools')->latest('id')->limit(6)->get();

        $expiringSoon = DB::table('schools')
            ->whereNotNull('subscription_ends_at')
            ->where('subscription_ends_at', '>=', now()->toDateString())
            ->orderBy('subscription_ends_at')
            ->limit(6)
            ->get();

        // 6-month revenue series
        $revenueSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $sum = (float) DB::table('invoices')
                ->whereIn('status', ['Paid', 'Partial'])
                ->whereNotNull('paid_at')
                ->whereMonth('paid_at', $month->month)
                ->whereYear('paid_at', $month->year)
                ->selectRaw("COALESCE(SUM({$collectedExpr}), 0) as total")
                ->value('total');
            $revenueSeries[] = ['label' => $month->format('M'), 'value' => $sum];
        }

        // Hub tools
        $hubTools = [
            ['Schools', 'school', 'cyan', 'Schools', route('platform.schools'), 'platform.schools'],
            ['Add School', 'plus', 'blue', 'Schools', route('platform.schools', ['new' => 1]), 'platform.schools'],
            ['Team', 'users', 'violet', 'Admin', route('platform.team'), 'platform.team'],
            ['Support Desk', 'support', 'rose', 'Admin', route('platform.tickets'), 'platform.tickets'],
            ['Plans', 'package', 'blue', 'Billing', route('platform.plans'), 'platform.plans'],
            ['Plan Add-ons', 'puzzle', 'amber', 'Billing', route('platform.addons'), 'platform.addons'],
            ['Billing', 'wallet', 'green', 'Billing', route('platform.billing'), 'platform.billing'],
            ['Comms Wallet', 'mail', 'teal', 'Billing', route('platform.comms'), 'platform.comms'],
            ['Templates', 'file', 'violet', 'Content', route('platform.templates'), 'platform.templates'],
            ['Reports', 'chart', 'cyan', 'Admin', route('reports'), 'reports.view'],
            ['Settings Hub', 'settings', 'green', 'Server', route('platform.settings'), 'platform.settings'],
            ['API Docs', 'code', 'rose', 'Server', route('platform.api-docs'), 'platform.api-docs'],
            ['Classes', 'layers', 'violet', 'Schools', route('erp.index', 'classes'), 'module.classes'],
            ['Students', 'users', 'blue', 'Schools', route('erp.index', 'students'), 'module.students'],
            ['Staff', 'badge', 'teal', 'Schools', route('erp.index', 'staff'), 'module.staff'],
            ['Attendance', 'check', 'green', 'Schools', route('erp.index', 'attendance'), 'module.attendance'],
            ['Exams', 'file', 'amber', 'Schools', route('erp.index', 'exams'), 'module.exams'],
            ['Fees', 'wallet', 'green', 'Billing', route('erp.index', 'fees'), 'module.fees'],
            ['Library', 'book', 'teal', 'Content', route('erp.index', 'library'), 'module.library'],
            ['Transport', 'bus', 'amber', 'Schools', route('erp.index', 'transport'), 'module.transport'],
            ['Notices', 'bell', 'rose', 'Content', route('erp.index', 'notices'), 'module.notices'],
            ['My Profile', 'user', 'violet', 'Admin', route('platform.profile'), null],
        ];
        $hubTools = array_filter($hubTools, fn (array $tool) => $tool[5] === null || $user->hasPermission($tool[5]));

        // Recent Laravel log errors
        $logErrors = [];
        $logFile = storage_path('logs/laravel.log');
        if ($user->hasPermission('platform.settings') && is_file($logFile)) {
            $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach (array_reverse($lines) as $line) {
                if (str_contains($line, '.ERROR:')) {
                    $logErrors[] = mb_substr($line, 0, 160);
                    if (count($logErrors) >= 3) break;
                }
            }
        }

        return view('erp.dashboard', compact(
            'schoolsCount', 'activeSubs', 'inactiveSubs', 'monthRevenue', 'lifetimeRevenue',
            'pendingOrdersCount', 'onlineUsers', 'studentsCount', 'staffCount', 'usersCount',
            'activity', 'pendingOrders', 'largestSchools', 'newRegistrations', 'expiringSoon',
            'revenueSeries', 'hubTools', 'logErrors'
        ));
    }

    private function schoolDashboard(?int $schoolId)
    {
        $school = $schoolId
            ? DB::table('schools')->find($schoolId)
            : DB::table('schools')->orderBy('id')->first();
        $sid = $school?->id;
        $user = Auth::user();

        $studentsCount = $sid ? DB::table('students')->where('school_id', $sid)->whereNull('deleted_at')->count() : 0;
        $staffCount = $sid ? DB::table('staff')->where('school_id', $sid)->count() : 0;

        $schoolTz = ($school && isset($school->timezone) && in_array($school->timezone, timezone_identifiers_list(), true))
            ? $school->timezone
            : 'Asia/Kolkata';
        $schoolNow = now($schoolTz);
        $today = $schoolNow->toDateString();
        $attPresent = $sid ? DB::table('attendance')->where('school_id', $sid)->where('day', $today)->where('status', 'Present')->count() : 0;
        $attTotal = $sid ? DB::table('attendance')->where('school_id', $sid)->where('day', $today)->count() : 0;

        $linkedIds = $user?->linkedStudentIds();
        $scopeSchoolFees = fn ($q) => $linkedIds === null
            ? $q
            : (empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds));
        $collectedFees = $sid ? (float) $scopeSchoolFees(DB::table('fees')->where('school_id', $sid))->where('status', 'Paid')->sum('amount') : 0.0;
        $dueFees = $sid ? (float) $scopeSchoolFees(DB::table('fees')->where('school_id', $sid))->where('status', 'Pending')->sum('amount') : 0.0;
        $incomeTotal = $sid ? (float) DB::table('accounts_ledger')->where('school_id', $sid)->where('entry_type', 'Income')->sum('amount') : 0.0;
        if ($incomeTotal <= 0) {
            $incomeTotal = $collectedFees;
        }

        $leavesCount = $sid ? DB::table('ptm_meetings')->where('school_id', $sid)->count() : 0;
        $planLimit = $school?->plan_id ? (int) (DB::table('plans')->where('id', $school->plan_id)->value('student_limit') ?? 500) : 500;
        $capacityPct = $planLimit > 0 ? min(100, (int) round(($studentsCount / $planLimit) * 100)) : 0;

        // 15-day financial performance series
        $financialSeries = [];
        for ($i = 14; $i >= 0; $i--) {
            $d = $schoolNow->copy()->subDays($i);
            $dayStr = $d->toDateString();
            $amt = $sid ? (float) DB::table('fees')->where('school_id', $sid)->where('status', 'Paid')->whereDate('day', $dayStr)->sum('amount') : 0.0;
            $financialSeries[] = ['label' => $d->format('M d'), 'value' => $amt];
        }

        $liveProtocol = $sid
            ? DB::table('erp_activity')->where('school_id', $sid)->latest('id')->limit(8)->get()
            : collect();

        $upcomingEvents = $sid
            ? DB::table('exams')
                ->where('school_id', $sid)
                ->whereDate('day', '>=', $today)
                ->orderBy('day')
                ->orderBy('id')
                ->limit(4)
                ->get(['name', 'day'])
            : collect();

        $dobColumn = collect(['dob', 'date_of_birth', 'birth_date'])
            ->first(fn (string $col) => \Illuminate\Support\Facades\Schema::hasColumn('students', $col));
        $dobAvailable = false;
        $birthdays = collect();
        if ($sid && $dobColumn) {
            $studentsWithDob = DB::table('students')
                ->where('school_id', $sid)
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedIds))
                ->whereNull('deleted_at')
                ->whereNotNull($dobColumn)
                ->get(['name', 'admission', $dobColumn]);

            $dobAvailable = $studentsWithDob->isNotEmpty();
            if ($dobAvailable) {
                $weekOffsets = [];
                for ($i = 0; $i < 7; $i++) {
                    $weekOffsets[$schoolNow->copy()->addDays($i)->format('m-d')] = $i;
                }

                $birthdays = $studentsWithDob
                    ->map(function ($row) use ($dobColumn, $weekOffsets) {
                        $raw = trim((string) ($row->{$dobColumn} ?? ''));
                        if ($raw === '') {
                            return null;
                        }
                        try {
                            $md = \Illuminate\Support\Carbon::parse($raw)->format('m-d');
                        } catch (\Throwable) {
                            return null;
                        }
                        if (!array_key_exists($md, $weekOffsets)) {
                            return null;
                        }
                        $row->_offset = $weekOffsets[$md];
                        return $row;
                    })
                    ->filter()
                    ->sortBy('_offset')
                    ->take(4)
                    ->values();
            }
        }

        $officialNotices = $sid
            ? DB::table('notices')->where('school_id', $sid)->latest('id')->limit(5)->get()
            : collect();

        $isTeacher = $user && $user->isTeacher() && !session('impersonating_school_id');
        $teacherData = [];
        if ($isTeacher && $sid) {
            $cleanUserName = trim((string) preg_replace('/\s*\(Teacher\)\s*$/i', '', (string) $user->name));
            $teacherStaff = DB::table('staff')
                ->where('school_id', $sid)
                ->where(function ($q) use ($user, $cleanUserName) {
                    $q->where('email', $user->email)
                        ->orWhere('name', $user->name);
                    if ($cleanUserName !== '') {
                        $q->orWhere('name', $cleanUserName);
                    }
                })
                ->first();
            $teacherStaffId = $teacherStaff?->id;
            $todayDayName = $schoolNow->format('l');

            $teacherData = [
                'staffId' => $teacherStaffId,
                'todayDayName' => $todayDayName,
                'classesCount' => DB::table('classes')->where('school_id', $sid)->count(),
                'homeworkActiveCount' => DB::table('homework')->where('school_id', $sid)->whereIn('status', ['Assigned', 'Submitted'])->count(),
                'pendingEvaluationsCount' => DB::table('osm_evaluations')->where('school_id', $sid)->where('status', 'Pending')->count(),
                'upcomingPtmCount' => DB::table('ptm_meetings')
                    ->where('school_id', $sid)
                    ->when($teacherStaffId, fn ($q) => $q->where('staff_id', $teacherStaffId))
                    ->where('status', 'Scheduled')
                    ->whereDate('meeting_date', '>=', $today)
                    ->count(),
                'unreadChatCount' => DB::table('chat_messages')->where('school_id', $sid)->where('is_read', false)->count(),
                'todaySchedule' => DB::table('timetable')
                    ->leftJoin('classes', 'classes.id', '=', 'timetable.class_id')
                    ->leftJoin('staff', 'staff.id', '=', 'timetable.staff_id')
                    ->where('timetable.school_id', $sid)
                    ->where('timetable.day', $todayDayName)
                    ->when($teacherStaffId, fn ($q) => $q->where('timetable.staff_id', $teacherStaffId))
                    ->orderBy('timetable.starts')
                    ->limit(6)
                    ->get(['timetable.*', 'classes.name as class_name', 'staff.name as teacher_name']),
                'recentHomework' => DB::table('homework')
                    ->leftJoin('classes', 'classes.id', '=', 'homework.class_id')
                    ->where('homework.school_id', $sid)
                    ->orderByRaw("CASE WHEN homework.status = 'Assigned' THEN 0 WHEN homework.status = 'Submitted' THEN 1 ELSE 2 END")
                    ->orderBy('homework.due_date')
                    ->limit(5)
                    ->get(['homework.*', 'classes.name as class_name']),
                'upcomingLessonPlans' => DB::table('lesson_plans')
                    ->leftJoin('classes', 'classes.id', '=', 'lesson_plans.class_id')
                    ->where('lesson_plans.school_id', $sid)
                    ->when($teacherStaffId, fn ($q) => $q->where('lesson_plans.staff_id', $teacherStaffId))
                    ->whereIn('lesson_plans.status', ['Planned', 'In Progress'])
                    ->orderBy('lesson_plans.plan_date')
                    ->limit(4)
                    ->get(['lesson_plans.*', 'classes.name as class_name']),
                'upcomingLiveClasses' => DB::table('live_classes')
                    ->leftJoin('classes', 'classes.id', '=', 'live_classes.class_id')
                    ->where('live_classes.school_id', $sid)
                    ->when($teacherStaffId, fn ($q) => $q->where('live_classes.staff_id', $teacherStaffId))
                    ->whereIn('live_classes.status', ['Scheduled', 'Live'])
                    ->whereDate('live_classes.class_date', '>=', $today)
                    ->orderBy('live_classes.class_date')
                    ->orderBy('live_classes.starts_at')
                    ->limit(4)
                    ->get(['live_classes.*', 'classes.name as class_name']),
            ];
        }

        $allQuickActions = [
            ['Collect Fees', 'wallet', '#1e293b', 'module.fees', route('suite.fees.workspace', ['tab' => 'collect']), true],
            ['Student Admission', 'plus', '#d96b6b', 'module.students', route('erp.index', ['module' => 'students', 'new' => 1]), true],
            ['Student Attendance', 'check', '#0d9488', 'module.attendance', route('erp.index', 'attendance')],
            ['QR & Biometric', 'activity', '#0284c7', 'module.attendance', route('suite.smart-attendance')],
            ['Homework', 'book', '#f59e0b', 'module.homework', route('erp.index', 'homework')],
            ['Lesson Planner', 'calendar', '#0f766e', 'module.lesson_plans', route('erp.index', 'lesson_plans')],
            ['Timetable', 'calendar', '#2563eb', 'module.timetable', route('erp.index', 'timetable')],
            ['Study Center', 'file', '#7c3aed', 'module.study_materials', route('erp.index', 'study_materials')],
            ['Exams & Results', 'file', '#1e293b', 'module.exams', route('erp.index', 'exams')],
            ['Online Exams (CBT)', 'check', '#4f46e5', 'module.online_exams', route('erp.index', 'online_exams')],
            ['Online Courses', 'book', '#0284c7', 'module.online_courses', route('erp.index', 'online_courses')],
            ['Live Classes', 'globe', '#e11d48', 'module.live_classes', route('erp.index', 'live_classes')],
            ['Digital Evaluation', 'file', '#d97706', 'module.osm_evaluations', route('erp.index', 'osm_evaluations')],
            ['Holistic Progress', 'badge', '#6d28d9', 'module.results', route('suite.hpc')],
            ['PTM Meetings', 'users', '#15803d', 'module.ptm_meetings', route('erp.index', 'ptm_meetings')],
            ['Student Chat', 'mail', '#0891b2', 'module.chat_messages', route('erp.index', 'chat_messages')],
            ['Student List', 'users', '#0f766e', 'module.students', route('erp.index', 'students')],
            ['Classes', 'school', '#4c1d95', 'module.classes', route('erp.index', 'classes')],
            ['Staff Directory', 'user', '#7f1d1d', 'module.staff', route('erp.index', 'staff')],
            ['Notices', 'bell', '#e11d48', 'module.notices', route('erp.index', 'notices')],
            ['Library Issues', 'book', '#0f766e', 'module.library', route('suite.library-issues')],
            ['Transport Boarding', 'bus', '#d96b6b', 'module.transport', route('suite.transport-boarding')],
            ['Hostel Beds', 'school', '#4c1d95', 'module.hostels', route('suite.hostel-allocations')],
            ['Canteen POS', 'wallet', '#f59e0b', 'module.canteen_wallets', route('suite.canteen-pos'), true],
            ['Certificates', 'badge', '#7f1d1d', 'module.results', route('suite.certificates')],
            ['ID Cards', 'user', '#0f766e', 'module.students', route('suite.id-cards')],
            ['Lead Management', 'users', '#1e293b', 'module.leads', route('erp.index', 'leads')],
            ['Front Office', 'grid', '#7f1d1d', 'module.front_office', route('erp.index', 'front_office')],
            ['Accounts & Finance', 'chart', '#0d9488', 'module.accounts_ledger', route('erp.index', 'accounts_ledger')],
            ['360° Reports', 'chart', '#4c1d95', 'reports.view', route('suite.reports-360')],
            ['School Website', 'globe', '#1e293b', 'module.school_pages', $school?->subdomain ? route('public.website', $school->subdomain) : route('erp.index', 'school_pages')],
        ];

        $quickActions = array_values(array_filter(
            $allQuickActions,
            fn ($item) => $user->hasPermission($item[3]) && (empty($item[5]) || $user->hasPermission('records.write'))
        ));

        return view('erp.school-dashboard', compact(
            'school', 'schoolTz', 'isTeacher', 'teacherData', 'studentsCount', 'staffCount', 'attPresent', 'attTotal',
            'collectedFees', 'dueFees', 'incomeTotal', 'leavesCount', 'capacityPct',
            'financialSeries', 'liveProtocol', 'upcomingEvents', 'birthdays', 'dobAvailable', 'officialNotices', 'quickActions'
        ));
    }

    // ─── MY PROFILE ─────────────────────────────────────────────────────────────
    public function profile()
    {
        return view('platform.profile', ['user' => Auth::user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $user->update($data);
        $this->activity('Updated account profile');
        return back()->with('status', 'Account information updated.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        Auth::user()->update(['password' => Hash::make($request->password)]);
        $this->activity('Changed account password');
        return back()->with('status', 'Password updated successfully.');
    }

    // ─── MANAGE SCHOOLS ─────────────────────────────────────────────────────────
    public function schools(Request $request)
    {
        $statusTab = $request->query('tab', 'all');
        $q = trim((string) $request->query('q', ''));
        $planFilter = $request->integer('plan');
        $sort = $request->query('sort', 'latest');

        $counts = [
            'all' => DB::table('schools')->count(),
            'active' => DB::table('schools')->where('status', 'Active')->count(),
            'inactive' => DB::table('schools')->where('status', 'Inactive')->count(),
            'suspended' => DB::table('schools')->where('status', 'Suspended')->count(),
            'expiring' => DB::table('schools')
                ->whereNotNull('subscription_ends_at')
                ->whereBetween('subscription_ends_at', [now()->toDateString(), now()->addDays(30)->toDateString()])
                ->count(),
        ];

        $query = DB::table('schools')
            ->leftJoin('plans', 'plans.id', '=', 'schools.plan_id')
            ->select('schools.*', 'plans.name as plan_name', 'plans.badge_color as plan_color');

        if ($statusTab === 'active') $query->where('schools.status', 'Active');
        elseif ($statusTab === 'inactive') $query->where('schools.status', 'Inactive');
        elseif ($statusTab === 'suspended') $query->where('schools.status', 'Suspended');
        elseif ($statusTab === 'expiring') {
            $query->whereNotNull('schools.subscription_ends_at')
                ->whereBetween('schools.subscription_ends_at', [now()->toDateString(), now()->addDays(30)->toDateString()]);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->whereLike('schools.name', "%{$q}%")
                    ->orWhereLike('schools.email', "%{$q}%")
                    ->orWhereLike('schools.city', "%{$q}%");
            });
        }

        if ($planFilter > 0) {
            $query->where('schools.plan_id', $planFilter);
        }

        match ($sort) {
            'name' => $query->orderBy('schools.name'),
            'expiry' => $query->orderBy('schools.subscription_ends_at'),
            default => $query->orderByDesc('schools.id'),
        };

        $schools = $query->paginate(15)->withQueryString();
        $plans = DB::table('plans')->orderBy('price')->get();

        // Compute scoped DB rows per school
        $tenantTables = ['classes', 'students', 'staff', 'attendance', 'timetable', 'exams', 'results', 'fees', 'library', 'transport', 'notices'];
        $rowCounts = [];
        foreach ($schools as $school) {
            $total = 0;
            foreach ($tenantTables as $tbl) {
                $total += DB::table($tbl)->where('school_id', $school->id)->count();
            }
            $rowCounts[$school->id] = $total;
        }

        return view('platform.schools.index', compact('schools', 'counts', 'plans', 'statusTab', 'rowCounts'));
    }

    public function schoolCreate()
    {
        $plans = DB::table('plans')->where('is_active', true)->orderBy('price')->get();
        $templates = DB::table('ready_templates')->orderBy('title')->get();
        return view('platform.schools.create', compact('plans', 'templates'));
    }

    public function schoolStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'nullable|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_name' => 'nullable|string|max:255',
            'admin_email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'mobile' => 'nullable|string|max:30',
            'status' => ['nullable', Rule::in(['Active', 'Inactive', 'Suspended'])],
            'plan_id' => 'nullable|exists:plans,id',
            'billing_period' => ['nullable', Rule::in(['monthly', 'yearly'])],
            'subdomain' => 'nullable|string|max:64',
            'subscription_ends_at' => 'nullable|date',
            'onboarding_template' => 'nullable|string|max:120',
            'payment_status' => ['nullable', Rule::in(['paid', 'part_paid', 'unpaid', 'complimentary', 'no_bill'])],
            'charge_mode' => ['nullable', Rule::in(['plan', 'custom'])],
            'custom_price' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:255',
            'complimentary_reason' => 'nullable|string|max:255',
            'tax_treatment' => ['nullable', Rule::in(['none', 'gst_inclusive', 'gst_exclusive'])],
            'legal_name' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:10',
            'gst_state' => 'nullable|string|max:100',
            'gstin' => 'nullable|string|max:40',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:60',
            'payment_reference' => 'nullable|string|max:120',
            'received_on' => 'nullable|date',
            'due_days' => 'nullable|integer|min:1|max:365',
            'payment_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'email.unique' => 'This email is already registered to an existing user account. Use a unique email.',
            'admin_email.unique' => 'This administrator email is already registered to an existing user account.',
        ]);

        $planId = $data['plan_id'] ?? DB::table('plans')->value('id');
        $billingPeriod = $data['billing_period'] ?? 'monthly';
        $endsAt = $data['subscription_ends_at']
            ?? ($billingPeriod === 'yearly' ? now()->addYear()->toDateString() : now()->addMonth()->toDateString());

        $baseSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['name'])) ?: 'school';
        $subdomain = !empty($data['subdomain']) ? $data['subdomain'] : $baseSlug;
        if (DB::table('schools')->where('subdomain', $subdomain)->exists()) {
            $subdomain .= rand(10, 99);
        }

        $adminEmail = $data['admin_email'] ?? $data['email'];
        $adminName = !empty($data['admin_name']) ? $data['admin_name'] : ($data['name'] . ' Admin');

        [$id, $adminUser] = DB::transaction(function () use ($data, $planId, $subdomain, $endsAt, $adminEmail, $adminName) {
            $schoolId = DB::table('schools')->insertGetId([
                'name' => $data['name'],
                'city' => !empty($data['city']) ? $data['city'] : 'India',
                'email' => $data['email'],
                'status' => $data['status'] ?? 'Active',
                'plan_id' => $planId,
                'subdomain' => $subdomain,
                'subscription_ends_at' => $endsAt,
                'billing_details' => json_encode(array_filter([
                    'contact_name' => $adminName,
                    'admin_email' => $adminEmail,
                    'mobile' => $data['mobile'] ?? null,
                    'onboarding_template' => $data['onboarding_template'] ?? null,
                    'legal_name' => !empty($data['legal_name']) ? $data['legal_name'] : $data['name'],
                    'country' => $data['country'] ?? 'IN',
                    'gst_state' => $data['gst_state'] ?? null,
                    'gstin' => $data['gstin'] ?? null,
                ])),
                'feature_toggles' => json_encode(['auto_registration' => false, 'sms_notifications' => true, 'dual_otp' => false]),
                'module_overrides' => json_encode(array_fill_keys(array_keys(config('erp')), true)),
                'branding' => json_encode(['use_defaults' => true, 'app_name' => $data['name'], 'primary' => '#0ea5e9']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $admin = User::create([
                'name' => $adminName,
                'email' => $adminEmail,
                'password' => \Illuminate\Support\Str::password(20),
                'role' => 'School Admin',
                'school_id' => $schoolId,
                'status' => 'Active',
            ]);

            $bd = json_decode((string) DB::table('schools')->where('id', $schoolId)->value('billing_details'), true) ?: [];
            $bd['admin_user_id'] = $admin->id;
            DB::table('schools')->where('id', $schoolId)->update(['billing_details' => json_encode($bd)]);

            return [$schoolId, $admin];
        });

        $inviteResult = $this->sendAdminInvitation($id, $data['name'], $adminUser);

        $paymentStatus = $data['payment_status'] ?? 'no_bill';
        if ($paymentStatus !== 'no_bill' && $planId) {
            $plan = DB::table('plans')->find($planId);
            $basePrice = ($data['charge_mode'] ?? 'plan') === 'custom'
                ? (float) ($data['custom_price'] ?? 0)
                : (float) ($billingPeriod === 'yearly' ? ($plan->yearly_price ?? $plan->price ?? 0) : ($plan->monthly_price ?? $plan->price ?? 0));

            $discount = $paymentStatus === 'complimentary' ? $basePrice : min((float) ($data['discount_amount'] ?? 0), $basePrice);
            $netSubtotal = max(0.0, $basePrice - $discount);
            $taxTreatment = $data['tax_treatment'] ?? 'none';
            $taxAmount = match ($taxTreatment) {
                'gst_exclusive' => round($netSubtotal * 0.18, 2),
                'gst_inclusive' => round($netSubtotal - ($netSubtotal / 1.18), 2),
                default => 0.0,
            };
            $totalAmount = $taxTreatment === 'gst_exclusive' ? $netSubtotal + $taxAmount : $netSubtotal;

            $reconciledInv = match ($paymentStatus) {
                'paid', 'complimentary' => ['status' => 'Paid', 'paid_amount' => $totalAmount],
                'part_paid' => \App\Support\InvoiceBilling::reconcile($totalAmount, (float) ($data['paid_amount'] ?? 0)),
                default => ['status' => 'Pending', 'paid_amount' => 0.0],
            };
            $paidAmt = $reconciledInv['paid_amount'];
            $invStatus = $reconciledInv['status'];

            $proofPath = $request->hasFile('payment_proof')
                ? $request->file('payment_proof')->store('invoice-proofs', 'public')
                : null;

            $notes = array_filter([
                $paymentStatus === 'complimentary' && !empty($data['complimentary_reason']) ? 'Complimentary: ' . $data['complimentary_reason'] : null,
                $discount > 0 && !empty($data['discount_reason']) ? 'Discount: ' . $data['discount_reason'] : null,
                !empty($data['payment_reference']) ? 'Ref: ' . $data['payment_reference'] : null,
                $proofPath ? 'Proof: ' . $proofPath : null,
            ]);

            DB::table('invoices')->insert([
                'school_id' => $id,
                'plan_id' => $planId,
                'invoice_number' => 'INV-' . now()->format('Ymd') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT) . '-' . rand(10, 99),
                'description' => ($plan->name ?? 'Subscription') . ' (' . ucfirst($billingPeriod) . ')',
                'amount' => $netSubtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmt,
                'status' => $invStatus,
                'issued_at' => now()->toDateString(),
                'due_at' => now()->addDays((int) ($data['due_days'] ?? 15))->toDateString(),
                'paid_at' => in_array($invStatus, ['Paid', 'Partial'], true) ? ($data['received_on'] ?? now()) : null,
                'payment_method' => in_array($paymentStatus, ['paid', 'part_paid'], true) ? ($data['payment_method'] ?? 'Bank transfer') : null,
                'notes' => $notes ? implode(' | ', $notes) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->activity("School created: {$data['name']} (#{$id})");
        $statusMsg = $inviteResult['sent']
            ? "School '{$data['name']}' created and one-time admin invitation sent to {$adminEmail}."
            : "School '{$data['name']}' created, but invitation email delivery failed ({$inviteResult['error']}). You can retry from Edit School.";
        return redirect()->route('platform.schools')->with('status', $statusMsg);
    }

    // ─── SCHOOL ANALYTICS ───────────────────────────────────────────────────────
    public function schoolAnalytics(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $plan = $school->plan_id ? DB::table('plans')->find($school->plan_id) : null;

        $studentsCount = DB::table('students')->where('school_id', $id)->count();
        $staffCount = DB::table('staff')->where('school_id', $id)->count();
        $feesCollected = (float) DB::table('fees')->where('school_id', $id)->where('status', 'Paid')->sum('amount');
        $feesDue = (float) DB::table('fees')->where('school_id', $id)->where('status', 'Pending')->sum('amount');

        $attendanceRecords = DB::table('attendance')
            ->where('school_id', $id)
            ->where('day', '>=', now()->subDays(30)->toDateString())
            ->get();
        $attTotal = $attendanceRecords->count();
        $attPresent = $attendanceRecords->where('status', 'Present')->count();
        $attPercent = $attTotal ? round(($attPresent / $attTotal) * 100) : 0;

        $setupStatus = [
            'Academic Session' => DB::table('classes')->where('school_id', $id)->exists(),
            'Classes & Sections' => DB::table('classes')->where('school_id', $id)->exists(),
            'Subjects / Timetable' => DB::table('timetable')->where('school_id', $id)->exists(),
            'Exams Configured' => DB::table('exams')->where('school_id', $id)->exists(),
            'Fees Assigned' => DB::table('fees')->where('school_id', $id)->exists(),
        ];

        $staffBreakdown = DB::table('staff')
            ->where('school_id', $id)
            ->select('position', DB::raw('COUNT(*) as total'))
            ->groupBy('position')
            ->pluck('total', 'position')
            ->toArray();

        $admissionsSeries = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $cnt = DB::table('students')
                ->where('school_id', $id)
                ->whereMonth('created_at', $m->month)
                ->whereYear('created_at', $m->year)
                ->count();
            $admissionsSeries[] = ['label' => $m->format('M y'), 'value' => $cnt];
        }

        // Calendar events for current month
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $exams = DB::table('exams')->where('school_id', $id)->whereBetween('day', [$monthStart->toDateString(), $monthEnd->toDateString()])->get();
        $fees = DB::table('fees')->where('school_id', $id)->whereBetween('day', [$monthStart->toDateString(), $monthEnd->toDateString()])->get();
        $notices = DB::table('notices')->where('school_id', $id)->whereBetween('day', [$monthStart->toDateString(), $monthEnd->toDateString()])->get();

        $calendarEvents = [];
        foreach ($exams as $e) $calendarEvents[$e->day][] = ['type' => 'exam', 'title' => 'Exam: '.$e->name];
        foreach ($fees as $f) $calendarEvents[$f->day][] = ['type' => 'fee', 'title' => 'Fee Due: '.$f->name];
        foreach ($notices as $n) $calendarEvents[$n->day][] = ['type' => 'notice', 'title' => $n->name];

        return view('platform.schools.analytics', compact(
            'school', 'plan', 'studentsCount', 'staffCount', 'feesCollected', 'feesDue',
            'attTotal', 'attPresent', 'attPercent', 'setupStatus', 'staffBreakdown',
            'admissionsSeries', 'calendarEvents', 'monthStart'
        ));
    }

    // ─── SCHOOL BACKUPS ─────────────────────────────────────────────────────────
    public function schoolBackups(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $backups = DB::table('school_backups')->where('school_id', $id)->latest('id')->get();
        $includedTables = \App\Support\SchoolBackupManager::INCLUDED_TABLES;
        $excludedData = \App\Support\SchoolBackupManager::EXCLUDED_DATA;
        $recoveryContract = \App\Support\SchoolBackupManager::recoveryContract($id, $backups->first()?->file_path);

        return view('platform.schools.backups', compact(
            'school', 'backups', 'includedTables', 'excludedData', 'recoveryContract'
        ));
    }

    public function schoolBackupCreate(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $backup = app(\App\Support\SchoolBackupManager::class)->createBackup($id, Auth::user()->name);

        $this->activity("Backup created for {$school->name}: {$backup->file_name}");
        return back()->with('status', "Backup {$backup->file_name} created and verified successfully.");
    }

    public function schoolBackupDownload(int $id, int $backupId)
    {
        $backup = DB::table('school_backups')->where('school_id', $id)->find($backupId) ?? abort(404);
        abort_unless(Storage::disk('local')->exists($backup->file_path), 404);
        return Storage::disk('local')->download($backup->file_path, $backup->file_name);
    }

    public function schoolBackupDelete(int $id, int $backupId)
    {
        $backup = DB::table('school_backups')->where('school_id', $id)->find($backupId) ?? abort(404);
        Storage::disk('local')->delete($backup->file_path);
        DB::table('school_backups')->where('id', $backupId)->delete();
        $this->activity("Deleted backup {$backup->file_name}");
        return back()->with('status', 'Backup deleted.');
    }

    // ─── SCHOOL DATA EXPLORER ───────────────────────────────────────────────────
    public function schoolExplorer(Request $request, int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $tenantTables = [
            'classes' => 'tenant', 'students' => 'tenant', 'staff' => 'tenant',
            'attendance' => 'dependent', 'timetable' => 'dependent', 'exams' => 'tenant',
            'results' => 'dependent', 'fees' => 'tenant', 'library' => 'tenant',
            'transport' => 'tenant', 'notices' => 'tenant', 'invoices' => 'tenant',
            'school_backups' => 'dependent', 'support_tickets' => 'dependent',
        ];

        $q = trim((string) $request->query('q', ''));
        $tableStats = [];
        $totalRows = 0;
        $tablesWithData = 0;
        foreach ($tenantTables as $tbl => $type) {
            $count = DB::table($tbl)->where('school_id', $id)->count();
            $totalRows += $count;
            if ($count > 0) $tablesWithData++;
            if ($q === '' || str_contains($tbl, strtolower($q))) {
                $tableStats[] = ['name' => $tbl, 'type' => $type, 'rows' => $count];
            }
        }
        usort($tableStats, fn ($a, $b) => $b['rows'] <=> $a['rows']);

        $activeTable = $request->query('table');
        $rows = collect();
        $columns = [];
        if ($activeTable && array_key_exists($activeTable, $tenantTables)) {
            $rows = DB::table($activeTable)->where('school_id', $id)->latest('id')->limit(50)->get();
            $columns = $rows->isNotEmpty() ? array_keys((array) $rows->first()) : [];
        }

        return view('platform.schools.explorer', compact(
            'school', 'tableStats', 'totalRows', 'tablesWithData', 'tenantTables', 'activeTable', 'rows', 'columns'
        ));
    }

    // ─── SCHOOL BILLING ─────────────────────────────────────────────────────────
    public function schoolBilling(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $invoices = DB::table('invoices')->where('school_id', $id)->latest('id')->get();
        $plans = DB::table('plans')->orderBy('price')->get();
        $billing = json_decode($school->billing_details ?: '{}', true);
        return view('platform.schools.billing', compact('school', 'invoices', 'plans', 'billing'));
    }

    public function schoolBillingSave(Request $request, int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $data = $request->validate([
            'legal_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:120',
            'postal_code' => 'nullable|string|max:30',
            'country_code' => 'required|string|max:10',
            'state' => 'nullable|string|max:120',
            'tax_type' => 'nullable|string|max:30',
            'tax_number' => 'nullable|string|max:60',
            'send_to' => 'nullable|email|max:255',
            'cc' => 'nullable|string|max:500',
            'po_number' => 'nullable|string|max:100',
            'payment_terms' => 'nullable|integer|min:0|max:365',
            'invoice_preset' => 'nullable|string|max:100',
        ]);

        DB::table('schools')->where('id', $id)->update([
            'billing_details' => json_encode($data),
            'updated_at' => now(),
        ]);

        $this->activity("Updated billing details for {$school->name}");
        return back()->with('status', 'Billing details saved.');
    }

    public function schoolInvoiceCreate(Request $request, int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $data = $request->validate([
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'tax_amount' => 'nullable|numeric|min:0',
            'due_at' => 'required|date',
            'plan_id' => 'nullable|exists:plans,id',
        ]);

        $tax = (float) ($data['tax_amount'] ?? 0);
        $total = (float) $data['amount'] + $tax;
        $num = 'INV-'.now()->format('Y').'-'.str_pad((string) (DB::table('invoices')->max('id') + 1), 4, '0', STR_PAD_LEFT);

        DB::table('invoices')->insert([
            'school_id' => $id,
            'plan_id' => $data['plan_id'] ?? $school->plan_id,
            'invoice_number' => $num,
            'description' => $data['description'],
            'amount' => $data['amount'],
            'tax_amount' => $tax,
            'total_amount' => $total,
            'paid_amount' => 0,
            'status' => 'Pending',
            'issued_at' => now()->toDateString(),
            'due_at' => $data['due_at'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->activity("Created invoice {$num} for {$school->name}");
        return back()->with('status', "Invoice {$num} created.");
    }

    public function schoolInvoicePay(Request $request, int $id, int $invoiceId)
    {
        $data = $request->validate([
            'payment_amount' => 'nullable|numeric|min:0.01',
            'payment_method' => 'nullable|string|max:60',
        ]);

        return DB::transaction(function () use ($id, $invoiceId, $data) {
            $invoice = DB::table('invoices')->where('school_id', $id)->lockForUpdate()->find($invoiceId) ?? abort(404);
            if ($invoice->status === 'Cancelled') {
                return back()->withErrors(['invoice' => 'Cancelled invoices cannot be paid.']);
            }
            if ($invoice->status === 'Paid') {
                return back()->with('status', "Invoice {$invoice->invoice_number} is already Paid.");
            }

            $existingPaid = \App\Support\InvoiceBilling::collectedAmount($invoice);
            $remaining = max(0.0, (float) $invoice->total_amount - $existingPaid);
            $increment = isset($data['payment_amount'])
                ? min($remaining, (float) $data['payment_amount'])
                : $remaining;
            $reconciled = \App\Support\InvoiceBilling::reconcile((float) $invoice->total_amount, $existingPaid + $increment);

            DB::table('invoices')->where('id', $invoiceId)->update([
                'status' => $reconciled['status'],
                'paid_amount' => $reconciled['paid_amount'],
                'paid_at' => now(),
                'payment_method' => $data['payment_method'] ?? ($invoice->payment_method ?: 'Manual / Admin'),
                'updated_at' => now(),
            ]);

            $actionLabel = $reconciled['status'] === 'Paid' ? 'Paid' : 'Partial (₹' . number_format($reconciled['paid_amount'], 2) . ')';
            $this->activity("Marked invoice {$invoice->invoice_number} as {$actionLabel}");
            return back()->with('status', "Invoice {$invoice->invoice_number} updated to {$reconciled['status']}.");
        }, 3);
    }

    // ─── EDIT SCHOOL & ACTIONS ──────────────────────────────────────────────────
    public function schoolEdit(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $plans = DB::table('plans')->orderBy('price')->get();
        $toggles = json_decode($school->feature_toggles ?: '{}', true);
        $overrides = json_decode($school->module_overrides ?: '{}', true);
        $branding = json_decode($school->branding ?: '{}', true);
        $billingDetails = json_decode($school->billing_details ?: '{}', true);
        $studentsCount = DB::table('students')->where('school_id', $id)->count();
        $boundAdmin = $this->resolveVerifiedSchoolAdmin($id, $school);
        $latestInvite = DB::table('admin_invitations')->where('school_id', $id)->latest('id')->first();
        return view('platform.schools.edit', compact('school', 'plans', 'toggles', 'overrides', 'branding', 'billingDetails', 'studentsCount', 'boundAdmin', 'latestInvite'));
    }

    public function schoolUpdate(Request $request, int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'nullable|string|max:255',
            'email' => 'required|email|max:255',
            'mobile' => 'nullable|string|max:30',
            'subdomain' => 'nullable|string|max:64',
            'custom_domain' => 'nullable|string|max:255',
            'plan_id' => 'nullable|exists:plans,id',
            'status' => ['required', Rule::in(['Active', 'Inactive', 'Suspended'])],
            'subscription_ends_at' => 'nullable|date',
            'website_template' => 'nullable|string|max:64',
            'login_design' => 'nullable|string|max:64',
            'logo_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:2048',
        ]);

        $toggles = [
            'auto_registration' => $request->boolean('toggles.auto_registration'),
            'alumni_reunion' => $request->boolean('toggles.alumni_reunion'),
            'push_notifications' => $request->boolean('toggles.push_notifications'),
            'sms_notifications' => $request->boolean('toggles.sms_notifications'),
            'dual_otp' => $request->boolean('toggles.dual_otp'),
        ];

        $overrides = [];
        foreach (array_keys(config('erp')) as $mod) {
            $overrides[$mod] = $request->boolean("overrides.{$mod}");
        }

        $existingBranding = json_decode($school->branding ?: '{}', true);
        $brandingInput = $request->input('branding', []);

        if ($request->boolean('reset_branding')) {
            $branding = [
                'use_defaults' => true,
                'app_name' => $data['name'],
                'primary' => '#0ea5e9',
                'secondary' => '#6366f1',
                'accent' => '#f59e0b',
                'danger' => '#ef4444',
                'login_design' => 'default',
                'firebase' => $existingBranding['firebase'] ?? ['enabled' => false],
            ];
        } else {
            $logoUrl = $brandingInput['logo_url'] ?? ($existingBranding['logo_url'] ?? null);
            if ($request->hasFile('logo_file')) {
                $path = $request->file('logo_file')->store('school-logos', 'public');
                $logoUrl = '/storage/' . $path;
            }

            $firebaseInput = $request->input('firebase', []);
            $branding = [
                'use_defaults' => $request->boolean('branding.use_defaults'),
                'app_name' => $brandingInput['app_name'] ?? $data['name'],
                'primary' => $brandingInput['primary'] ?? '#0ea5e9',
                'secondary' => $brandingInput['secondary'] ?? '#6366f1',
                'accent' => $brandingInput['accent'] ?? '#f59e0b',
                'danger' => $brandingInput['danger'] ?? '#ef4444',
                'logo_url' => $logoUrl,
                'login_design' => $data['login_design'] ?? ($existingBranding['login_design'] ?? 'default'),
                'custom_app_enabled' => $request->boolean('branding.custom_app_enabled'),
                'custom_app_name' => $brandingInput['custom_app_name'] ?? null,
                'custom_primary' => $brandingInput['custom_primary'] ?? '#0ea5e9',
                'custom_secondary' => $brandingInput['custom_secondary'] ?? '#6366f1',
                'custom_accent' => $brandingInput['custom_accent'] ?? '#f59e0b',
                'firebase' => [
                    'enabled' => $request->boolean('firebase.enabled'),
                    'api_key' => $firebaseInput['api_key'] ?? null,
                    'auth_domain' => $firebaseInput['auth_domain'] ?? null,
                    'project_id' => $firebaseInput['project_id'] ?? null,
                    'storage_bucket' => $firebaseInput['storage_bucket'] ?? null,
                    'messaging_sender_id' => $firebaseInput['messaging_sender_id'] ?? null,
                    'app_id' => $firebaseInput['app_id'] ?? null,
                    'measurement_id' => $firebaseInput['measurement_id'] ?? null,
                    'vapid_key' => $firebaseInput['vapid_key'] ?? null,
                ],
            ];
        }

        $billingDetails = json_decode($school->billing_details ?: '{}', true);
        if (array_key_exists('mobile', $data)) {
            $billingDetails['mobile'] = $data['mobile'];
        }

        DB::table('schools')->where('id', $id)->update([
            'name' => $data['name'],
            'city' => $data['city'] ?? $school->city,
            'email' => $data['email'],
            'subdomain' => $data['subdomain'] ?? $school->subdomain,
            'custom_domain' => $data['custom_domain'] ?? $school->custom_domain,
            'plan_id' => $data['plan_id'] ?? $school->plan_id,
            'status' => $data['status'],
            'subscription_ends_at' => $data['subscription_ends_at'] ?? $school->subscription_ends_at,
            'website_template' => $data['website_template'] ?? $school->website_template,
            'billing_details' => json_encode($billingDetails),
            'feature_toggles' => json_encode($toggles),
            'module_overrides' => json_encode($overrides),
            'branding' => json_encode($branding),
            'updated_at' => now(),
        ]);

        $this->activity("Updated settings for {$data['name']}");
        return back()->with('status', 'School settings & branding saved.');
    }

    public function schoolImpersonate(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        session(['impersonating_school_id' => $id, 'impersonating_school_name' => $school->name]);
        $this->activity("Switched context to {$school->name}");
        return redirect()->route('platform.schools.analytics', $id)->with('status', "Now viewing {$school->name} workspace.");
    }

    public function schoolImpersonateExit()
    {
        session()->forget(['impersonating_school_id', 'impersonating_school_name']);
        return redirect()->route('platform.schools')->with('status', 'Returned to Platform Console.');
    }

    public function schoolSecurityReset(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $admin = $this->resolveVerifiedSchoolAdmin($id, $school);

        if (!$admin) {
            return back()->withErrors([
                'security_reset' => "No verified School Admin account is bound to {$school->name}. No account was modified.",
            ]);
        }

        $newPassword = \Illuminate\Support\Str::password(10, true, true, false, false);
        $admin->forceFill([
            'password' => Hash::make($newPassword),
            'remember_token' => null,
        ])->save();

        $this->activity("Security reset triggered for {$school->name} ({$admin->email})");

        return back()->with('security_reset', [
            'school' => $school->name,
            'email' => $admin->email,
            'password' => $newPassword,
        ]);
    }

    public function schoolRetryInvite(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        $admin = $this->resolveVerifiedSchoolAdmin($id, $school);

        if (!$admin) {
            return back()->withErrors([
                'invite' => "No verified School Admin account is bound to {$school->name}.",
            ]);
        }

        $result = $this->sendAdminInvitation($id, $school->name, $admin);
        if (!$result['sent']) {
            return back()->withErrors(['invite' => "Invitation retry failed: {$result['error']}"]);
        }

        $this->activity("Retried School Admin invitation for {$school->name} ({$admin->email})");
        return back()->with('status', "One-time invitation resent to {$admin->email}.");
    }

    private function resolveVerifiedSchoolAdmin(int $schoolId, object $school): ?User
    {
        $billingDetails = json_decode($school->billing_details ?: '{}', true);
        if (!empty($billingDetails['admin_user_id'])) {
            $explicit = User::where('id', (int) $billingDetails['admin_user_id'])
                ->where('school_id', $schoolId)
                ->where('role', 'School Admin')
                ->first();
            if ($explicit) {
                return $explicit;
            }
        }

        return User::where('school_id', $schoolId)
            ->where('role', 'School Admin')
            ->orderBy('id')
            ->first();
    }

    private function sendAdminInvitation(int $schoolId, string $schoolName, User $admin): array
    {
        $plainToken = \Illuminate\Support\Str::random(64);
        $expiresAt = now()->addHours(48);

        $inviteId = DB::table('admin_invitations')->insertGetId([
            'school_id' => $schoolId,
            'user_id' => $admin->id,
            'email' => $admin->email,
            'token_hash' => hash('sha256', $plainToken),
            'delivery_status' => 'pending',
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            \Illuminate\Support\Facades\Mail::to($admin->email)->send(new \App\Mail\SchoolAdminInvitationMail(
                schoolName: $schoolName,
                adminName: $admin->name,
                inviteUrl: route('invite.show', $plainToken),
                expiresAtFormatted: $expiresAt->format('d M Y, h:i A'),
            ));

            DB::table('admin_invitations')->where('id', $inviteId)->update([
                'delivery_status' => 'sent',
                'sent_at' => now(),
                'updated_at' => now(),
            ]);

            return ['sent' => true, 'invite_id' => $inviteId, 'token' => $plainToken];
        } catch (\Throwable $e) {
            DB::table('admin_invitations')->where('id', $inviteId)->update([
                'delivery_status' => 'failed',
                'delivery_error' => mb_substr($e->getMessage(), 0, 500),
                'updated_at' => now(),
            ]);

            return ['sent' => false, 'invite_id' => $inviteId, 'error' => $e->getMessage()];
        }
    }

    public function schoolTerminate(int $id)
    {
        $school = DB::table('schools')->find($id) ?? abort(404);
        DB::table('schools')->where('id', $id)->update(['status' => 'Suspended', 'updated_at' => now()]);
        $this->activity("Suspended account: {$school->name}");
        return redirect()->route('platform.schools')->with('status', "{$school->name} has been suspended.");
    }

    // ─── PLANS, ADD-ONS, TEAM, BILLING, TEMPLATES ───────────────────────────────
    public function plans(Request $request)
    {
        $tab = $request->query('tab', 'all');
        $q = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'latest');

        $allPlans = DB::table('plans')->get();
        $schoolsByPlan = DB::table('schools')
            ->select('id', 'name', 'email', 'status', 'plan_id', 'subscription_ends_at')
            ->orderBy('name')
            ->get()
            ->groupBy('plan_id');
        $schoolCounts = $schoolsByPlan->map->count()->toArray();

        $counts = [
            'all' => $allPlans->count(),
            'paid' => $allPlans->where('is_trial', false)->count(),
            'trial' => $allPlans->where('is_trial', true)->count(),
            'popular' => $allPlans->where('is_popular', true)->count(),
            'unused' => $allPlans->filter(fn ($p) => ($schoolCounts[$p->id] ?? 0) === 0)->count(),
        ];

        $query = DB::table('plans');
        if ($tab === 'paid') $query->where('is_trial', false);
        elseif ($tab === 'trial') $query->where('is_trial', true);
        elseif ($tab === 'popular') $query->where('is_popular', true);

        if ($q !== '') $query->whereLike('name', "%{$q}%");
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            default => $query->orderByDesc('id'),
        };

        $plans = $query->get();
        if ($tab === 'unused') {
            $plans = $plans->filter(fn ($p) => ($schoolCounts[$p->id] ?? 0) === 0)->values();
        }

        return view('platform.plans', compact('plans', 'counts', 'tab', 'schoolCounts', 'schoolsByPlan'));
    }

    public function planCreate()
    {
        $addons = DB::table('plan_addons')->orderBy('name')->get();
        return view('platform.plans-edit', ['plan' => null, 'addons' => $addons]);
    }

    public function planEdit(int $id)
    {
        $plan = DB::table('plans')->find($id) ?? abort(404);
        $addons = DB::table('plan_addons')->orderBy('name')->get();
        return view('platform.plans-edit', compact('plan', 'addons'));
    }

    public function planSave(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer|exists:plans,id',
            'name' => 'required|string|max:120',
            'billing_model' => 'nullable|string|max:60',
            'price' => 'nullable|numeric|min:0',
            'monthly_price' => 'nullable|numeric|min:0',
            'yearly_price' => 'nullable|numeric|min:0',
            'billing_cycle' => ['nullable', Rule::in(['Monthly', 'Yearly'])],
            'student_limit' => 'required|integer|min:1',
            'storage_limit_mb' => 'required|integer|min:100',
            'trial_days' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:1000',
        ]);

        $existing = !empty($data['id']) ? DB::table('plans')->find($data['id']) : null;
        $monthly = (float) ($data['monthly_price'] ?? $data['price'] ?? 0);
        $yearly = (float) ($data['yearly_price'] ?? ($monthly * 10));
        $billingCycle = $data['billing_cycle'] ?? $existing?->billing_cycle ?? 'Yearly';
        $payload = [
            'name' => $data['name'],
            'slug' => strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name'])).'-'.($data['id'] ?? substr(md5($data['name'].microtime()), 0, 4)),
            'billing_model' => $data['billing_model'] ?? $existing?->billing_model ?? 'Flat',
            'price' => $data['price'] ?? ($monthly > 0 ? $monthly : $yearly),
            'monthly_price' => $monthly,
            'yearly_price' => $yearly,
            'billing_cycle' => $billingCycle,
            'student_limit' => $data['student_limit'],
            'storage_limit_mb' => $data['storage_limit_mb'],
            'trial_days' => (int) ($data['trial_days'] ?? 0),
            'is_public' => $request->has('is_public') ? $request->boolean('is_public') : ($existing ? (bool) $existing->is_public : true),
            'is_trial' => $request->boolean('is_trial'),
            'is_popular' => $request->boolean('is_popular'),
            'allow_overage' => $request->boolean('allow_overage'),
            'description' => $data['description'] ?? null,
            'module_permissions' => json_encode($request->input('module_permissions', [])),
            'included_addons' => json_encode($request->input('included_addons', [])),
            'is_active' => true,
            'updated_at' => now(),
        ];

        if ($existing) {
            unset($payload['slug']);
            DB::table('plans')->where('id', $existing->id)->update($payload);
        } else {
            DB::table('plans')->insert($payload + ['created_at' => now()]);
        }
        $this->activity("Saved plan: {$data['name']}");
        return redirect()->route('platform.plans')->with('status', "Plan '{$data['name']}' saved.");
    }

    public function planDeleteConfirm(int $id)
    {
        $plan = DB::table('plans')->find($id) ?? abort(404);
        $schools = DB::table('schools')->where('plan_id', $id)->orderBy('name')->get();
        $invoiceCount = DB::table('invoices')->where('plan_id', $id)->count();
        $pendingInvoices = DB::table('invoices')->where('plan_id', $id)->where('status', 'Pending')->count();
        $otherPlans = DB::table('plans')->where('id', '!=', $id)->orderBy('price')->get();

        return view('platform.plans-delete', compact('plan', 'schools', 'invoiceCount', 'pendingInvoices', 'otherPlans'));
    }

    public function planDelete(Request $request, int $id)
    {
        $plan = DB::table('plans')->find($id) ?? abort(404);
        $schoolsCount = DB::table('schools')->where('plan_id', $id)->count();

        if ($schoolsCount > 0 || $request->filled('replacement_plan_id')) {
            $data = $request->validate([
                'replacement_plan_id' => ['required', 'integer', 'exists:plans,id', Rule::notIn([$id])],
                'confirm_name' => 'required|string',
            ]);
            if (trim($data['confirm_name']) !== trim($plan->name)) {
                return back()->withErrors(['confirm_name' => "Please type '{$plan->name}' exactly to confirm deletion."]);
            }

            DB::table('schools')->where('plan_id', $id)->update([
                'plan_id' => $data['replacement_plan_id'],
                'updated_at' => now(),
            ]);
            DB::table('invoices')->where('plan_id', $id)->update([
                'plan_id' => $data['replacement_plan_id'],
                'updated_at' => now(),
            ]);
            DB::table('plans')->where('id', $id)->delete();
            $this->activity("Moved {$schoolsCount} school(s) and deleted plan: {$plan->name}");
            return redirect()->route('platform.plans')->with('status', "Moved {$schoolsCount} school(s) to replacement plan and deleted '{$plan->name}'.");
        }

        if ($request->has('confirm_name') && trim((string) $request->input('confirm_name')) !== trim($plan->name)) {
            return back()->withErrors(['confirm_name' => "Please type '{$plan->name}' exactly to confirm deletion."]);
        }

        DB::table('plans')->where('id', $id)->delete();
        $this->activity("Deleted plan: {$plan->name}");
        return redirect()->route('platform.plans')->with('status', "Plan '{$plan->name}' removed.");
    }

    public function addons(Request $request)
    {
        $tab = $request->query('tab', 'all');
        $q = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'latest');

        $all = DB::table('plan_addons')->get();
        $counts = [
            'all' => $all->count(),
            'Modules' => $all->where('category', 'Modules')->count(),
            'Storage' => $all->where('category', 'Storage')->count(),
            'Seats' => $all->where('category', 'Seats')->count(),
            'Channels' => $all->where('category', 'Channels')->count(),
            'Flat' => $all->where('category', 'Flat')->count(),
        ];

        $query = DB::table('plan_addons');
        if ($tab !== 'all') $query->where('category', $tab);
        if ($q !== '') $query->whereLike('name', "%{$q}%");
        $sort === 'price' ? $query->orderByDesc('price') : $query->orderByDesc('id');
        $addons = $query->get();

        $offeredCounts = [];
        foreach (DB::table('plans')->pluck('included_addons') as $json) {
            foreach (json_decode($json ?: '[]', true) as $aid) {
                $offeredCounts[$aid] = ($offeredCounts[$aid] ?? 0) + 1;
            }
        }

        return view('platform.addons', compact('addons', 'counts', 'tab', 'offeredCounts'));
    }

    public function addonCreate()
    {
        return view('platform.addons-edit', ['addon' => null]);
    }

    public function addonEdit(int $id)
    {
        $addon = DB::table('plan_addons')->find($id) ?? abort(404);
        return view('platform.addons-edit', compact('addon'));
    }

    public function addonSave(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer|exists:plan_addons,id',
            'name' => 'required|string|max:150',
            'category' => 'required|string|max:80',
            'grants_module' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:500',
            'price' => 'nullable|numeric|min:0',
            'monthly_price' => 'nullable|numeric|min:0',
            'yearly_price' => 'nullable|numeric|min:0',
            'billing_cycle' => ['nullable', Rule::in(['Monthly', 'Yearly', 'One-time'])],
        ]);

        $monthly = (float) ($data['monthly_price'] ?? $data['price'] ?? 0);
        $yearly = (float) ($data['yearly_price'] ?? ($monthly * 10));
        $payload = [
            'name' => $data['name'],
            'category' => $data['category'],
            'grants_module' => $data['category'] === 'Modules' ? ($data['grants_module'] ?? null) : null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'] ?? $monthly,
            'monthly_price' => $monthly,
            'yearly_price' => $yearly,
            'billing_cycle' => $data['billing_cycle'] ?? 'Monthly',
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'updated_at' => now(),
        ];

        if (!empty($data['id'])) {
            DB::table('plan_addons')->where('id', $data['id'])->update($payload);
            $this->activity("Updated plan add-on: {$data['name']}");
            return redirect()->route('platform.addons')->with('status', "Add-on '{$data['name']}' updated.");
        }

        DB::table('plan_addons')->insert($payload + ['created_at' => now()]);
        $this->activity("Added plan add-on: {$data['name']}");
        return redirect()->route('platform.addons')->with('status', "Add-on '{$data['name']}' created.");
    }

    public function addonDelete(int $id)
    {
        DB::table('plan_addons')->where('id', $id)->delete();
        return back()->with('status', 'Add-on deleted.');
    }

    public function team(Request $request)
    {
        $tab = $request->query('tab', 'all');
        $q = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'latest');

        $all = DB::table('users')->get();
        $counts = [
            'all' => $all->count(),
            'root' => $all->filter(fn ($u) => in_array($u->role ?? 'Super Admin', ['Super Admin', 'Root'], true))->count(),
            'group' => $all->filter(fn ($u) => !in_array($u->role ?? 'Super Admin', ['Super Admin', 'Root'], true))->count(),
        ];

        $query = DB::table('users');
        if ($tab === 'root') $query->whereIn('role', ['Super Admin', 'Root']);
        elseif ($tab === 'group') $query->whereNotIn('role', ['Super Admin', 'Root']);
        if ($q !== '') $query->where(fn ($sub) => $sub->whereLike('name', "%{$q}%")->orWhereLike('email', "%{$q}%"));
        $sort === 'name' ? $query->orderBy('name') : $query->orderByDesc('id');
        $members = $query->get();
        $roles = DB::table('roles')->orderBy('id')->get();
        $schools = DB::table('schools')->orderBy('name')->get(['id', 'name']);
        $schoolMap = $schools->pluck('name', 'id');
        $roleScopes = $roles->pluck('scope', 'name');
        $incompleteAccounts = \App\Support\SchoolContext::incompleteSchoolUsers();

        return view('platform.team', compact('members', 'counts', 'tab', 'roles', 'schools', 'schoolMap', 'roleScopes', 'incompleteAccounts'));
    }

    public function teamSave(Request $request)
    {
        $validRoles = array_values(array_unique(array_merge(
            DB::table('roles')->pluck('name')->all(),
            ['Super Admin', 'Support Manager', 'Billing Manager', 'Developer']
        )));
        $roleScope = \App\Support\SchoolContext::roleScope((string) $request->input('role'));
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => ['required', Rule::in($validRoles)],
            'school_id' => $roleScope === 'school'
                ? 'required|integer|exists:schools,id'
                : 'nullable|integer|exists:schools,id',
            'password' => 'required|string|min:8|max:72',
        ], [
            'school_id.required' => 'Please select a school branch for this school-scoped role.',
        ]);
        $targetRole = DB::table('roles')->where('name', $data['role'])->first();
        $this->assertDelegationAllowed($targetRole, null, $roleScope);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'role_id' => $targetRole?->id,
            'school_id' => $roleScope === 'platform' ? ($data['school_id'] ?? null) : (int) $data['school_id'],
            'password' => Hash::make($data['password']),
            'status' => 'Active',
        ]);
        $this->activity("Added team member: {$data['name']} ({$data['role']})");
        return back()->with('status', "Team member '{$data['name']}' added as {$data['role']}.");
    }

    public function teamUpdateRole(Request $request, int $id)
    {
        $validRoles = array_values(array_unique(array_merge(
            DB::table('roles')->pluck('name')->all(),
            ['Super Admin', 'Support Manager', 'Billing Manager', 'Developer']
        )));
        $data = $request->validate([
            'role' => ['required', Rule::in($validRoles)],
            'school_id' => 'nullable|integer|exists:schools,id',
        ]);
        if ((int) Auth::id() === $id && $data['role'] !== (Auth::user()->role ?? 'Super Admin')) {
            return back()->withErrors(['team' => 'You cannot change your own active role.']);
        }
        $user = User::findOrFail($id);
        $actor = Auth::user();
        if (!$actor->isSuperAdmin() && ($user->isSuperAdmin() || \App\Support\SchoolContext::userScope($user) === 'platform')) {
            abort(403, 'Delegated managers cannot modify platform-scoped accounts.');
        }

        $targetRole = DB::table('roles')->where('name', $data['role'])->first();
        $roleScope = \App\Support\SchoolContext::roleScope($data['role']);
        $this->assertDelegationAllowed($targetRole, null, $roleScope);

        $targetSchoolId = $request->has('school_id')
            ? ($request->filled('school_id') ? (int) $request->input('school_id') : null)
            : $user->school_id;

        if ($roleScope === 'school' && (!$targetSchoolId || !DB::table('schools')->where('id', (int) $targetSchoolId)->exists())) {
            return back()->withErrors(['school_id' => "School branch is required for school-scoped role '{$data['role']}'."]);
        }

        $user->update([
            'role' => $data['role'],
            'role_id' => $targetRole?->id,
            'school_id' => $roleScope === 'platform' ? ($request->has('school_id') ? $targetSchoolId : $user->school_id) : (int) $targetSchoolId,
        ]);
        $this->activity("Updated role/school for {$user->name} ({$data['role']})");
        return back()->with('status', "Updated {$user->name}'s role and school assignment.");
    }

    public function teamDelete(int $id)
    {
        if ((int) Auth::id() === $id) {
            return back()->withErrors(['team' => 'You cannot remove your own active account.']);
        }
        $targetUser = User::findOrFail($id);
        if (!Auth::user()->isSuperAdmin() && ($targetUser->isSuperAdmin() || \App\Support\SchoolContext::userScope($targetUser) === 'platform')) {
            abort(403, 'Delegated managers cannot remove platform-scoped accounts.');
        }
        DB::table('users')->where('id', $id)->delete();
        return back()->with('status', 'Team member removed.');
    }

    public function billing(Request $request)
    {
        $subTab = $request->query('section', 'invoices');
        $statusTab = $request->query('status', 'all');
        $q = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'latest');

        $all = DB::table('invoices')->get();
        $today = now()->toDateString();
        $counts = [
            'all' => $all->count(),
            'Draft' => $all->where('status', 'Draft')->count(),
            'Pending' => $all->where('status', 'Pending')->count(),
            'Partial' => $all->where('status', 'Partial')->count(),
            'Overdue' => $all->filter(fn ($i) => !in_array($i->status, ['Paid', 'Cancelled'], true) && $i->due_at < $today)->count(),
            'Paid' => $all->where('status', 'Paid')->count(),
            'Cancelled' => $all->where('status', 'Cancelled')->count(),
        ];

        $query = DB::table('invoices')
            ->join('schools', 'schools.id', '=', 'invoices.school_id')
            ->select('invoices.*', 'schools.name as school_name');

        if ($statusTab === 'Overdue') {
            $query->whereNotIn('invoices.status', ['Paid', 'Cancelled'])->where('invoices.due_at', '<', $today);
        } elseif ($statusTab !== 'all') {
            $query->where('invoices.status', $statusTab);
        }
        if ($q !== '') {
            $query->where(fn ($sub) => $sub->whereLike('invoices.invoice_number', "%{$q}%")->orWhereLike('schools.name', "%{$q}%"));
        }
        $sort === 'amount' ? $query->orderByDesc('invoices.total_amount') : $query->orderByDesc('invoices.id');

        $invoices = $query->paginate(20)->withQueryString();
        $pendingOrders = DB::table('invoices')
            ->join('schools', 'schools.id', '=', 'invoices.school_id')
            ->whereIn('invoices.status', ['Pending', 'Partial'])
            ->select('invoices.*', 'schools.name as school_name')
            ->latest('invoices.id')->limit(5)->get();

        $outstandingExpr = \App\Support\InvoiceBilling::outstandingSql('invoices');
        $collectedExpr = \App\Support\InvoiceBilling::collectedSql('invoices');

        $totals = [
            'outstanding' => (float) DB::table('invoices')
                ->selectRaw("COALESCE(SUM({$outstandingExpr}), 0) as total")
                ->value('total'),
            'overdue' => (float) DB::table('invoices')
                ->whereNotIn('status', ['Paid', 'Cancelled'])
                ->where('due_at', '<', $today)
                ->selectRaw("COALESCE(SUM({$outstandingExpr}), 0) as total")
                ->value('total'),
            'collected_month' => (float) DB::table('invoices')
                ->whereIn('status', ['Paid', 'Partial'])
                ->whereNotNull('paid_at')
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->selectRaw("COALESCE(SUM({$collectedExpr}), 0) as total")
                ->value('total'),
        ];
        $schools = DB::table('schools')->orderBy('name')->get();

        $payments = DB::table('invoices')
            ->join('schools', 'schools.id', '=', 'invoices.school_id')
            ->where(fn ($q2) => $q2->where('invoices.status', 'Paid')->orWhere('invoices.paid_amount', '>', 0))
            ->select('invoices.*', 'schools.name as school_name')
            ->orderByDesc('invoices.paid_at')
            ->orderByDesc('invoices.id')
            ->paginate(20, ['*'], 'pay_page')
            ->withQueryString();

        $onlineOrders = DB::table('invoices')
            ->join('schools', 'schools.id', '=', 'invoices.school_id')
            ->whereIn('invoices.status', ['Pending', 'Partial'])
            ->select('invoices.*', 'schools.name as school_name')
            ->orderByDesc('invoices.id')
            ->paginate(20, ['*'], 'ord_page')
            ->withQueryString();

        $schoolBreakdown = DB::table('invoices')
            ->join('schools', 'schools.id', '=', 'invoices.school_id')
            ->selectRaw("schools.id as school_id, schools.name as school_name, COUNT(*) as invoice_count, SUM(invoices.total_amount) as billed, SUM({$collectedExpr}) as collected")
            ->groupBy('schools.id', 'schools.name')
            ->orderByDesc('billed')
            ->get();

        $presets = DB::table('platform_settings')->where('key', 'like', 'invoice_%')->pluck('value', 'key')->toArray();

        return view('platform.billing', compact(
            'invoices', 'totals', 'counts', 'subTab', 'statusTab', 'pendingOrders', 'schools',
            'payments', 'onlineOrders', 'schoolBreakdown', 'presets'
        ));
    }

    public function billingPresetsSave(Request $request)
    {
        $data = $request->validate([
            'invoice_prefix' => 'required|string|max:30',
            'invoice_due_days' => 'required|integer|min:1|max:365',
            'invoice_tax_mode' => 'required|string|max:40',
            'invoice_company_name' => 'nullable|string|max:150',
            'invoice_tax_id' => 'nullable|string|max:60',
            'invoice_footer_note' => 'nullable|string|max:500',
        ]);
        foreach ($data as $k => $v) {
            DB::table('platform_settings')->updateOrInsert(
                ['key' => $k],
                ['value' => (string) ($v ?? ''), 'updated_at' => now(), 'created_at' => now()]
            );
        }
        $this->activity('Updated platform invoice presets');
        return redirect()->route('platform.billing', ['section' => 'presets'])->with('status', 'Invoice presets saved.');
    }

    public function billingInvoiceCreate(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'required|exists:schools,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'due_at' => 'required|date',
        ]);
        $num = 'INV/'.now()->format('y').'-'.(now()->format('y') + 1).'/'.str_pad((string) (DB::table('invoices')->max('id') + 1), 5, '0', STR_PAD_LEFT);
        DB::table('invoices')->insert([
            'school_id' => $data['school_id'],
            'invoice_number' => $num,
            'description' => $data['description'],
            'amount' => $data['amount'],
            'tax_amount' => 0,
            'total_amount' => $data['amount'],
            'paid_amount' => 0,
            'status' => 'Pending',
            'issued_at' => now()->toDateString(),
            'due_at' => $data['due_at'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->activity("Created platform invoice {$num}");
        return back()->with('status', "Invoice {$num} created.");
    }

    public function templates(Request $request)
    {
        $activeCat = $request->query('category');
        $q = trim((string) $request->query('q', ''));
        $all = DB::table('ready_templates')->get();
        $totalCount = $all->count();
        $categories = $all->groupBy('category')->map->count()->sortKeys();

        $query = DB::table('ready_templates');
        if ($activeCat) $query->where('category', $activeCat);
        if ($q !== '') $query->whereLike('title', "%{$q}%");
        $templates = $query->orderByDesc('id')->paginate(12)->withQueryString();

        return view('platform.templates', compact('templates', 'categories', 'totalCount', 'activeCat'));
    }

    public function templateCreate()
    {
        return view('platform.templates-edit', ['template' => null]);
    }

    public function templateEdit(int $id)
    {
        $template = DB::table('ready_templates')->find($id) ?? abort(404);
        return view('platform.templates-edit', compact('template'));
    }

    public function templateDesigner(Request $request)
    {
        $template = $request->integer('id') > 0 ? DB::table('ready_templates')->find($request->integer('id')) : null;
        return view('platform.templates-designer', compact('template'));
    }

    public function templateSave(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer|exists:ready_templates,id',
            'title' => 'required|string|max:150',
            'category' => 'required|string|max:80',
            'accent_color' => 'nullable|string|max:20',
            'preview_text' => 'nullable|string|max:255',
            'content_html' => 'nullable|string',
            'design_json' => 'nullable|string',
            'thumbnail' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $existing = !empty($data['id']) ? DB::table('ready_templates')->find($data['id']) : null;
        $thumbPath = $existing?->thumbnail_path;
        if ($request->hasFile('thumbnail')) {
            $thumbPath = '/storage/' . $request->file('thumbnail')->store('template-thumbnails', 'public');
        }

        $payload = [
            'title' => $data['title'],
            'category' => $data['category'],
            'accent_color' => $data['accent_color'] ?? $existing?->accent_color ?? '#0ea5e9',
            'preview_text' => $data['preview_text'] ?? $existing?->preview_text ?? 'Custom platform template',
            'thumbnail_path' => $thumbPath,
            'content_html' => $data['content_html'] ?? $existing?->content_html,
            'design_json' => $data['design_json'] ?? $existing?->design_json,
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('ready_templates')->where('id', $existing->id)->update($payload);
            $this->activity("Updated template: {$data['title']}");
            return redirect()->route('platform.templates')->with('status', "Template '{$data['title']}' updated.");
        }

        DB::table('ready_templates')->insert($payload + ['is_locked' => false, 'created_at' => now()]);
        $this->activity("Added template: {$data['title']}");
        return redirect()->route('platform.templates')->with('status', "Template '{$data['title']}' added.");
    }

    public function templateDelete(int $id)
    {
        DB::table('ready_templates')->where('id', $id)->delete();
        return redirect()->route('platform.templates')->with('status', 'Template deleted.');
    }

    public function settings(Request $request)
    {
        $section = $request->query('section', 'overview');
        $settings = DB::table('platform_settings')->pluck('value', 'key')->toArray();
        $schools = DB::table('schools')->orderBy('name')->limit(10)->get();
        $roles = DB::table('roles')->orderBy('id')->get();
        $permissions = DB::table('permissions')->orderBy('group')->orderBy('id')->get()->groupBy('group');
        $rolePermMap = DB::table('role_permissions')->get()->groupBy('role_id')->map(fn ($items) => $items->pluck('permission_id')->all())->toArray();
        return view('platform.settings', compact('settings', 'section', 'schools', 'roles', 'permissions', 'rolePermMap'));
    }

    public function saveRolePermissions(Request $request)
    {
        $data = $request->validate([
            'role_id' => 'required|exists:roles,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);
        $targetRole = DB::table('roles')->find($data['role_id']) ?? abort(404);
        if ($targetRole->slug === 'super-admin' && $targetRole->is_system) {
            abort(403, 'Owner (Super Admin) role permissions are read-only.');
        }

        $permIds = array_values(array_unique(array_map('intval', $data['permissions'] ?? [])));
        $this->assertDelegationAllowed($targetRole, $permIds, $targetRole->scope);

        DB::transaction(function () use ($data, $permIds) {
            DB::table('role_permissions')->where('role_id', $data['role_id'])->delete();
            foreach ($permIds as $pid) {
                DB::table('role_permissions')->insert(['role_id' => $data['role_id'], 'permission_id' => $pid]);
            }
        });

        $this->activity("Updated permissions for role: {$targetRole->name}");
        return back()->with('status', "Permissions updated for {$targetRole->name}.");
    }

    public function createRole(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80|unique:roles,name',
            'scope' => ['required', Rule::in(['platform', 'school'])],
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $reservedNames = ['super admin', 'platform owner', 'root', 'school admin', 'branch admin', 'group admin', 'teacher', 'accountant', 'student / parent'];
        $baseSlug = \Illuminate\Support\Str::slug($data['name']) ?: 'custom-role';
        $reservedSlugs = ['super-admin', 'platform-owner', 'root', 'school-admin', 'branch-admin', 'teacher', 'accountant', 'student-parent'];
        if (in_array(mb_strtolower(trim($data['name'])), $reservedNames, true) || in_array($baseSlug, $reservedSlugs, true)) {
            return back()->withErrors(['name' => 'This role name is reserved for a core system role.']);
        }

        $permIds = array_map('intval', $data['permissions'] ?? []);
        $this->assertDelegationAllowed(null, $permIds, $data['scope']);

        $slug = $baseSlug;
        if (DB::table('roles')->where('slug', $slug)->exists()) {
            $slug .= '-' . rand(10, 99);
        }

        $roleId = DB::table('roles')->insertGetId([
            'name' => $data['name'],
            'slug' => $slug,
            'scope' => $data['scope'],
            'is_system' => false,
            'description' => $data['description'] ?? 'Custom role',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($permIds as $pid) {
            DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $pid]);
        }

        $this->activity("Created custom role: {$data['name']}");
        return back()->with('status', "Role '{$data['name']}' created with " . count($permIds) . ' permissions.');
    }

    public function deleteRole(Request $request, int $id)
    {
        $role = DB::table('roles')->find($id) ?? abort(404);
        $protected = ['super-admin', 'school-admin', 'branch-admin', 'teacher', 'accountant', 'student-parent'];
        if ($role->is_system || in_array($role->slug, $protected, true)) {
            return back()->withErrors(['roles' => "Core role '{$role->name}' cannot be deleted."]);
        }
        if (!Auth::user()->isSuperAdmin() && $role->scope === 'platform') {
            abort(403, 'Delegated managers cannot delete platform-scoped roles.');
        }

        $inUseCount = User::where('role_id', $id)->orWhere('role', $role->name)->count();
        $reassignId = $request->integer('reassign_role_id');

        if ($inUseCount > 0) {
            if (!$reassignId || $reassignId === $id) {
                return back()->withErrors([
                    'roles' => "Role '{$role->name}' is assigned to {$inUseCount} user(s). Select a replacement role to reassign them before deleting.",
                ]);
            }
            $replacement = DB::table('roles')->find($reassignId);
            if (!$replacement) {
                return back()->withErrors(['roles' => 'Selected replacement role was not found.']);
            }
            $this->assertDelegationAllowed($replacement, null, $replacement->scope);

            DB::transaction(function () use ($id, $role, $replacement) {
                User::where('role_id', $id)
                    ->orWhere('role', $role->name)
                    ->update([
                        'role_id' => $replacement->id,
                        'role' => $replacement->name,
                    ]);
                DB::table('role_permissions')->where('role_id', $id)->delete();
                DB::table('roles')->where('id', $id)->delete();
            });

            $this->activity("Deleted role '{$role->name}' and reassigned {$inUseCount} user(s) to '{$replacement->name}'");
            return back()->with('status', "Role '{$role->name}' deleted and {$inUseCount} user(s) reassigned to '{$replacement->name}'.");
        }

        DB::transaction(function () use ($id) {
            DB::table('role_permissions')->where('role_id', $id)->delete();
            DB::table('roles')->where('id', $id)->delete();
        });

        $this->activity("Deleted custom role: {$role->name}");
        return back()->with('status', "Role '{$role->name}' deleted.");
    }

    private function assertDelegationAllowed(?object $targetRole, ?array $requestedPermIds, string $scope): void
    {
        $actor = Auth::user();
        if ($actor && $actor->isSuperAdmin()) {
            return;
        }

        if ($targetRole && $targetRole->slug === 'super-admin' && $targetRole->is_system) {
            abort(403, 'Only Super Admin can manage the Super Admin role.');
        }
        if ($scope === 'platform' || ($targetRole && $targetRole->scope === 'platform')) {
            abort(403, 'Delegated managers can only manage school-scoped roles.');
        }

        $actorPermIds = DB::table('permissions')
            ->whereIn('slug', $actor ? $actor->rolePermissions() : [])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $checkIds = $requestedPermIds ?? ($targetRole
            ? DB::table('role_permissions')->where('role_id', $targetRole->id)->pluck('permission_id')->map(fn ($id) => (int) $id)->all()
            : []);

        if (!empty(array_diff($checkIds, $actorPermIds))) {
            abort(403, 'You cannot grant or assign permissions you do not hold.');
        }
    }

    public function settingsGeneral(Request $request)
    {
        $tab = $request->query('tab', 'general-branding');
        $settings = DB::table('platform_settings')->pluck('value', 'key')->toArray();
        return view('platform.settings-general', compact('settings', 'tab'));
    }

    public function settingsSave(Request $request)
    {
        $toggleKeys = array_filter(explode(',', (string) $request->input('_toggles', '')));
        foreach ($toggleKeys as $tk) {
            $oldVal = DB::table('platform_settings')->where('key', $tk)->value('value');
            $newVal = $request->has($tk) ? '1' : '0';
            if ((string) $oldVal !== $newVal) {
                DB::table('settings_history')->insert([
                    'setting_key' => $tk, 'old_value' => $oldVal, 'new_value' => $newVal,
                    'changed_by' => Auth::user()?->name ?? 'Super Admin',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('platform_settings')->updateOrInsert(
                ['key' => $tk],
                ['value' => $newVal, 'updated_at' => now()]
            );
        }
        foreach ($request->except(['_token', '_toggles', '_section']) as $key => $value) {
            $stored = is_array($value) ? json_encode($value) : (string) $value;
            $oldVal = DB::table('platform_settings')->where('key', $key)->value('value');
            if ((string) $oldVal !== $stored) {
                DB::table('settings_history')->insert([
                    'setting_key' => $key, 'old_value' => $oldVal, 'new_value' => $stored,
                    'changed_by' => Auth::user()?->name ?? 'Super Admin',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('platform_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $stored, 'updated_at' => now()]
            );
        }
        $this->activity('Updated platform settings ('.($request->input('_section', 'general')).')');
        return back()->with('status', 'Settings saved successfully.');
    }

    public function comms()
    {
        $transactions = DB::table('comms_transactions')
            ->leftJoin('schools', 'schools.id', '=', 'comms_transactions.school_id')
            ->select('comms_transactions.*', 'schools.name as school_name')
            ->latest('comms_transactions.id')
            ->get();
        $balanceCredits = (int) DB::table('comms_transactions')->sum('credits');
        $schools = DB::table('schools')->orderBy('name')->get();
        return view('platform.comms', compact('transactions', 'balanceCredits', 'schools'));
    }

    public function commsTopup(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'nullable|exists:schools,id',
            'channel' => ['required', Rule::in(['SMS', 'WhatsApp', 'Email'])],
            'credits' => 'required|integer|min:100',
            'amount' => 'required|numeric|min:0',
            'description' => 'required|string|max:255',
        ]);
        DB::table('comms_transactions')->insert([
            'school_id' => !empty($data['school_id']) ? $data['school_id'] : null,
            'channel' => $data['channel'],
            'type' => 'Credit',
            'amount' => $data['amount'],
            'credits' => $data['credits'],
            'description' => $data['description'],
            'created_at' => now(),
        ]);
        $this->activity("Credited {$data['credits']} {$data['channel']} credits");
        return back()->with('status', "Added {$data['credits']} {$data['channel']} credits.");
    }

    public function apiDocs()
    {
        return view('platform.api-docs');
    }

    public function tickets()
    {
        $tickets = DB::table('support_tickets')
            ->leftJoin('schools', 'schools.id', '=', 'support_tickets.school_id')
            ->select('support_tickets.*', 'schools.name as school_name')
            ->latest('support_tickets.id')
            ->get();
        $schools = DB::table('schools')->orderBy('name')->get();
        return view('platform.tickets', compact('tickets', 'schools'));
    }

    public function ticketSave(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'nullable|exists:schools,id',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
            'priority' => ['required', Rule::in(['Low', 'Medium', 'High', 'Urgent'])],
        ]);
        DB::table('support_tickets')->insert($data + [
            'status' => 'Open',
            'assigned_to' => Auth::user()->name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->activity("Created support ticket: {$data['subject']}");
        return back()->with('status', 'Support ticket created.');
    }

    public function ticketReply(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['Open', 'In Progress', 'Resolved', 'Closed'])],
            'reply' => 'required|string|max:5000',
        ]);
        DB::table('support_tickets')->where('id', $id)->update([
            'status' => $data['status'],
            'reply' => $data['reply'],
            'updated_at' => now(),
        ]);
        $this->activity("Updated support ticket #{$id}");
        return back()->with('status', "Ticket #{$id} updated.");
    }

    // ─── PLATFORM REPORTS (7 DEDICATED MODULES) ──────────────────────────────────
    public function reportLoginLogs(Request $request)
    {
        $query = DB::table('login_logs')
            ->leftJoin('schools', 'schools.id', '=', 'login_logs.school_id')
            ->select('login_logs.*', 'schools.name as school_name');

        if ($request->filled('school_id')) $query->where('login_logs.school_id', $request->integer('school_id'));
        if ($request->filled('role')) $query->where('login_logs.role', $request->query('role'));
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($sub) => $sub->whereLike('login_logs.user_name', "%{$q}%")->orWhereLike('login_logs.user_email', "%{$q}%")->orWhereLike('login_logs.ip_address', "%{$q}%"));
        }
        if ($request->filled('from')) $query->whereDate('login_logs.created_at', '>=', $request->query('from'));
        if ($request->filled('to')) $query->whereDate('login_logs.created_at', '<=', $request->query('to'));

        if ($request->query('export') === 'csv') {
            $rows = $query->latest('login_logs.id')->get();
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Date', 'User', 'Email', 'Role', 'School', 'IP', 'Device']);
                foreach ($rows as $r) fputcsv($out, [$r->created_at, $r->user_name, $r->user_email, $r->role, $r->school_name ?? 'PLATFORM HQ', $r->ip_address, $r->device]);
                fclose($out);
            }, 'login-logs.csv', ['Content-Type' => 'text/csv']);
        }

        $logs = $query->latest('login_logs.id')->paginate(20)->withQueryString();
        $schools = DB::table('schools')->orderBy('name')->get();
        return view('platform.reports.login-logs', compact('logs', 'schools'));
    }

    public function reportLoginLogsClear()
    {
        abort_unless(Auth::user()?->hasPermission('reports.login-logs.clear'), 403);
        DB::table('login_logs')->truncate();
        $this->activity('Cleared login logs');
        return back()->with('status', 'Login logs cleared.');
    }

    public function reportSchoolsUsage(Request $request)
    {
        $sid = \App\Support\SchoolContext::resolve(Auth::user());
        $query = DB::table('schools')
            ->leftJoin('plans', 'plans.id', '=', 'schools.plan_id')
            ->when($sid, fn ($q) => $q->where('schools.id', $sid))
            ->select('schools.*', 'plans.name as plan_name');

        if ($request->filled('status')) $query->where('schools.status', $request->query('status'));
        if ($request->filled('plan_id')) $query->where('schools.plan_id', $request->integer('plan_id'));
        if ($request->query('expiry') === '30') {
            $query->whereBetween('schools.subscription_ends_at', [now()->toDateString(), now()->addDays(30)->toDateString()]);
        } elseif ($request->query('expiry') === 'expired') {
            $query->where('schools.subscription_ends_at', '<', now()->toDateString());
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($sub) => $sub->whereLike('schools.name', "%{$q}%")->orWhereLike('schools.email', "%{$q}%"));
        }

        $collectedExpr = \App\Support\InvoiceBilling::collectedSql('invoices');
        $rows = $query->orderBy('schools.id')->get()->map(function ($s) use ($collectedExpr) {
            $s->students_count = DB::table('students')->where('school_id', $s->id)->whereNull('deleted_at')->count();
            $s->staff_count = DB::table('staff')->where('school_id', $s->id)->count();
            $s->classes_count = DB::table('classes')->where('school_id', $s->id)->count();
            $s->ltv_revenue = (float) DB::table('invoices')->where('school_id', $s->id)->whereIn('status', ['Paid', 'Partial'])->selectRaw("COALESCE(SUM({$collectedExpr}), 0) as total")->value('total');
            return $s;
        });

        $plans = DB::table('plans')->orderBy('price')->get();
        return view('platform.reports.schools-usage', compact('rows', 'plans'));
    }

    public function reportFeeCollections(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);
        if (!$user?->hasPermission('module.fees')) {
            abort(403, 'You do not have permission to view fee collections.');
        }

        $baseQuery = DB::table('fees')
            ->join('students', 'students.id', '=', 'fees.student_id')
            ->join('schools', 'schools.id', '=', 'fees.school_id')
            ->whereNull('students.deleted_at')
            ->when($sid, fn ($q) => $q->where('fees.school_id', $sid));

        if (!$sid && $request->filled('school_id')) {
            $baseQuery->where('fees.school_id', $request->integer('school_id'));
        }
        if ($request->filled('status')) {
            $baseQuery->where('fees.status', $request->query('status'));
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $baseQuery->where(fn ($sub) => $sub->whereLike('students.name', "%{$q}%")
                ->orWhereLike('students.admission', "%{$q}%")
                ->orWhereLike('fees.name', "%{$q}%"));
        }

        $collectedSql = \App\Support\FeeDiscountHelper::collectedSql('fees');
        $netPaySql = \App\Support\FeeDiscountHelper::netPayableSql('fees');
        $totalCollected = (float) (clone $baseQuery)->where('fees.status', 'Paid')->selectRaw("COALESCE(SUM({$collectedSql}), 0) as total")->value('total');
        $totalPending = (float) (clone $baseQuery)->where('fees.status', 'Pending')->selectRaw("COALESCE(SUM({$netPaySql}), 0) as total")->value('total');

        $collections = (clone $baseQuery)
            ->select('fees.*', 'students.name as student_name', 'students.admission', 'schools.name as school_name')
            ->latest('fees.id')
            ->paginate(25)
            ->withQueryString();

        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();
        return view('platform.reports.fee-collections', compact('collections', 'schools', 'totalCollected', 'totalPending'));
    }

    public function reportIncomeExpense(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);
        if (!$user?->hasPermission('module.fees') && !$user?->hasPermission('module.accounts_ledger')) {
            abort(403, 'You do not have permission to view income & expense reports.');
        }

        $start = trim((string) $request->query('start', ''));
        $end = trim((string) $request->query('end', ''));
        $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) ? $start : '';
        $end = preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) ? $end : '';

        $schoolsQuery = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name');
        if (!$sid && $request->filled('school_id')) {
            $schoolsQuery->where('id', $request->integer('school_id'));
        }

        $collectedSql = \App\Support\FeeDiscountHelper::collectedSql('fees');
        $netPaySql = \App\Support\FeeDiscountHelper::netPayableSql('fees');
        $summaryRows = $schoolsQuery->get()->map(function ($s) use ($start, $end, $collectedSql, $netPaySql) {
            $paid = DB::table('fees')
                ->join('students', 'students.id', '=', 'fees.student_id')
                ->whereNull('students.deleted_at')
                ->where('fees.school_id', $s->id)
                ->where('fees.status', 'Paid');
            $pend = DB::table('fees')
                ->join('students', 'students.id', '=', 'fees.student_id')
                ->whereNull('students.deleted_at')
                ->where('fees.school_id', $s->id)
                ->where('fees.status', 'Pending');

            $ledgerIn = DB::table('accounts_ledger')->where('school_id', $s->id)->where('entry_type', 'Income');
            $ledgerOut = DB::table('accounts_ledger')->where('school_id', $s->id)->where('entry_type', 'Expense');

            if ($start !== '') {
                $paid->whereDate('fees.day', '>=', $start);
                $pend->whereDate('fees.day', '>=', $start);
                $ledgerIn->whereDate('entry_date', '>=', $start);
                $ledgerOut->whereDate('entry_date', '>=', $start);
            }
            if ($end !== '') {
                $paid->whereDate('fees.day', '<=', $end);
                $pend->whereDate('fees.day', '<=', $end);
                $ledgerIn->whereDate('entry_date', '<=', $end);
                $ledgerOut->whereDate('entry_date', '<=', $end);
            }

            $s->fee_collected = (float) $paid->selectRaw("COALESCE(SUM({$collectedSql}), 0) as total")->value('total');
            $s->ledger_income = (float) $ledgerIn->sum('amount');
            $s->income = $s->fee_collected + $s->ledger_income;
            $s->expense = (float) $ledgerOut->sum('amount');
            $s->net_balance = $s->income - $s->expense;
            $s->pending = (float) $pend->selectRaw("COALESCE(SUM({$netPaySql}), 0) as total")->value('total');
            $s->students_count = DB::table('students')->where('school_id', $s->id)->whereNull('deleted_at')->count();
            return $s;
        });

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($summaryRows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['School', 'Fee Collected', 'Ledger Income', 'Total Income', 'Total Expense', 'Net Balance', 'Pending / Due', 'Active Students']);
                foreach ($summaryRows as $r) {
                    fputcsv($out, [
                        $r->name,
                        number_format($r->fee_collected, 2, '.', ''),
                        number_format($r->ledger_income, 2, '.', ''),
                        number_format($r->income, 2, '.', ''),
                        number_format($r->expense, 2, '.', ''),
                        number_format($r->net_balance, 2, '.', ''),
                        number_format($r->pending, 2, '.', ''),
                        $r->students_count,
                    ]);
                }
                fclose($out);
            }, 'income-expense-report.csv', ['Content-Type' => 'text/csv']);
        }

        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();
        return view('platform.reports.income-expense', compact('summaryRows', 'schools', 'start', 'end'));
    }

    public function reportAttendanceTrends(Request $request)
    {
        $user = Auth::user();
        $sid = \App\Support\SchoolContext::resolve($user);
        if (!$user?->hasPermission('module.attendance')) {
            abort(403, 'You do not have permission to view attendance trends.');
        }

        $rawDate = trim((string) $request->query('date', ''));
        $auditDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)
            ? $rawDate
            : now('Asia/Kolkata')->toDateString();

        $filterSid = $sid ?: ($request->filled('school_id') ? $request->integer('school_id') : null);

        $anchor = \Illuminate\Support\Carbon::parse($auditDate);
        $trendSeries = [];
        for ($i = 29; $i >= 0; $i--) {
            $d = $anchor->copy()->subDays($i)->toDateString();
            $cnt = DB::table('attendance')
                ->join('students', 'students.id', '=', 'attendance.student_id')
                ->whereNull('students.deleted_at')
                ->when($filterSid, fn ($q) => $q->where('attendance.school_id', $filterSid))
                ->where('attendance.day', $d)
                ->where('attendance.status', 'Present')
                ->count();
            $trendSeries[] = ['label' => substr($d, 5), 'value' => $cnt];
        }

        $breakdown = DB::table('schools')
            ->when($filterSid, fn ($q) => $q->where('id', $filterSid))
            ->orderBy('id')
            ->get()
            ->map(function ($s) use ($auditDate) {
                $s->total_students = DB::table('students')->where('school_id', $s->id)->whereNull('deleted_at')->count();
                $s->present_students = DB::table('attendance')
                    ->join('students', 'students.id', '=', 'attendance.student_id')
                    ->whereNull('students.deleted_at')
                    ->where('attendance.school_id', $s->id)
                    ->where('attendance.day', $auditDate)
                    ->where('attendance.status', 'Present')
                    ->count();
                $s->marked_students = DB::table('attendance')
                    ->join('students', 'students.id', '=', 'attendance.student_id')
                    ->whereNull('students.deleted_at')
                    ->where('attendance.school_id', $s->id)
                    ->where('attendance.day', $auditDate)
                    ->count();
                $s->staff_count = DB::table('staff')->where('school_id', $s->id)->count();
                return $s;
            });

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($breakdown, $auditDate) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Audit Date', 'School', 'Present Students', 'Marked Students', 'Total Active Students', 'Staff', 'Presence %']);
                foreach ($breakdown as $b) {
                    $pct = $b->total_students ? round(($b->present_students / $b->total_students) * 100, 1) : 0;
                    fputcsv($out, [$auditDate, $b->name, $b->present_students, $b->marked_students, $b->total_students, $b->staff_count, $pct . '%']);
                }
                fclose($out);
            }, "attendance-trends-{$auditDate}.csv", ['Content-Type' => 'text/csv']);
        }

        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();
        return view('platform.reports.attendance-trends', compact('auditDate', 'trendSeries', 'breakdown', 'schools'));
    }

    public function reportEngagementAudit()
    {
        $sid = \App\Support\SchoolContext::resolve(Auth::user());
        $audits = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('id')->get()->map(function ($s) {
            $academic = DB::table('classes')->where('school_id', $s->id)->count()
                + DB::table('students')->where('school_id', $s->id)->whereNull('deleted_at')->count()
                + DB::table('exams')->where('school_id', $s->id)->count();
            $comm = DB::table('notices')->where('school_id', $s->id)->count()
                + DB::table('comms_logs')->where('school_id', $s->id)->count();
            $logistics = DB::table('library')->where('school_id', $s->id)->count()
                + DB::table('transport')->where('school_id', $s->id)->count()
                + DB::table('fees')->where('school_id', $s->id)->count();

            $s->academic = $academic;
            $s->communication = $comm;
            $s->logistics = $logistics;
            $s->score = min(100, ($academic > 0 ? 35 : 0) + ($comm > 0 ? 30 : 0) + ($logistics > 0 ? 35 : 0));
            return $s;
        })->sortByDesc('score')->values();

        return view('platform.reports.engagement-audit', compact('audits'));
    }

    public function reportCommunications(Request $request)
    {
        $sid = \App\Support\SchoolContext::resolve(Auth::user());
        $query = DB::table('comms_logs')
            ->leftJoin('schools', 'schools.id', '=', 'comms_logs.school_id')
            ->when($sid, fn ($q) => $q->where('comms_logs.school_id', $sid))
            ->select('comms_logs.*', 'schools.name as school_name');

        if (!$sid && $request->filled('school_id')) $query->where('comms_logs.school_id', $request->integer('school_id'));
        if ($request->filled('channel')) $query->where('comms_logs.channel', $request->query('channel'));
        if ($request->filled('status')) $query->where('comms_logs.status', $request->query('status'));
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($sub) => $sub->whereLike('comms_logs.recipient', "%{$q}%")->orWhereLike('comms_logs.subject', "%{$q}%"));
        }

        if ($request->query('export') === 'csv') {
            $rows = $query->latest('comms_logs.id')->get();
            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Date', 'School', 'Channel', 'Recipient', 'Status', 'Subject']);
                foreach ($rows as $r) fputcsv($out, [$r->created_at, $r->school_name ?? 'Platform', $r->channel, $r->recipient, $r->status, $r->subject]);
                fclose($out);
            }, 'communications.csv', ['Content-Type' => 'text/csv']);
        }

        $totalSent = DB::table('comms_logs')->when($sid, fn ($q) => $q->where('school_id', $sid))->where('status', 'Sent')->count();
        $totalFailed = DB::table('comms_logs')->when($sid, fn ($q) => $q->where('school_id', $sid))->where('status', 'Failed')->count();
        $byChannel = DB::table('comms_logs')->when($sid, fn ($q) => $q->where('school_id', $sid))->selectRaw('channel, COUNT(*) as total')->groupBy('channel')->pluck('total', 'channel')->toArray();

        $logs = $query->latest('comms_logs.id')->paginate(20)->withQueryString();
        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();
        return view('platform.reports.communications', compact('logs', 'schools', 'totalSent', 'totalFailed', 'byChannel'));
    }
}


