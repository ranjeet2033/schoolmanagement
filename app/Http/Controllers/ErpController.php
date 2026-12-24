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

        DB::transaction(function () use ($user, $invite, $data) {
            $user->forceFill([
                'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
                'remember_token' => null,
            ])->save();

            DB::table('admin_invitations')->where('id', $invite->id)->update([
                'used_at' => now(),
                'updated_at' => now(),
            ]);
        });

        DB::table('erp_activity')->insert([
            'actor' => $user->name,
            'event' => "Activated School Admin account via invitation ({$invite->school_name})",
            'created_at' => now(),
        ]);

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
            } elseif ($module === 'chat_messages') {
                $participants = Auth::user()?->linkedParticipantNames() ?? [];
                empty($participants)
                    ? $query->whereRaw('1 = 0')
                    : $query->where(fn ($q) => $q->whereIn('sender_name', $participants)->orWhereIn('recipient_name', $participants));
            }
        }
        if ($module === 'inventory_items' && $request->boolean('low_stock')) {
            $query->whereColumn('quantity', '<=', 'reorder_level');
        }
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($query) use ($fields, $search) {
                foreach ($fields as $field => [, $type]) {
                    if (is_array($type) || in_array($type, ['text', 'email', 'textarea', 'date'], true)) {
                        $query->orWhereLike($field, '%'.$search.'%');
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
        if ($editing && isset($editing->school_id) && ($sid = $this->scopedSchoolId()) && (int) $editing->school_id !== $sid) {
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
        }
        return view('erp.records', compact('module', 'title', 'icon', 'color', 'group', 'fields', 'references', 'records', 'editing', 'inventorySummary'));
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
                        Rule::exists(substr($cleanType, 1), 'id')->where('school_id', $request->integer('school_id')),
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
                if ($record && isset($record->school_id) && ($sid = $this->scopedSchoolId()) && (int) $record->school_id !== $sid) {
                    abort(403, 'You cannot modify records from another school.');
                }

                if ($record && isset($data['school_id']) && (int) $record->school_id !== (int) $data['school_id']) {
                    throw ValidationException::withMessages(['school_id' => 'The school cannot be changed after creating a record.']);
                }
                if ($module === 'results') {
                    $exam = DB::table('exams')->lockForUpdate()->find($data['exam_id']);
                    $student = DB::table('students')->lockForUpdate()->find($data['student_id']);
                    if (!$exam || !$student || $exam->class_id !== $student->class_id || $data['marks'] > $exam->maximum) {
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
                if ($module === 'timetable' && $data['ends'] <= $data['starts']) {
                    throw ValidationException::withMessages(['ends' => 'End time must be after start time.']);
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
                    if ($row && isset($row->school_id) && (int) $row->school_id !== $sid) {
                        abort(403, 'You cannot delete records from another school.');
                    }
                }
                if ($module === 'students') {
                    abort_unless(DB::table('students')->where('id', $id)->whereNull('deleted_at')->update(['deleted_at' => now(), 'status' => 'Inactive']), 404);
                    $this->activity($title.' · moved to Recycle Bin');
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



