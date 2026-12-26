<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ErpController extends Controller
{
    public function setup(Request $request)
    {
        abort_unless($this->setupAvailable($request), 404);
        return view('erp.setup');
    }

    public function register(Request $request)
    {
        abort_unless($this->setupAvailable($request), 404);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'The password exceeds the maximum byte length.']);
        }

        Cache::store('database')->lock('erp-first-administrator', 10)->block(5, function () use ($request, $data) {
            abort_unless($this->setupAvailable($request), 404);
            Auth::login(User::create($data));
            $request->session()->regenerate();
            $this->activity('Administrator account created');
        });

        return redirect()->route('dashboard');
    }

    private function setupAvailable(Request $request): bool
    {
        return app()->environment('local')
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && !User::exists();
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email or password is incorrect.']);
        }
        $user = Auth::user();
        if ($err = \App\Support\SchoolContext::statusError($user)) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => $err]);
        }
        $request->session()->regenerate();
        $this->recordLoginLog($user, $request);
        $this->activity('Signed in');
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function setLocale(Request $request)
    {
        $supported = \App\Http\Middleware\SetErpLocale::SUPPORTED;
        $locale = in_array($request->input('locale'), $supported, true) ? $request->input('locale') : 'en';
        $request->session()->put('erp_locale', $locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        return back()->withCookie(cookie('erp_locale', $locale, 60 * 24 * 365))->with('status', __('Language updated.'));
    }

    public function setTheme(Request $request)
    {
        $themes = ['default', 'ocean', 'royal', 'emerald', 'sunset', 'rose'];
        $response = back();
        if ($request->filled('theme')) {
            $theme = in_array($request->input('theme'), $themes, true) ? $request->input('theme') : 'default';
            $request->session()->put('erp_theme', $theme);
            $response->withCookie(cookie('erp_theme', $theme, 60 * 24 * 365));
        }
        if ($request->filled('mode')) {
            $mode = $request->input('mode') === 'dark' ? 'dark' : 'light';
            $request->session()->put('erp_mode', $mode);
            $response->withCookie(cookie('erp_mode', $mode, 60 * 24 * 365));
        }
        return $response->with('status', __('Theme updated.'));
    }

    public function markNotificationsRead(Request $request)
    {
        $maxId = (int) (DB::table('erp_activity')->max('id') ?? 0);
        $request->session()->put('notif_last_read_id', $maxId);
        return back()->withCookie(cookie('notif_last_read_id', (string) $maxId, 60 * 24 * 365));
    }

    public function dashboard()
    {
        $stats = $this->stats();
        $activity = DB::table('erp_activity')->latest('id')->limit(7)->get();
        $schools = DB::table('schools')->latest('id')->limit(5)->get();
        $fees = DB::table('fees')->join('students', 'students.id', '=', 'fees.student_id')
            ->where('fees.status', 'Pending')->orderBy('fees.day')->limit(5)
            ->get(['fees.name', 'fees.amount', 'fees.day', 'students.name as student']);
        return view('erp.dashboard', compact('stats', 'activity', 'schools', 'fees'));
    }

    public const DEMO_ACCOUNTS = [
        'Super Admin' => 'superadmin@example.com',
        'School Admin' => 'schooladmin@example.com',
        'Branch Admin' => 'branchadmin@example.com',
        'Teacher' => 'teacher@example.com',
        'Accountant' => 'accountant@example.com',
        'Student / Parent' => 'student@example.com',
    ];

    public static function demoLoginAvailable(): bool
    {
        if (! (app()->environment('local') || config('app.demo_login', true))) {
            return false;
        }

        return User::whereIn('email', array_values(self::DEMO_ACCOUNTS))->exists();
    }

    public function quickLogin(Request $request)
    {
        abort_unless(app()->environment('local') || config('app.demo_login', true), 404);
        $role = (string) $request->input('role');
        $email = self::DEMO_ACCOUNTS[$role] ?? null;
        $user = $email ? User::where('email', $email)->first() : null;
        abort_unless($user, 404, 'Explicit demo account not found.');
        if ($err = \App\Support\SchoolContext::statusError($user)) {
            return redirect()->route('login')->withErrors(['email' => $err]);
        }
        Auth::login($user);
        $request->session()->regenerate();
        $this->recordLoginLog($user, $request);
        $this->activity("Quick signed in as {$user->role}");
        return redirect()->route('dashboard');
    }

    public function showInvite(string $token)
    {
        $invite = $this->findValidInvite($token);
        abort_unless($invite, 404, 'This invitation link is invalid, already used, or expired.');
        return view('erp.invite', compact('invite', 'token'));
    }

    public function acceptInvite(Request $request, string $token)
    {
        $invite = $this->findValidInvite($token);
        abort_unless($invite, 404, 'This invitation link is invalid, already used, or expired.');

        $data = $request->validate([
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);

        $user = User::findOrFail($invite->user_id);
        if ($err = \App\Support\SchoolContext::statusError($user)) {
            return redirect()->route('login')->withErrors(['email' => $err]);
        }

        $password = \Illuminate\Support\Facades\Hash::make($data['password']);

        DB::transaction(function () use ($user, $invite, $password) {
            $acceptedAt = now();
            $claimed = DB::table('admin_invitations')
                ->where('id', $invite->id)
                ->whereNull('used_at')
                ->where('expires_at', '>', $acceptedAt)
                ->update(['used_at' => $acceptedAt, 'updated_at' => $acceptedAt]);
            abort_unless($claimed === 1, 404, 'This invitation link is invalid, already used, or expired.');

            $user->forceFill([
                'password' => $password,
                'remember_token' => null,
            ])->save();

            DB::table('erp_activity')->insert([
                'actor' => $user->name,
                'event' => "Activated School Admin account via invitation ({$invite->school_name})",
                'created_at' => $acceptedAt,
            ]);
        }, 3);

        return redirect()->route('login')->with('status', 'Password set successfully. Please sign in with your email and new password.');
    }

    private function recordLoginLog(User $user, Request $request): void
    {
        $roleLabel = strtoupper((string) ($user->role ?? 'USER'));
        if ($roleLabel === 'SUPER ADMIN') {
            $roleLabel = 'SUPERADMIN';
        }

        DB::table('login_logs')->insert([
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'role' => $roleLabel,
            'ip_address' => $request->ip() ?: '127.0.0.1',
            'location' => 'Local',
            'device' => \Illuminate\Support\Str::limit((string) ($request->userAgent() ?: 'Web Browser'), 250),
            'created_at' => now(),
        ]);
    }

    private function findValidInvite(string $token): ?object
    {
        $hash = hash('sha256', $token);
        return DB::table('admin_invitations')
            ->join('schools', 'schools.id', '=', 'admin_invitations.school_id')
            ->where('admin_invitations.token_hash', $hash)
            ->whereNull('admin_invitations.used_at')
            ->where('admin_invitations.expires_at', '>', now())
            ->select('admin_invitations.*', 'schools.name as school_name')
            ->first();
    }

    private function scopedSchoolId(): ?int
    {
        return \App\Support\SchoolContext::resolve();
    }

    private function authorizeModule(string $module, bool $write = false): void
    {
        $user = Auth::user();
        $perm = $module === 'schools' ? 'platform.schools' : "module.{$module}";
        abort_unless($user && $user->hasPermission($perm), 403);
        if ($write) {
            abort_unless($user->hasPermission('records.write'), 403);
        }
    }

    public function reports()
    {
        $user = Auth::user();
        abort_unless($user?->hasPermission('reports.view'), 403);
        $sid = $this->scopedSchoolId();
        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();
        $students = $user->hasPermission('module.students')
            ? DB::table('students')->when($sid, fn ($q) => $q->where('school_id', $sid))->whereNull('deleted_at')->selectRaw('school_id, count(*) as total')->groupBy('school_id')->pluck('total', 'school_id')
            : collect();
        $collectedSql = \App\Support\FeeDiscountHelper::collectedSql('fees');
        $netPaySql = \App\Support\FeeDiscountHelper::netPayableSql('fees');
        $fees = $user->hasPermission('module.fees')
            ? DB::table('fees')->when($sid, fn ($q) => $q->where('school_id', $sid))->selectRaw("school_id, status, COALESCE(SUM(CASE WHEN status = 'Paid' THEN {$collectedSql} ELSE {$netPaySql} END), 0) as total")->groupBy('school_id', 'status')->get()->groupBy('school_id')
            : collect();
        return view('erp.reports', compact('schools', 'students', 'fees'));
    }

    private function stats(): array
    {
        return [
            'schools' => DB::table('schools')->count(),
            'students' => DB::table('students')->where('status', 'Enrolled')->count(),
            'staff' => DB::table('staff')->count(),
            'fees' => DB::table('fees')->where('status', 'Pending')->sum('amount'),
            'paid' => DB::table('fees')->where('status', 'Paid')->sum('amount'),
            'attendance' => DB::table('attendance')->where('day', today('Asia/Kolkata')->toDateString())->pluck('status')->countBy(),
        ];
    }

    private function definition(string $module): array
    {
        return config('erp')[$module] ?? abort(404);
    }

    private function references(array $fields): array
    {
        $references = [];
        $sid = $this->scopedSchoolId();
        foreach ($fields as $field => [, $type]) {
            $cleanType = is_string($type) && str_starts_with($type, '?') ? substr($type, 1) : $type;
            if (is_string($cleanType) && str_starts_with($cleanType, '@')) {
                $table = substr($cleanType, 1);
                $q = DB::table($table);
                if ($sid) {
                    if ($table === 'schools') $q->where('id', $sid);
                    elseif (\Illuminate\Support\Facades\Schema::hasColumn($table, 'school_id')) $q->where('school_id', $sid);
                }
                if ($table === 'students') {
                    $q->whereNull('deleted_at');
                }
                $references[$field] = $q->orderBy($table === 'schools' ? 'name' : 'id')->get()->keyBy('id');
            }
        }
        return $references;
    }

    private function records(Request $request, string $module, array $fields)
    {
        $query = DB::table($module)->latest('id');
        if ($module === 'students') {
            $query->whereNull('deleted_at');
        }
        $sid = $this->scopedSchoolId();
        if (isset($fields['school_id'])) {
            if ($sid) {
                $query->where('school_id', $sid);
            } elseif ($request->integer('school') > 0) {
                $query->where('school_id', $request->integer('school'));
            }
        }
        $linkedIds = Auth::user()?->linkedStudentIds();
        if ($linkedIds !== null) {
            if ($module === 'students') {
                empty($linkedIds) ? $query->whereRaw('1 = 0') : $query->whereIn('id', $linkedIds);
            } elseif (isset($fields['student_id'])) {
                empty($linkedIds) ? $query->whereRaw('1 = 0') : $query->whereIn('student_id', $linkedIds);
            } elseif (in_array($module, ['classes', 'timetable', 'exams', 'homework', 'lesson_plans', 'study_materials', 'online_exams', 'live_classes'], true)) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                if ($module === 'classes') {
                    empty($linkedClassIds) ? $query->whereRaw('1 = 0') : $query->whereIn('id', $linkedClassIds);
                } else {
                    empty($linkedClassIds) ? $query->whereRaw('1 = 0') : $query->whereIn('class_id', $linkedClassIds);
                }
                if ($module === 'online_exams') {
                    $query->where('status', '!=', 'Draft');
                }
            } elseif ($module === 'online_courses') {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                $query->where('status', 'Published')
                    ->where(function ($sub) use ($linkedClassIds) {
                        $sub->whereNull('class_id');
                        if (!empty($linkedClassIds)) {
                            $sub->orWhereIn('class_id', $linkedClassIds);
                        }
                    });
            } elseif ($module === 'chat_messages') {
                $participants = Auth::user()?->linkedParticipantNames() ?? [];
                empty($participants)
                    ? $query->whereRaw('1 = 0')
                    : $query->where(fn ($q) => $q->whereIn('sender_name', $participants)->orWhereIn('recipient_name', $participants));
            }
        }
        if ($module === 'inventory_items') {
            if ($request->boolean('low_stock')) {
                $query->whereColumn('quantity', '<=', 'reorder_level');
            }
            if ($request->filled('category')) {
                $query->where('category', trim((string) $request->query('category')));
            }
        }
        if ($module === 'students') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Enrolled', 'Inactive', 'Archived'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'staff' && $request->filled('position') && in_array($request->query('position'), ['Teacher', 'Administrator', 'Accountant', 'Support'], true)) {
            $query->where('position', $request->query('position'));
        }
        if ($module === 'timetable') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            if ($request->integer('staff_id') > 0) {
                $query->where('staff_id', $request->integer('staff_id'));
            }
            if ($request->filled('day') && in_array($request->query('day'), ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], true)) {
                $query->where('day', $request->query('day'));
            }
        }
        if ($module === 'attendance') {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'attendance.student_id')->whereNull('students.deleted_at'));
            if ($request->filled('day') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('day'))) {
                $query->whereDate('day', $request->query('day'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Present', 'Absent', 'Late', 'Excused'], true)) {
                $query->where('status', $request->query('status'));
            }
            if ($request->integer('class_id') > 0) {
                $cid = $request->integer('class_id');
                $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'attendance.student_id')->where('students.class_id', $cid)->whereNull('students.deleted_at'));
            }
        }
        if ($module === 'exams') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            $today = today('Asia/Kolkata')->toDateString();
            if ($request->query('time_filter') === 'upcoming') {
                $query->whereDate('day', '>=', $today);
            } elseif ($request->query('time_filter') === 'past') {
                $query->whereDate('day', '<', $today);
            }
        }
        if ($module === 'results') {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'results.student_id')->whereNull('students.deleted_at'));
            if ($request->integer('exam_id') > 0) {
                $query->where('exam_id', $request->integer('exam_id'));
            }
            if ($request->integer('class_id') > 0) {
                $cid = $request->integer('class_id');
                $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('exams')->whereColumn('exams.id', 'results.exam_id')->where('exams.class_id', $cid));
            }
        }
        if ($module === 'homework') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Assigned', 'Submitted', 'Graded'], true)) {
                $query->where('status', $request->query('status'));
            }
            if ($request->boolean('overdue')) {
                $query->where('status', 'Assigned')->whereDate('due_date', '<', today('Asia/Kolkata')->toDateString());
            }
        }
        if ($module === 'lesson_plans') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            if ($request->integer('staff_id') > 0) {
                $query->where('staff_id', $request->integer('staff_id'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Planned', 'In Progress', 'Completed'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'study_materials') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            if ($request->filled('material_type') && in_array($request->query('material_type'), ['PDF Notes', 'Video Link', 'Syllabus', 'Question Bank'], true)) {
                $query->where('material_type', $request->query('material_type'));
            }
        }
        if ($module === 'health_records') {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'health_records.student_id')->whereNull('students.deleted_at'));
            if ($request->filled('blood_group') && in_array($request->query('blood_group'), ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'], true)) {
                $query->where('blood_group', $request->query('blood_group'));
            }
            if ($request->integer('class_id') > 0) {
                $cid = $request->integer('class_id');
                $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'health_records.student_id')->where('students.class_id', $cid)->whereNull('students.deleted_at'));
            }
            if ($request->boolean('has_allergies')) {
                $query->whereNotNull('allergies')->whereRaw("TRIM(allergies) != ''");
            }
        }
        if ($module === 'ptm_meetings') {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'ptm_meetings.student_id')->whereNull('students.deleted_at'));
            if ($request->integer('staff_id') > 0) {
                $query->where('staff_id', $request->integer('staff_id'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Scheduled', 'Completed', 'Cancelled'], true)) {
                $query->where('status', $request->query('status'));
            }
            if ($request->filled('meeting_date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('meeting_date'))) {
                $query->whereDate('meeting_date', $request->query('meeting_date'));
            }
        }
        if ($module === 'chat_messages' && $request->filled('participant')) {
            $part = trim((string) $request->query('participant'));
            if ($part !== '') {
                $query->where(fn ($sub) => $sub->whereLike('sender_name', "%{$part}%")->orWhereLike('recipient_name', "%{$part}%"));
            }
        }
        if ($module === 'online_exams') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Draft', 'Published', 'Closed'], true)) {
                $query->where('status', $request->query('status'));
            }
            if ($request->filled('question_type') && in_array($request->query('question_type'), ['MCQ', 'True/False', 'Short Answer', 'Mixed'], true)) {
                $query->where('question_type', $request->query('question_type'));
            }
        }
        if ($module === 'competencies') {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'competencies.student_id')->whereNull('students.deleted_at'));
            if ($request->integer('class_id') > 0) {
                $cid = $request->integer('class_id');
                $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'competencies.student_id')->where('students.class_id', $cid)->whereNull('students.deleted_at'));
            }
            if ($request->filled('level') && in_array($request->query('level'), ['Emerging', 'Developing', 'Proficient', 'Exemplary'], true)) {
                $query->where('level', $request->query('level'));
            }
        }
        if ($module === 'osm_evaluations') {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'osm_evaluations.student_id')->whereNull('students.deleted_at'));
            if ($request->integer('exam_id') > 0) {
                $query->where('exam_id', $request->integer('exam_id'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Pending', 'Checked', 'Moderated'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'online_courses') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Draft', 'Published', 'Archived'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'live_classes') {
            if ($request->integer('class_id') > 0) {
                $query->where('class_id', $request->integer('class_id'));
            }
            if ($request->integer('staff_id') > 0) {
                $query->where('staff_id', $request->integer('staff_id'));
            }
            if ($request->filled('platform') && in_array($request->query('platform'), ['Google Meet', 'Zoom', 'Jitsi', 'MS Teams'], true)) {
                $query->where('platform', $request->query('platform'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Scheduled', 'Live', 'Completed'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'fees') {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'fees.student_id')->whereNull('students.deleted_at'));
            if ($request->integer('class_id') > 0) {
                $cid = $request->integer('class_id');
                $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'fees.student_id')->where('students.class_id', $cid)->whereNull('students.deleted_at'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Pending', 'Paid', 'Waived'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'library') {
            $avail = $request->query('availability');
            $issuedSub = "(SELECT COUNT(*) FROM library_issues WHERE library_issues.library_id = library.id AND library_issues.returned_at IS NULL)";
            if ($avail === 'available') {
                $query->whereRaw("library.copies > {$issuedSub}");
            } elseif ($avail === 'out') {
                $query->whereRaw("library.copies <= {$issuedSub}");
            }
        }
        if ($module === 'notices') {
            $today = today('Asia/Kolkata')->toDateString();
            if ($request->query('time_filter') === 'published') {
                $query->whereDate('day', '<=', $today);
            } elseif ($request->query('time_filter') === 'scheduled') {
                $query->whereDate('day', '>', $today);
            }
        }
        if ($module === 'leads') {
            if ($request->filled('source') && in_array($request->query('source'), ['Website', 'Walk-in', 'Referral', 'Social Media'], true)) {
                $query->where('source', $request->query('source'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['New', 'Contacted', 'Visited', 'Converted', 'Closed'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'surveys') {
            if ($request->filled('audience') && in_array($request->query('audience'), ['Parents', 'Students', 'Staff'], true)) {
                $query->where('audience', $request->query('audience'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Active', 'Closed'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'accounts_ledger') {
            if ($request->filled('entry_type') && in_array($request->query('entry_type'), ['Income', 'Expense'], true)) {
                $query->where('entry_type', $request->query('entry_type'));
            }
            if ($request->filled('payment_mode') && in_array($request->query('payment_mode'), ['Cash', 'UPI', 'Bank Transfer', 'Cheque'], true)) {
                $query->where('payment_mode', $request->query('payment_mode'));
            }
            if ($request->filled('from') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('from'))) {
                $query->whereDate('entry_date', '>=', $request->query('from'));
            }
            if ($request->filled('to') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('to'))) {
                $query->whereDate('entry_date', '<=', $request->query('to'));
            }
        }
        if ($module === 'payrolls') {
            if ($request->integer('staff_id') > 0) {
                $query->where('staff_id', $request->integer('staff_id'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Pending', 'Paid'], true)) {
                $query->where('status', $request->query('status'));
            }
            if ($request->filled('pay_month') && preg_match('/^\d{4}-\d{2}$/', (string) $request->query('pay_month'))) {
                $query->where('name', $request->query('pay_month'));
            }
        }
        if ($module === 'late_fine_rules' && $request->filled('status') && in_array($request->query('status'), ['Active', 'Inactive'], true)) {
            $query->where('status', $request->query('status'));
        }
        if ($module === 'hostels') {
            if ($request->filled('room_type') && in_array($request->query('room_type'), ['Dormitory', 'Single', 'Double', 'AC'], true)) {
                $query->where('room_type', $request->query('room_type'));
            }
            $avail = $request->query('availability');
            if ($avail === 'available') {
                $query->whereColumn('capacity', '>', 'occupied');
            } elseif ($avail === 'full') {
                $query->whereColumn('capacity', '<=', 'occupied');
            }
        }
        if ($module === 'assets') {
            if ($request->filled('category') && in_array($request->query('category'), ['IT & Electronics', 'Furniture', 'Lab Equipment', 'Vehicles'], true)) {
                $query->where('category', $request->query('category'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['In Use', 'Maintenance', 'Retired'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'front_office') {
            if ($request->filled('entry_type') && in_array($request->query('entry_type'), ['Visitor', 'Gate Pass', 'Postal', 'Phone Log'], true)) {
                $query->where('entry_type', $request->query('entry_type'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Approved', 'Pending', 'Completed'], true)) {
                $query->where('status', $request->query('status'));
            }
            if ($request->filled('visit_date') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('visit_date'))) {
                $query->whereDate('visit_date', $request->query('visit_date'));
            }
        }
        if ($module === 'canteen_wallets') {
            $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'canteen_wallets.student_id')->whereNull('students.deleted_at'));
            if ($request->integer('class_id') > 0) {
                $cid = $request->integer('class_id');
                $query->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'canteen_wallets.student_id')->where('students.class_id', $cid)->whereNull('students.deleted_at'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Active', 'Frozen'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'labs') {
            if ($request->filled('lab_type') && in_array($request->query('lab_type'), ['Science Lab', 'Computer Lab', 'Robotics Lab', 'Language Lab'], true)) {
                $query->where('lab_type', $request->query('lab_type'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Operational', 'Maintenance'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'rooms') {
            if ($request->filled('room_type') && in_array($request->query('room_type'), ['Classroom', 'Auditorium', 'Staff Room', 'Activity Hall'], true)) {
                $query->where('room_type', $request->query('room_type'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Available', 'Occupied', 'Maintenance'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'alumni') {
            if ($request->filled('rsvp_status') && in_array($request->query('rsvp_status'), ['Registered', 'Attending', 'Waitlist'], true)) {
                $query->where('rsvp_status', $request->query('rsvp_status'));
            }
            if ($request->filled('graduation_year')) {
                $query->where('graduation_year', trim((string) $request->query('graduation_year')));
            }
        }
        if ($module === 'school_pages') {
            if ($request->filled('section_type') && in_array($request->query('section_type'), ['Website Page', 'Creative', 'Compliance'], true)) {
                $query->where('section_type', $request->query('section_type'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Published', 'Draft'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'biometric_devices') {
            if ($request->filled('device_type') && in_array($request->query('device_type'), ['ZKTeco ADMS', 'eSSL ADMS', 'QR Scanner'], true)) {
                $query->where('device_type', $request->query('device_type'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Online', 'Offline'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'cctv_cameras') {
            if ($request->filled('parent_consent') && in_array($request->query('parent_consent'), ['Enabled', 'Restricted'], true)) {
                $query->where('parent_consent', $request->query('parent_consent'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Active', 'Inactive'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        if ($module === 'kb_articles') {
            if ($request->filled('category') && in_array($request->query('category'), ['General', 'Admissions', 'Fees', 'Exams', 'Transport'], true)) {
                $query->where('category', $request->query('category'));
            }
            if ($request->filled('status') && in_array($request->query('status'), ['Published', 'Draft'], true)) {
                $query->where('status', $request->query('status'));
            }
        }
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function ($query) use ($fields, $pattern, $search) {
                foreach ($fields as $field => [, $type]) {
                    $type = is_string($type) ? ltrim($type, '?') : $type;
                    if (is_array($type) || in_array($type, ['text', 'email', 'textarea', 'date'], true)) {
                        $query->orWhereLike($field, $pattern);
                    } elseif (is_string($type) && str_starts_with($type, '@')) {
                        $query->orWhereIn($field, DB::table(substr($type, 1))->select('id')->whereLike('name', $pattern));
                    }
                }
                if (ctype_digit($search)) {
                    $query->orWhere('id', $search);
                }
            });
        }
        return $query;
    }

    public function index(Request $request, string $module)
    {
        $this->authorizeModule($module);
        [$title, $icon, $color, $group, $fields] = $this->definition($module);
        $references = $this->references($fields);
        $records = $this->records($request, $module, $fields)->paginate(15)->withQueryString();
        $editing = $request->integer('edit') > 0
            ? DB::table($module)->find($request->integer('edit')) : null;
        abort_if($request->filled('edit') && !$editing, 404);
        if ($editing && !Auth::user()?->hasPermission('records.write')) {
            abort(403, 'You do not have permission to edit records.');
        }
        if ($editing && property_exists($editing, 'school_id') && ($sid = $this->scopedSchoolId()) && (int) $editing->school_id !== $sid) {
            abort(403, 'You cannot access records from another school.');
        }
        $linkedIds = Auth::user()?->linkedStudentIds();
        if ($editing && $linkedIds !== null) {
            if ($module === 'chat_messages') {
                $participants = Auth::user()?->linkedParticipantNames() ?? [];
                $allowed = in_array($editing->sender_name ?? '', $participants, true) || in_array($editing->recipient_name ?? '', $participants, true);
                abort_unless($allowed, 403, 'You can only access your own chat messages.');
            } else {
                $ownerId = $module === 'students' ? (int) $editing->id : (int) ($editing->student_id ?? 0);
                abort_unless(in_array($ownerId, $linkedIds, true), 403, 'You can only access your own records.');
            }
        }
        $inventorySummary = null;
        $inventoryCategories = collect();
        if ($module === 'inventory_items') {
            $sid = $this->scopedSchoolId();
            $invBase = DB::table('inventory_items')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $inventorySummary = [
                'total_items' => (clone $invBase)->count(),
                'low_stock' => (clone $invBase)->whereColumn('quantity', '<=', 'reorder_level')->count(),
                'out_of_stock' => (clone $invBase)->where('quantity', '<=', 0)->count(),
                'total_value' => (float) (clone $invBase)->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) as val')->value('val'),
            ];
            $inventoryCategories = (clone $invBase)->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category');
        }
        $lateFineSummary = null;
        if ($module === 'late_fine_rules') {
            $sid = $this->scopedSchoolId();
            $lfBase = DB::table('late_fine_rules')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $today = today('Asia/Kolkata')->toDateString();
            $netPaySql = \App\Support\FeeDiscountHelper::netPayableSql('fees');
            $overdueBase = DB::table('fees')
                ->join('students', 'students.id', '=', 'fees.student_id')
                ->whereNull('students.deleted_at')
                ->when($sid, fn ($q) => $q->where('fees.school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('fees.school_id', $request->integer('school')))
                ->where('fees.status', 'Pending')
                ->whereDate('fees.day', '<', $today);
            $lateFineSummary = [
                'total_rules' => (clone $lfBase)->count(),
                'active_rules' => (clone $lfBase)->where('status', 'Active')->count(),
                'overdue_fees' => (clone $overdueBase)->count(),
                'overdue_amount' => (float) ((clone $overdueBase)->selectRaw("COALESCE(SUM({$netPaySql}), 0) as agg")->value('agg') ?? 0),
            ];
        }
        $classSummary = null;
        $classStudentCounts = collect();
        if ($module === 'classes') {
            $sid = $this->scopedSchoolId();
            $clsBase = DB::table('classes')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $clsIds = (clone $clsBase)->pluck('id')->all();
            $classStudentCounts = !empty($clsIds)
                ? DB::table('students')
                    ->whereIn('class_id', $clsIds)
                    ->whereNull('deleted_at')
                    ->whereNotIn('status', ['Archived', 'Inactive'])
                    ->selectRaw('class_id, COUNT(*) as total')
                    ->groupBy('class_id')
                    ->pluck('total', 'class_id')
                : collect();
            $emptyClasses = 0;
            foreach ($clsIds as $cid) {
                if ((int) ($classStudentCounts[$cid] ?? 0) === 0) {
                    $emptyClasses++;
                }
            }
            $classSummary = [
                'total_classes' => count($clsIds),
                'total_students' => (int) $classStudentCounts->sum(),
                'academic_years' => (int) (clone $clsBase)->distinct()->count('year'),
                'empty_classes' => $emptyClasses,
            ];
        }
        $studentSummary = null;
        if ($module === 'students') {
            $sid = $this->scopedSchoolId();
            $stuBase = DB::table('students')
                ->whereNull('deleted_at')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('id', $linkedIds));
            $studentSummary = [
                'total' => (clone $stuBase)->count(),
                'enrolled' => (clone $stuBase)->where('status', 'Enrolled')->count(),
                'inactive' => (clone $stuBase)->where('status', '!=', 'Enrolled')->count(),
                'classes' => (clone $stuBase)->whereNotNull('class_id')->distinct()->count('class_id'),
            ];
        }
        $staffSummary = null;
        if ($module === 'staff') {
            $sid = $this->scopedSchoolId();
            $stfBase = DB::table('staff')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $staffSummary = [
                'total' => (clone $stfBase)->count(),
                'teachers' => (clone $stfBase)->where('position', 'Teacher')->count(),
                'admin_acc' => (clone $stfBase)->whereIn('position', ['Administrator', 'Accountant'])->count(),
                'support' => (clone $stfBase)->where('position', 'Support')->count(),
            ];
        }
        $timetableSummary = null;
        if ($module === 'timetable') {
            $sid = $this->scopedSchoolId();
            $ttBase = DB::table('timetable')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                empty($linkedClassIds) ? $ttBase->whereRaw('1 = 0') : $ttBase->whereIn('class_id', $linkedClassIds);
            }
            $timetableSummary = [
                'total_periods' => (clone $ttBase)->count(),
                'classes_covered' => (clone $ttBase)->distinct()->count('class_id'),
                'teachers_assigned' => (clone $ttBase)->distinct()->count('staff_id'),
                'active_days' => (clone $ttBase)->distinct()->count('day'),
            ];
        }
        $attendanceSummary = null;
        $attendanceClasses = collect();
        if ($module === 'attendance') {
            $sid = $this->scopedSchoolId();
            $attBase = DB::table('attendance')
                ->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'attendance.student_id')->whereNull('students.deleted_at'))
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds));
            $attendanceSummary = [
                'total' => (clone $attBase)->count(),
                'present' => (clone $attBase)->where('status', 'Present')->count(),
                'absent' => (clone $attBase)->where('status', 'Absent')->count(),
                'late_excused' => (clone $attBase)->whereIn('status', ['Late', 'Excused'])->count(),
            ];
            $attendanceClasses = DB::table('classes')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->orderBy('name')
                ->get();
        }
        $examSummary = null;
        $examResultCounts = collect();
        if ($module === 'exams') {
            $sid = $this->scopedSchoolId();
            $today = today('Asia/Kolkata')->toDateString();
            $exBase = DB::table('exams')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                empty($linkedClassIds) ? $exBase->whereRaw('1 = 0') : $exBase->whereIn('class_id', $linkedClassIds);
            }
            $exIds = (clone $exBase)->pluck('id')->all();
            $examResultCounts = !empty($exIds)
                ? DB::table('results')
                    ->join('students', 'students.id', '=', 'results.student_id')
                    ->whereNull('students.deleted_at')
                    ->whereIn('results.exam_id', $exIds)
                    ->selectRaw('results.exam_id, COUNT(*) as total')
                    ->groupBy('results.exam_id')
                    ->pluck('total', 'exam_id')
                : collect();
            $examSummary = [
                'total_exams' => count($exIds),
                'upcoming' => (clone $exBase)->whereDate('day', '>=', $today)->count(),
                'past' => (clone $exBase)->whereDate('day', '<', $today)->count(),
                'results_recorded' => (int) $examResultCounts->sum(),
            ];
        }
        $resultSummary = null;
        $resultClasses = collect();
        if ($module === 'results') {
            $sid = $this->scopedSchoolId();
            $resBase = DB::table('results')
                ->join('exams', 'exams.id', '=', 'results.exam_id')
                ->join('students', 'students.id', '=', 'results.student_id')
                ->whereNull('students.deleted_at')
                ->when($sid, fn ($q) => $q->where('results.school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('results.school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('results.student_id', $linkedIds));
            $totalRes = (clone $resBase)->count();
            $avgPct = $totalRes > 0
                ? (float) ((clone $resBase)->selectRaw('AVG(CASE WHEN exams.maximum > 0 THEN (results.marks * 100.0 / exams.maximum) ELSE 0 END) as agg')->value('agg') ?? 0)
                : 0.0;
            $passedRes = $totalRes > 0
                ? (clone $resBase)->whereRaw('exams.maximum > 0 AND (results.marks * 100.0 / exams.maximum) >= 35')->count()
                : 0;
            $resultSummary = [
                'total_results' => $totalRes,
                'exams_graded' => (clone $resBase)->distinct()->count('results.exam_id'),
                'avg_pct' => round($avgPct, 1),
                'pass_rate' => $totalRes > 0 ? round(($passedRes / $totalRes) * 100, 1) : 0.0,
            ];
            $resultClasses = DB::table('classes')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->orderBy('name')
                ->get();
        }
        $homeworkSummary = null;
        if ($module === 'homework') {
            $sid = $this->scopedSchoolId();
            $today = today('Asia/Kolkata')->toDateString();
            $hwBase = DB::table('homework')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                empty($linkedClassIds) ? $hwBase->whereRaw('1 = 0') : $hwBase->whereIn('class_id', $linkedClassIds);
            }
            $homeworkSummary = [
                'total' => (clone $hwBase)->count(),
                'assigned' => (clone $hwBase)->where('status', 'Assigned')->count(),
                'overdue' => (clone $hwBase)->where('status', 'Assigned')->whereDate('due_date', '<', $today)->count(),
                'graded' => (clone $hwBase)->where('status', 'Graded')->count(),
            ];
        }
        $lessonPlanSummary = null;
        if ($module === 'lesson_plans') {
            $sid = $this->scopedSchoolId();
            $lpBase = DB::table('lesson_plans')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                empty($linkedClassIds) ? $lpBase->whereRaw('1 = 0') : $lpBase->whereIn('class_id', $linkedClassIds);
            }
            $lessonPlanSummary = [
                'total' => (clone $lpBase)->count(),
                'planned' => (clone $lpBase)->where('status', 'Planned')->count(),
                'in_progress' => (clone $lpBase)->where('status', 'In Progress')->count(),
                'completed' => (clone $lpBase)->where('status', 'Completed')->count(),
            ];
        }
        $studySummary = null;
        if ($module === 'study_materials') {
            $sid = $this->scopedSchoolId();
            $smBase = DB::table('study_materials')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                empty($linkedClassIds) ? $smBase->whereRaw('1 = 0') : $smBase->whereIn('class_id', $linkedClassIds);
            }
            $studySummary = [
                'total' => (clone $smBase)->count(),
                'pdf_notes' => (clone $smBase)->where('material_type', 'PDF Notes')->count(),
                'video_links' => (clone $smBase)->where('material_type', 'Video Link')->count(),
                'syllabus_qb' => (clone $smBase)->whereIn('material_type', ['Syllabus', 'Question Bank'])->count(),
            ];
        }
        $healthSummary = null;
        $healthClasses = collect();
        if ($module === 'health_records') {
            $sid = $this->scopedSchoolId();
            $since30 = today('Asia/Kolkata')->subDays(30)->toDateString();
            $hrBase = DB::table('health_records')
                ->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'health_records.student_id')->whereNull('students.deleted_at'))
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds));
            $healthSummary = [
                'total' => (clone $hrBase)->count(),
                'students_covered' => (clone $hrBase)->distinct()->count('student_id'),
                'with_allergies' => (clone $hrBase)->whereNotNull('allergies')->whereRaw("TRIM(allergies) != ''")->count(),
                'recent_checkups' => (clone $hrBase)->whereDate('checkup_date', '>=', $since30)->count(),
            ];
            $healthClasses = DB::table('classes')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->orderBy('name')
                ->get();
        }
        $ptmSummary = null;
        if ($module === 'ptm_meetings') {
            $sid = $this->scopedSchoolId();
            $ptmBase = DB::table('ptm_meetings')
                ->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'ptm_meetings.student_id')->whereNull('students.deleted_at'))
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds));
            $ptmSummary = [
                'total' => (clone $ptmBase)->count(),
                'scheduled' => (clone $ptmBase)->where('status', 'Scheduled')->count(),
                'completed' => (clone $ptmBase)->where('status', 'Completed')->count(),
                'cancelled' => (clone $ptmBase)->where('status', 'Cancelled')->count(),
            ];
        }
        $chatSummary = null;
        if ($module === 'chat_messages') {
            $sid = $this->scopedSchoolId();
            $today = today('Asia/Kolkata')->toDateString();
            $chBase = DB::table('chat_messages')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $participants = Auth::user()?->linkedParticipantNames() ?? [];
                empty($participants)
                    ? $chBase->whereRaw('1 = 0')
                    : $chBase->where(fn ($q) => $q->whereIn('sender_name', $participants)->orWhereIn('recipient_name', $participants));
            }
            $chatSummary = [
                'total' => (clone $chBase)->count(),
                'senders' => (clone $chBase)->distinct()->count('sender_name'),
                'recipients' => (clone $chBase)->distinct()->count('recipient_name'),
                'today' => (clone $chBase)->whereDate('created_at', $today)->count(),
            ];
        }
        $cbtSummary = null;
        $cbtQuestionCounts = collect();
        if ($module === 'online_exams') {
            $sid = $this->scopedSchoolId();
            $cbtBase = DB::table('online_exams')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                empty($linkedClassIds) ? $cbtBase->whereRaw('1 = 0') : $cbtBase->whereIn('class_id', $linkedClassIds);
                $cbtBase->where('status', '!=', 'Draft');
            }
            $cbtIds = (clone $cbtBase)->pluck('id')->all();
            $cbtQuestionCounts = !empty($cbtIds)
                ? DB::table('online_exam_questions')
                    ->whereIn('online_exam_id', $cbtIds)
                    ->selectRaw('online_exam_id, COUNT(*) as total')
                    ->groupBy('online_exam_id')
                    ->pluck('total', 'online_exam_id')
                : collect();
            $attemptCount = !empty($cbtIds)
                ? DB::table('online_exam_attempts')
                    ->whereIn('online_exam_id', $cbtIds)
                    ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds))
                    ->count()
                : 0;
            $cbtSummary = [
                'total' => count($cbtIds),
                'published' => (clone $cbtBase)->where('status', 'Published')->count(),
                'draft' => (clone $cbtBase)->where('status', 'Draft')->count(),
                'attempts' => $attemptCount,
            ];
        }
        $competencySummary = null;
        $competencyClasses = collect();
        if ($module === 'competencies') {
            $sid = $this->scopedSchoolId();
            $cmpBase = DB::table('competencies')
                ->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'competencies.student_id')->whereNull('students.deleted_at'))
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds));
            $competencySummary = [
                'total' => (clone $cmpBase)->count(),
                'students_assessed' => (clone $cmpBase)->distinct()->count('student_id'),
                'proficient_exemplary' => (clone $cmpBase)->whereIn('level', ['Proficient', 'Exemplary'])->count(),
                'domains' => (clone $cmpBase)->distinct()->count('domain'),
            ];
            $competencyClasses = DB::table('classes')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->orderBy('name')
                ->get();
        }
        $osmSummary = null;
        if ($module === 'osm_evaluations') {
            $sid = $this->scopedSchoolId();
            $osmBase = DB::table('osm_evaluations')
                ->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'osm_evaluations.student_id')->whereNull('students.deleted_at'))
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds));
            $osmSummary = [
                'total' => (clone $osmBase)->count(),
                'pending' => (clone $osmBase)->where('status', 'Pending')->count(),
                'checked' => (clone $osmBase)->where('status', 'Checked')->count(),
                'moderated' => (clone $osmBase)->where('status', 'Moderated')->count(),
            ];
        }
        $lmsSummary = null;
        $lmsLessonCounts = collect();
        if ($module === 'online_courses') {
            $sid = $this->scopedSchoolId();
            $lmsBase = DB::table('online_courses')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                $lmsBase->where('status', 'Published')->where(function ($sub) use ($linkedClassIds) {
                    $sub->whereNull('class_id');
                    if (!empty($linkedClassIds)) {
                        $sub->orWhereIn('class_id', $linkedClassIds);
                    }
                });
            }
            $lmsIds = (clone $lmsBase)->pluck('id')->all();
            $lmsLessonCounts = !empty($lmsIds)
                ? DB::table('course_lessons')
                    ->whereIn('online_course_id', $lmsIds)
                    ->selectRaw('online_course_id, COUNT(*) as total')
                    ->groupBy('online_course_id')
                    ->pluck('total', 'online_course_id')
                : collect();
            $enrollCount = !empty($lmsIds)
                ? DB::table('course_enrollments')
                    ->join('students', 'students.id', '=', 'course_enrollments.student_id')
                    ->whereNull('students.deleted_at')
                    ->whereIn('course_enrollments.online_course_id', $lmsIds)
                    ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('course_enrollments.student_id', $linkedIds))
                    ->count()
                : 0;
            $lmsSummary = [
                'total' => count($lmsIds),
                'published' => (clone $lmsBase)->where('status', 'Published')->count(),
                'draft' => (clone $lmsBase)->where('status', 'Draft')->count(),
                'enrollments' => $enrollCount,
            ];
        }
        $liveClassSummary = null;
        if ($module === 'live_classes') {
            $sid = $this->scopedSchoolId();
            $lcBase = DB::table('live_classes')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            if ($linkedIds !== null) {
                $linkedClassIds = empty($linkedIds)
                    ? []
                    : DB::table('students')->whereIn('id', $linkedIds)->whereNull('deleted_at')->pluck('class_id')->filter()->unique()->all();
                empty($linkedClassIds) ? $lcBase->whereRaw('1 = 0') : $lcBase->whereIn('class_id', $linkedClassIds);
            }
            $liveClassSummary = [
                'total' => (clone $lcBase)->count(),
                'live' => (clone $lcBase)->where('status', 'Live')->count(),
                'scheduled' => (clone $lcBase)->where('status', 'Scheduled')->count(),
                'completed' => (clone $lcBase)->where('status', 'Completed')->count(),
            ];
        }
        $feesSummary = null;
        $feeClasses = collect();
        if ($module === 'fees') {
            $sid = $this->scopedSchoolId();
            $collectedSql = \App\Support\FeeDiscountHelper::collectedSql('fees');
            $netPaySql = \App\Support\FeeDiscountHelper::netPayableSql('fees');
            $feeBase = DB::table('fees')
                ->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'fees.student_id')->whereNull('students.deleted_at'))
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds));
            $feesSummary = [
                'total_items' => (clone $feeBase)->count(),
                'collected' => (float) ((clone $feeBase)->where('status', 'Paid')->selectRaw("COALESCE(SUM({$collectedSql}), 0) as agg")->value('agg') ?? 0),
                'pending' => (float) ((clone $feeBase)->where('status', 'Pending')->selectRaw("COALESCE(SUM({$netPaySql}), 0) as agg")->value('agg') ?? 0),
                'waived' => (clone $feeBase)->where('status', 'Waived')->count(),
            ];
            $feeClasses = DB::table('classes')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->orderBy('name')
                ->get();
        }
        $librarySummary = null;
        $libraryIssuedCounts = collect();
        if ($module === 'library') {
            $sid = $this->scopedSchoolId();
            $libBase = DB::table('library')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $libIds = (clone $libBase)->pluck('id')->all();
            $libraryIssuedCounts = !empty($libIds)
                ? DB::table('library_issues')
                    ->join('students', 'students.id', '=', 'library_issues.student_id')
                    ->whereNull('students.deleted_at')
                    ->whereIn('library_issues.library_id', $libIds)
                    ->whereNull('library_issues.returned_at')
                    ->selectRaw('library_issues.library_id, COUNT(*) as total')
                    ->groupBy('library_issues.library_id')
                    ->pluck('total', 'library_id')
                : collect();
            $totalCopies = (int) (clone $libBase)->sum('copies');
            $issuedOut = (int) $libraryIssuedCounts->sum();
            $librarySummary = [
                'total_titles' => count($libIds),
                'total_copies' => $totalCopies,
                'issued_out' => $issuedOut,
                'available_copies' => max(0, $totalCopies - $issuedOut),
            ];
        }
        $transportSummary = null;
        $transportBoardingCounts = collect();
        if ($module === 'transport') {
            $sid = $this->scopedSchoolId();
            $today = today('Asia/Kolkata')->toDateString();
            $trBase = DB::table('transport')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $trIds = (clone $trBase)->pluck('id')->all();
            $boardingsBase = !empty($trIds)
                ? DB::table('transport_boardings')
                    ->join('students', 'students.id', '=', 'transport_boardings.student_id')
                    ->whereNull('students.deleted_at')
                    ->whereIn('transport_boardings.transport_id', $trIds)
                    ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('transport_boardings.student_id', $linkedIds))
                : null;
            $transportBoardingCounts = $boardingsBase
                ? (clone $boardingsBase)->selectRaw('transport_boardings.transport_id, COUNT(*) as total')->groupBy('transport_boardings.transport_id')->pluck('total', 'transport_id')
                : collect();
            $todayBoardings = $boardingsBase
                ? (clone $boardingsBase)->whereDate('transport_boardings.boarding_date', $today)->count()
                : 0;
            $transportSummary = [
                'total_routes' => count($trIds),
                'vehicles' => (clone $trBase)->distinct()->count('vehicle'),
                'drivers' => (clone $trBase)->distinct()->count('driver'),
                'today_boardings' => $todayBoardings,
            ];
        }
        $noticeSummary = null;
        if ($module === 'notices') {
            $sid = $this->scopedSchoolId();
            $today = today('Asia/Kolkata')->toDateString();
            $nowIst = now('Asia/Kolkata');
            $ntBase = DB::table('notices')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $noticeSummary = [
                'total' => (clone $ntBase)->count(),
                'published' => (clone $ntBase)->whereDate('day', '<=', $today)->count(),
                'scheduled' => (clone $ntBase)->whereDate('day', '>', $today)->count(),
                'this_month' => (clone $ntBase)->whereMonth('day', $nowIst->month)->whereYear('day', $nowIst->year)->count(),
            ];
        }
        $leadSummary = null;
        if ($module === 'leads') {
            $sid = $this->scopedSchoolId();
            $ldBase = DB::table('leads')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $leadSummary = [
                'total' => (clone $ldBase)->count(),
                'new' => (clone $ldBase)->where('status', 'New')->count(),
                'in_progress' => (clone $ldBase)->whereIn('status', ['Contacted', 'Visited'])->count(),
                'converted' => (clone $ldBase)->where('status', 'Converted')->count(),
            ];
        }
        $surveySummary = null;
        if ($module === 'surveys') {
            $sid = $this->scopedSchoolId();
            $svBase = DB::table('surveys')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $surveyCount = (clone $svBase)->count();
            $surveySummary = [
                'total' => $surveyCount,
                'active' => (clone $svBase)->where('status', 'Active')->count(),
                'responses' => (int) ((clone $svBase)->sum('responses_count') ?? 0),
                'avg_nps' => $surveyCount > 0 ? round((float) ((clone $svBase)->avg('nps_score') ?? 0), 1) : 0.0,
            ];
        }
        $ledgerSummary = null;
        if ($module === 'accounts_ledger') {
            $sid = $this->scopedSchoolId();
            $alBase = DB::table('accounts_ledger')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $income = (float) ((clone $alBase)->where('entry_type', 'Income')->sum('amount') ?? 0);
            $expense = (float) ((clone $alBase)->where('entry_type', 'Expense')->sum('amount') ?? 0);
            $ledgerSummary = [
                'total_entries' => (clone $alBase)->count(),
                'income' => $income,
                'expense' => $expense,
                'net' => $income - $expense,
            ];
        }
        $payrollSummary = null;
        if ($module === 'payrolls') {
            $sid = $this->scopedSchoolId();
            $prBase = DB::table('payrolls')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $payrollSummary = [
                'total' => (clone $prBase)->count(),
                'paid_count' => (clone $prBase)->where('status', 'Paid')->count(),
                'paid_amount' => (float) ((clone $prBase)->where('status', 'Paid')->sum('net_salary') ?? 0),
                'pending_amount' => (float) ((clone $prBase)->where('status', 'Pending')->sum('net_salary') ?? 0),
            ];
        }
        $hostelSummary = null;
        if ($module === 'hostels') {
            $sid = $this->scopedSchoolId();
            $hsBase = DB::table('hostels')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $totalBeds = (int) ((clone $hsBase)->sum('capacity') ?? 0);
            $occupiedBeds = (int) ((clone $hsBase)->sum('occupied') ?? 0);
            $hostelSummary = [
                'total_rooms' => (clone $hsBase)->count(),
                'total_beds' => $totalBeds,
                'occupied_beds' => $occupiedBeds,
                'available_beds' => max(0, $totalBeds - $occupiedBeds),
            ];
        }
        $assetSummary = null;
        if ($module === 'assets') {
            $sid = $this->scopedSchoolId();
            $asBase = DB::table('assets')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $assetSummary = [
                'total' => (clone $asBase)->count(),
                'in_use' => (clone $asBase)->where('status', 'In Use')->count(),
                'maintenance' => (clone $asBase)->where('status', 'Maintenance')->count(),
                'total_value' => (float) ((clone $asBase)->sum('purchase_value') ?? 0),
            ];
        }
        $frontOfficeSummary = null;
        if ($module === 'front_office') {
            $sid = $this->scopedSchoolId();
            $today = today('Asia/Kolkata')->toDateString();
            $foBase = DB::table('front_office')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $frontOfficeSummary = [
                'total' => (clone $foBase)->count(),
                'today' => (clone $foBase)->whereDate('visit_date', $today)->count(),
                'pending' => (clone $foBase)->where('status', 'Pending')->count(),
                'visitors' => (clone $foBase)->where('entry_type', 'Visitor')->count(),
            ];
        }
        $canteenSummary = null;
        $canteenClasses = collect();
        if ($module === 'canteen_wallets') {
            $sid = $this->scopedSchoolId();
            $cwBase = DB::table('canteen_wallets')
                ->whereExists(fn ($sub) => $sub->select(DB::raw(1))->from('students')->whereColumn('students.id', 'canteen_wallets.student_id')->whereNull('students.deleted_at'))
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')))
                ->when($linkedIds !== null, fn ($q) => empty($linkedIds) ? $q->whereRaw('1 = 0') : $q->whereIn('student_id', $linkedIds));
            $canteenSummary = [
                'total' => (clone $cwBase)->count(),
                'active' => (clone $cwBase)->where('status', 'Active')->count(),
                'frozen' => (clone $cwBase)->where('status', 'Frozen')->count(),
                'total_balance' => (float) ((clone $cwBase)->sum('balance') ?? 0),
            ];
            if ($linkedIds === null) {
                $canteenClasses = DB::table('classes')
                    ->when($sid, fn ($q) => $q->where('school_id', $sid))
                    ->orderBy('name')
                    ->get();
            }
        }
        $labSummary = null;
        $labLogCounts = collect();
        if ($module === 'labs') {
            $sid = $this->scopedSchoolId();
            $lbBase = DB::table('labs')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $lbIds = (clone $lbBase)->pluck('id')->all();
            $labLogCounts = !empty($lbIds)
                ? DB::table('lab_logs')->whereIn('lab_id', $lbIds)->selectRaw('lab_id, COUNT(*) as total')->groupBy('lab_id')->pluck('total', 'lab_id')
                : collect();
            $labSummary = [
                'total_labs' => count($lbIds),
                'operational' => (clone $lbBase)->where('status', 'Operational')->count(),
                'maintenance' => (clone $lbBase)->where('status', 'Maintenance')->count(),
                'total_benches' => (int) ((clone $lbBase)->sum('benches') ?? 0),
            ];
        }
        $roomSummary = null;
        $roomBookingCounts = collect();
        if ($module === 'rooms') {
            $sid = $this->scopedSchoolId();
            $rmBase = DB::table('rooms')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $rmIds = (clone $rmBase)->pluck('id')->all();
            $roomBookingCounts = !empty($rmIds)
                ? DB::table('room_bookings')->whereIn('room_id', $rmIds)->whereIn('status', ['Pending', 'Approved'])->selectRaw('room_id, COUNT(*) as total')->groupBy('room_id')->pluck('total', 'room_id')
                : collect();
            $roomSummary = [
                'total_rooms' => count($rmIds),
                'available' => (clone $rmBase)->where('status', 'Available')->count(),
                'total_capacity' => (int) ((clone $rmBase)->sum('capacity') ?? 0),
                'active_bookings' => (int) $roomBookingCounts->sum(),
            ];
        }
        $alumniSummary = null;
        $alumniYears = collect();
        if ($module === 'alumni') {
            $sid = $this->scopedSchoolId();
            $alBase = DB::table('alumni')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $alumniSummary = [
                'total' => (clone $alBase)->count(),
                'attending' => (clone $alBase)->where('rsvp_status', 'Attending')->count(),
                'waitlist' => (clone $alBase)->where('rsvp_status', 'Waitlist')->count(),
                'batches' => (clone $alBase)->whereNotNull('graduation_year')->where('graduation_year', '!=', '')->distinct()->count('graduation_year'),
            ];
            $alumniYears = (clone $alBase)->whereNotNull('graduation_year')->where('graduation_year', '!=', '')->distinct()->orderByDesc('graduation_year')->pluck('graduation_year');
        }
        $schoolPageSummary = null;
        if ($module === 'school_pages') {
            $sid = $this->scopedSchoolId();
            $spBase = DB::table('school_pages')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $schoolPageSummary = [
                'total' => (clone $spBase)->count(),
                'published' => (clone $spBase)->where('status', 'Published')->count(),
                'draft' => (clone $spBase)->where('status', 'Draft')->count(),
                'compliance' => (clone $spBase)->where('section_type', 'Compliance')->count(),
            ];
        }
        $biometricSummary = null;
        if ($module === 'biometric_devices') {
            $sid = $this->scopedSchoolId();
            $bdBase = DB::table('biometric_devices')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $biometricSummary = [
                'total' => (clone $bdBase)->count(),
                'online' => (clone $bdBase)->where('status', 'Online')->count(),
                'offline' => (clone $bdBase)->where('status', 'Offline')->count(),
                'qr_scanners' => (clone $bdBase)->where('device_type', 'QR Scanner')->count(),
            ];
        }
        $cctvSummary = null;
        if ($module === 'cctv_cameras') {
            $sid = $this->scopedSchoolId();
            $ccBase = DB::table('cctv_cameras')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $cctvSummary = [
                'total' => (clone $ccBase)->count(),
                'active' => (clone $ccBase)->where('status', 'Active')->count(),
                'inactive' => (clone $ccBase)->where('status', 'Inactive')->count(),
                'parent_enabled' => (clone $ccBase)->where('parent_consent', 'Enabled')->count(),
            ];
        }
        $kbSummary = null;
        if ($module === 'kb_articles') {
            $sid = $this->scopedSchoolId();
            $kbBase = DB::table('kb_articles')
                ->when($sid, fn ($q) => $q->where('school_id', $sid))
                ->when(!$sid && $request->integer('school') > 0, fn ($q) => $q->where('school_id', $request->integer('school')));
            $kbSummary = [
                'total' => (clone $kbBase)->count(),
                'published' => (clone $kbBase)->where('status', 'Published')->count(),
                'draft' => (clone $kbBase)->where('status', 'Draft')->count(),
                'global' => (clone $kbBase)->whereNull('school_id')->count(),
            ];
        }
        return view('erp.records', compact('module', 'title', 'icon', 'color', 'group', 'fields', 'references', 'records', 'editing', 'inventorySummary', 'inventoryCategories', 'lateFineSummary', 'classSummary', 'classStudentCounts', 'studentSummary', 'staffSummary', 'timetableSummary', 'attendanceSummary', 'attendanceClasses', 'examSummary', 'examResultCounts', 'resultSummary', 'resultClasses', 'homeworkSummary', 'lessonPlanSummary', 'studySummary', 'healthSummary', 'healthClasses', 'ptmSummary', 'chatSummary', 'cbtSummary', 'cbtQuestionCounts', 'competencySummary', 'competencyClasses', 'osmSummary', 'lmsSummary', 'lmsLessonCounts', 'liveClassSummary', 'feesSummary', 'feeClasses', 'librarySummary', 'libraryIssuedCounts', 'transportSummary', 'transportBoardingCounts', 'noticeSummary', 'leadSummary', 'surveySummary', 'ledgerSummary', 'payrollSummary', 'hostelSummary', 'assetSummary', 'frontOfficeSummary', 'canteenSummary', 'canteenClasses', 'labSummary', 'labLogCounts', 'roomSummary', 'roomBookingCounts', 'alumniSummary', 'alumniYears', 'schoolPageSummary', 'biometricSummary', 'cctvSummary', 'kbSummary'));
    }

    public function adjustInventory(Request $request, int $id)
    {
        $this->authorizeModule('inventory_items', true);
        $data = $request->validate([
            'direction' => 'required|in:in,out',
            'delta' => 'required|integer|min:1|max:100000',
            'note' => 'nullable|string|max:120',
        ]);

        $item = DB::table('inventory_items')->find($id) ?? abort(404);
        \App\Support\SchoolContext::enforce((int) $item->school_id);

        $delta = (int) $data['delta'];
        $outcome = DB::transaction(function () use ($item, $data, $delta) {
            $locked = DB::table('inventory_items')->where('id', $item->id)->lockForUpdate()->first() ?? abort(404);
            if ($data['direction'] === 'out') {
                $updated = DB::table('inventory_items')
                    ->where('id', $locked->id)
                    ->where('quantity', '>=', $delta)
                    ->decrement('quantity', $delta, ['updated_at' => now()]);
                if ($updated === 0) {
                    return 'insufficient';
                }
            } else {
                DB::table('inventory_items')
                    ->where('id', $locked->id)
                    ->increment('quantity', $delta, ['updated_at' => now()]);
            }

            $verb = $data['direction'] === 'in' ? 'Restocked +' : 'Issued -';
            $noteSuffix = !empty($data['note']) ? " ({$data['note']})" : '';
            \App\Support\ActivityLog::record(
                "Inventory {$verb}{$delta} on '{$locked->name}'{$noteSuffix}",
                (int) $locked->school_id
            );
            return 'ok';
        });

        if ($outcome === 'insufficient') {
            return back()->withErrors(['inventory' => "Insufficient stock for '{$item->name}'."]);
        }

        return back()->with('status', "Stock updated for '{$item->name}'.");
    }

    public function save(Request $request, string $module, ?int $id = null)
    {
        $this->authorizeModule($module, true);
        [$title, , , , $fields] = $this->definition($module);
        if (isset($fields['school_id']) && ($sid = $this->scopedSchoolId())) {
            $request->merge(['school_id' => $sid]);
        }
        $rules = [];
        foreach ($fields as $field => [$label, $type]) {
            $nullable = is_string($type) && str_starts_with($type, '?');
            $cleanType = $nullable ? substr($type, 1) : $type;
            $rule = match (true) {
                is_array($cleanType) => [Rule::in($cleanType)],
                str_starts_with($cleanType, '@') => [
                    'integer',
                    $field === 'school_id' ? Rule::exists('schools', 'id') :
                        Rule::exists(substr($cleanType, 1), 'id')
                            ->where('school_id', $request->integer('school_id'))
                            ->when($cleanType === '@students', fn ($r) => $r->whereNull('deleted_at')),
                ],
                default => match ($cleanType) {
                    'date' => ['date_format:Y-m-d'],
                    'time' => ['date_format:H:i'],
                    'money' => ['numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
                    'integer' => ['integer', 'min:'.($field === 'maximum' ? 1 : 0), 'max:1000000'],
                    'email' => ['email', 'max:255'],
                    'textarea' => ['string', 'max:5000'],
                    default => ['string', 'max:255'],
                },
            };
            $rules[$field] = [$nullable ? 'nullable' : 'required', ...$rule];
        }
        foreach ([
            'students' => ['admission', 'school_id'],
            'staff' => ['email', 'school_id'],
            'results' => ['student_id', 'exam_id'],
            'attendance' => ['day', 'student_id'],
        ] as $table => [$key, $scope]) {
            if ($module === $table) {
                $unique = Rule::unique($table, $key)->where($scope, $request->integer($scope));
                $rules[$key][] = $id ? $unique->ignore($id) : $unique;
            }
        }

        $data = $request->validate($rules, [], array_map(fn ($field) => $field[0], $fields));
        try {
            DB::transaction(function () use ($module, $id, $data, $title) {
                $record = $id ? DB::table($module)->lockForUpdate()->find($id) : null;
                abort_if($id && !$record, 404);
                if ($record && property_exists($record, 'school_id') && ($sid = $this->scopedSchoolId()) && (int) $record->school_id !== $sid) {
                    abort(403, 'You cannot modify records from another school.');
                }

                if ($record && array_key_exists('school_id', $data) && (int) $record->school_id !== (int) $data['school_id']) {
                    throw ValidationException::withMessages(['school_id' => 'The school cannot be changed after creating a record.']);
                }
                if ($module === 'results') {
                    $exam = DB::table('exams')->lockForUpdate()->find($data['exam_id']);
                    $student = DB::table('students')->lockForUpdate()->find($data['student_id']);
                    if (!$exam || !$student || (int) $exam->class_id !== (int) $student->class_id || (int) $data['marks'] > (int) $exam->maximum) {
                        throw ValidationException::withMessages(['marks' => 'Choose a student in the exam class and enter marks within the exam maximum.']);
                    }
                }
                if ($record && $module === 'exams' && (
                    DB::table('results')->where('exam_id', $id)->where('marks', '>', $data['maximum'])->exists()
                    || ((int) $record->class_id !== (int) $data['class_id'] && DB::table('results')->where('exam_id', $id)->exists())
                )) {
                    throw ValidationException::withMessages(['maximum' => 'The exam change conflicts with recorded results.']);
                }
                if ($record && $module === 'students' && (int) $record->class_id !== (int) $data['class_id']
                    && DB::table('results')->where('student_id', $id)->exists()) {
                    throw ValidationException::withMessages(['class_id' => 'This student has results recorded for their current class.']);
                }
                if ($module === 'health_records') {
                    if (isset($data['height_cm']) && $data['height_cm'] !== null && ((int) $data['height_cm'] < 20 || (int) $data['height_cm'] > 300)) {
                        throw ValidationException::withMessages(['height_cm' => 'Height must be between 20 and 300 cm.']);
                    }
                    if (isset($data['weight_kg']) && $data['weight_kg'] !== null && ((int) $data['weight_kg'] < 2 || (int) $data['weight_kg'] > 400)) {
                        throw ValidationException::withMessages(['weight_kg' => 'Weight must be between 2 and 400 kg.']);
                    }
                }
                if ($module === 'live_classes') {
                    $url = trim((string) ($data['meeting_url'] ?? ''));
                    if (!preg_match('/^https?:\/\//i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                        throw ValidationException::withMessages(['meeting_url' => 'Enter a valid http:// or https:// meeting URL.']);
                    }
                }
                if ($module === 'osm_evaluations') {
                    $exam = DB::table('exams')->lockForUpdate()->find($data['exam_id']);
                    $student = DB::table('students')->lockForUpdate()->find($data['student_id']);
                    if ($exam && $student && (int) $exam->class_id !== (int) $student->class_id) {
                        throw ValidationException::withMessages(['student_id' => 'Choose a student enrolled in the selected exam class.']);
                    }
                    if ($exam && (int) $data['marks_awarded'] > (int) $exam->maximum) {
                        throw ValidationException::withMessages(['marks_awarded' => "Marks awarded cannot exceed the exam maximum ({$exam->maximum})."]);
                    }
                }
                if ($module === 'online_exams' && (int) ($data['duration_minutes'] ?? 0) < 1) {
                    throw ValidationException::withMessages(['duration_minutes' => 'Duration must be at least 1 minute.']);
                }
                if ($module === 'surveys') {
                    if ((int) ($data['nps_score'] ?? 0) < 0 || (int) ($data['nps_score'] ?? 0) > 100) {
                        throw ValidationException::withMessages(['nps_score' => 'NPS Score must be between 0 and 100.']);
                    }
                    if ((int) ($data['responses_count'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['responses_count' => 'Responses count cannot be negative.']);
                    }
                }
                if ($module === 'accounts_ledger' && (float) ($data['amount'] ?? 0) <= 0) {
                    throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
                }
                if ($module === 'payrolls') {
                    foreach (['basic_salary' => 'Basic salary', 'allowances' => 'Allowances', 'deductions' => 'Deductions', 'net_salary' => 'Net salary'] as $pf => $pl) {
                        if ((float) ($data[$pf] ?? 0) < 0) {
                            throw ValidationException::withMessages([$pf => "{$pl} cannot be negative."]);
                        }
                    }
                }
                if ($module === 'hostels') {
                    $cap = (int) ($data['capacity'] ?? 0);
                    $occ = (int) ($data['occupied'] ?? 0);
                    if ($cap < 1) {
                        throw ValidationException::withMessages(['capacity' => 'Bed capacity must be at least 1.']);
                    }
                    if ($occ < 0) {
                        throw ValidationException::withMessages(['occupied' => 'Occupied beds cannot be negative.']);
                    }
                    if ($occ > $cap) {
                        throw ValidationException::withMessages(['occupied' => "Occupied beds ({$occ}) cannot exceed bed capacity ({$cap})."]);
                    }
                    if ((float) ($data['monthly_fee'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['monthly_fee' => 'Monthly fee cannot be negative.']);
                    }
                }
                if ($module === 'inventory_items') {
                    if ((int) ($data['quantity'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['quantity' => 'Quantity cannot be negative.']);
                    }
                    if ((int) ($data['reorder_level'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['reorder_level' => 'Low-stock alert level cannot be negative.']);
                    }
                    if ((float) ($data['unit_cost'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['unit_cost' => 'Unit cost cannot be negative.']);
                    }
                }
                if ($module === 'assets') {
                    if ((float) ($data['purchase_value'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['purchase_value' => 'Asset value cannot be negative.']);
                    }
                    $codeDup = DB::table('assets')
                        ->where('school_id', $data['school_id'])
                        ->whereRaw('LOWER(TRIM(asset_code)) = ?', [strtolower(trim((string) ($data['asset_code'] ?? '')))])
                        ->when($id, fn ($q) => $q->where('id', '!=', $id))
                        ->exists();
                    if ($codeDup) {
                        throw ValidationException::withMessages(['asset_code' => 'This asset code is already assigned in this school.']);
                    }
                }
                if ($module === 'canteen_wallets') {
                    if ((float) ($data['balance'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['balance' => 'Wallet balance cannot be negative.']);
                    }
                    if ((float) ($data['daily_limit'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['daily_limit' => 'Daily limit cannot be negative.']);
                    }
                    $walletDup = DB::table('canteen_wallets')
                        ->where('school_id', $data['school_id'])
                        ->where('student_id', $data['student_id'])
                        ->when($id, fn ($q) => $q->where('id', '!=', $id))
                        ->exists();
                    if ($walletDup) {
                        throw ValidationException::withMessages(['student_id' => 'This student already has a canteen wallet.']);
                    }
                }
                if ($module === 'labs' && (int) ($data['benches'] ?? 0) < 1) {
                    throw ValidationException::withMessages(['benches' => 'Benches / PCs must be at least 1.']);
                }
                if ($module === 'rooms' && (int) ($data['capacity'] ?? 0) < 1) {
                    throw ValidationException::withMessages(['capacity' => 'Room capacity must be at least 1.']);
                }
                if ($module === 'alumni') {
                    $yr = trim((string) ($data['graduation_year'] ?? ''));
                    if (!preg_match('/^\d{4}$/', $yr) || (int) $yr < 1900 || (int) $yr > 2100) {
                        throw ValidationException::withMessages(['graduation_year' => 'Enter a valid 4-digit pass-out year (e.g., 2020).']);
                    }
                    $data['graduation_year'] = $yr;
                }
                if ($module === 'school_pages') {
                    $slug = \Illuminate\Support\Str::slug((string) ($data['slug'] ?? ''));
                    if ($slug === '') {
                        throw ValidationException::withMessages(['slug' => 'Enter a valid URL slug (letters, numbers, hyphens).']);
                    }
                    $slugDup = DB::table('school_pages')
                        ->where('school_id', $data['school_id'])
                        ->where('slug', $slug)
                        ->when($id, fn ($q) => $q->where('id', '!=', $id))
                        ->exists();
                    if ($slugDup) {
                        throw ValidationException::withMessages(['slug' => "Slug '{$slug}' is already used in this school."]);
                    }
                    $data['slug'] = $slug;
                }
                if ($module === 'biometric_devices') {
                    $ip = trim((string) ($data['ip_address'] ?? ''));
                    if ($ip !== '' && !filter_var($ip, FILTER_VALIDATE_IP)) {
                        throw ValidationException::withMessages(['ip_address' => 'Enter a valid IPv4 or IPv6 address.']);
                    }
                    $snDup = DB::table('biometric_devices')
                        ->where('school_id', $data['school_id'])
                        ->whereRaw('LOWER(TRIM(serial_number)) = ?', [strtolower(trim((string) ($data['serial_number'] ?? '')))])
                        ->when($id, fn ($q) => $q->where('id', '!=', $id))
                        ->exists();
                    if ($snDup) {
                        throw ValidationException::withMessages(['serial_number' => 'This serial number is already registered in this school.']);
                    }
                }
                if ($module === 'cctv_cameras') {
                    $stream = trim((string) ($data['stream_url'] ?? ''));
                    if ($stream !== '' && (!preg_match('/^(https?|rtsp):\/\//i', $stream) || !filter_var($stream, FILTER_VALIDATE_URL))) {
                        throw ValidationException::withMessages(['stream_url' => 'Enter a valid http://, https://, or rtsp:// stream URL.']);
                    }
                }
                if ($module === 'ptm_meetings' && ($data['status'] ?? '') !== 'Cancelled') {
                    $slotConflict = DB::table('ptm_meetings')
                        ->where('school_id', $data['school_id'])
                        ->where('staff_id', $data['staff_id'])
                        ->whereDate('meeting_date', $data['meeting_date'])
                        ->whereRaw('LOWER(TRIM(slot_time)) = ?', [strtolower(trim((string) $data['slot_time']))])
                        ->where('status', '!=', 'Cancelled')
                        ->when($id, fn ($q) => $q->where('id', '!=', $id))
                        ->exists();
                    if ($slotConflict) {
                        throw ValidationException::withMessages(['slot_time' => 'This teacher already has a PTM booked for that date and time slot.']);
                    }
                }
                if ($module === 'timetable') {
                    if ($data['ends'] <= $data['starts']) {
                        throw ValidationException::withMessages(['ends' => 'End time must be after start time.']);
                    }
                    $classClash = DB::table('timetable')
                        ->where('school_id', $data['school_id'])
                        ->where('class_id', $data['class_id'])
                        ->where('day', $data['day'])
                        ->when($id, fn ($q) => $q->where('id', '!=', $id))
                        ->where('starts', '<', $data['ends'])
                        ->where('ends', '>', $data['starts'])
                        ->exists();
                    if ($classClash) {
                        throw ValidationException::withMessages(['starts' => 'This class already has another subject scheduled during this time slot.']);
                    }
                    $staffClash = DB::table('timetable')
                        ->where('school_id', $data['school_id'])
                        ->where('staff_id', $data['staff_id'])
                        ->where('day', $data['day'])
                        ->when($id, fn ($q) => $q->where('id', '!=', $id))
                        ->where('starts', '<', $data['ends'])
                        ->where('ends', '>', $data['starts'])
                        ->exists();
                    if ($staffClash) {
                        throw ValidationException::withMessages(['staff_id' => 'This teacher is already scheduled for another class during this time slot.']);
                    }
                }
                if ($module === 'late_fine_rules') {
                    if ((int) ($data['grace_days'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['grace_days' => 'Grace days cannot be negative.']);
                    }
                    if ((float) ($data['fine_per_day'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['fine_per_day' => 'Fine per day cannot be negative.']);
                    }
                    if ((float) ($data['max_fine'] ?? 0) < 0) {
                        throw ValidationException::withMessages(['max_fine' => 'Max fine cannot be negative.']);
                    }
                    if ((float) $data['max_fine'] > 0 && (float) $data['max_fine'] < (float) $data['fine_per_day']) {
                        throw ValidationException::withMessages(['max_fine' => 'Max fine must be 0 (no cap) or at least equal to the daily fine.']);
                    }
                }
                if ($module === 'library' && $record) {
                    $activeIssued = DB::table('library_issues')->where('library_id', $id)->whereNull('returned_at')->count();
                    if ((int) $data['copies'] < $activeIssued) {
                        throw ValidationException::withMessages(['copies' => "Cannot reduce copies below {$activeIssued} currently issued copy/copies."]);
                    }
                }
                if ($module === 'fees') {
                    $disc = (float) ($record->discount_amount ?? 0);
                    $net = round(max(0.0, (float) $data['amount'] - $disc), 2);
                    $data['net_amount'] = $net;
                    if ($data['status'] === 'Paid') {
                        if (!$record || $record->status !== 'Paid') {
                            $data['paid_amount'] = $net;
                            $data['paid_at'] = now();
                            $data['reverted_at'] = null;
                        }
                    } elseif ($record && $record->status === 'Paid' && $data['status'] === 'Pending') {
                        $data['paid_amount'] = null;
                        $data['paid_at'] = null;
                        $data['reverted_at'] = now();
                    }
                }
                if ($id) {
                    DB::table($module)->where('id', $id)->update($data + ['updated_at' => now()]);
                } else {
                    DB::table($module)->insert($data + ['created_at' => now(), 'updated_at' => now()]);
                }
                $this->activity($title.' · '.($id ? 'record updated' : 'record added'));
            }, 3);
        } catch (QueryException $exception) {
            if (!in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw $exception;
            }
            return back()->withInput()->withErrors(['record' => 'A matching record already exists or a linked record changed.']);
        }
        return redirect()->route('erp.index', $module)->with('status', $id ? 'Record updated.' : 'Record added.');
    }

    public function delete(string $module, int $id)
    {
        $this->authorizeModule($module, true);
        [$title] = $this->definition($module);
        try {
            DB::transaction(function () use ($module, $id, $title) {
                if ($sid = $this->scopedSchoolId()) {
                    $row = DB::table($module)->find($id);
                    if ($row && property_exists($row, 'school_id') && (int) $row->school_id !== $sid) {
                        abort(403, 'You cannot delete records from another school.');
                    }
                }
                if ($module === 'students') {
                    abort_unless(DB::table('students')->where('id', $id)->whereNull('deleted_at')->update(['deleted_at' => now(), 'status' => 'Inactive']), 404);
                    $this->activity($title.' · moved to Recycle Bin');
                } elseif ($module === 'classes') {
                    $activeStudents = DB::table('students')->where('class_id', $id)->whereNull('deleted_at')->count();
                    if ($activeStudents > 0) {
                        throw ValidationException::withMessages(['record' => "Cannot delete this class while {$activeStudents} active student(s) are assigned to it. Promote or reassign them first."]);
                    }
                    abort_unless(DB::table($module)->where('id', $id)->delete(), 404);
                    $this->activity($title.' · record deleted');
                } elseif ($module === 'exams') {
                    $linkedResults = DB::table('results')->where('exam_id', $id)->count();
                    if ($linkedResults > 0) {
                        throw ValidationException::withMessages(['record' => "Cannot delete this exam because {$linkedResults} result(s) are recorded for it."]);
                    }
                    abort_unless(DB::table($module)->where('id', $id)->delete(), 404);
                    $this->activity($title.' · record deleted');
                } elseif ($module === 'library') {
                    $activeIssued = DB::table('library_issues')->where('library_id', $id)->whereNull('returned_at')->count();
                    if ($activeIssued > 0) {
                        throw ValidationException::withMessages(['record' => "Cannot delete this book while {$activeIssued} copy/copies are currently issued out."]);
                    }
                    abort_unless(DB::table($module)->where('id', $id)->delete(), 404);
                    $this->activity($title.' · record deleted');
                } elseif ($module === 'transport') {
                    $boardings = DB::table('transport_boardings')->where('transport_id', $id)->count();
                    if ($boardings > 0) {
                        throw ValidationException::withMessages(['record' => "Cannot delete this route because {$boardings} boarding log(s) reference it."]);
                    }
                    abort_unless(DB::table($module)->where('id', $id)->delete(), 404);
                    $this->activity($title.' · record deleted');
                } else {
                    abort_unless(DB::table($module)->where('id', $id)->delete(), 404);
                    $this->activity($title.' · record deleted');
                }
            });
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            return redirect()->route('erp.index', $module)->withErrors(['record' => 'This record is linked to other records. Remove those links first.']);
        }
        return redirect()->route('erp.index', $module)->with('status', 'Record deleted.');
    }

    public function export(Request $request, string $module)
    {
        $this->authorizeModule($module);
        [, , , , $fields] = $this->definition($module);
        $references = $this->references($fields);
        $query = $this->records($request, $module, $fields);
        return response()->streamDownload(function () use ($fields, $references, $query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, array_column($fields, 0), ',', '"', '');
            foreach ($query->cursor() as $record) {
                $values = [];
                foreach ($fields as $field => $definition) {
                    $value = isset($references[$field])
                        ? ($record->$field !== null && isset($references[$field][$record->$field]) ? $this->referenceName($references[$field][$record->$field]) : '')
                        : $record->$field;
                    $values[] = preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', (string) $value) ? "'".$value : $value;
                }
                fputcsv($output, $values, ',', '"', '');
            }
            fclose($output);
        }, $module.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function referenceName(object $record): string
    {
        return $record->name ?? '#'.$record->id;
    }

    private function activity(string $event, ?int $schoolId = null): void
    {
        \App\Support\ActivityLog::record($event, $schoolId);
    }
}






