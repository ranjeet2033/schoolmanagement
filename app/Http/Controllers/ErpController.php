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
        $request->session()->regenerate();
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

    public function quickLogin(Request $request)
    {
        abort_unless(app()->environment('local'), 404);
        $role = (string) $request->input('role');
        $user = User::where('role', $role)->first() ?? abort(404, 'Demo role account not found.');
        Auth::login($user);
        $request->session()->regenerate();
        $this->activity("Quick signed in as {$user->role}");
        return redirect()->route('dashboard');
    }

    private function scopedSchoolId(): ?int
    {
        if ($imp = session('impersonating_school_id')) {
            return (int) $imp;
        }
        $user = Auth::user();
        if ($user && !$user->isSuperAdmin() && !$user->hasPermission('platform.schools') && $user->school_id) {
            return (int) $user->school_id;
        }
        return null;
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
        abort_unless(Auth::user()?->hasPermission('reports.view'), 403);
        $sid = $this->scopedSchoolId();
        $schools = DB::table('schools')->when($sid, fn ($q) => $q->where('id', $sid))->orderBy('name')->get();
        $students = DB::table('students')->when($sid, fn ($q) => $q->where('school_id', $sid))->selectRaw('school_id, count(*) as total')->groupBy('school_id')->pluck('total', 'school_id');
        $fees = DB::table('fees')->when($sid, fn ($q) => $q->where('school_id', $sid))->selectRaw('school_id, status, sum(amount) as total')->groupBy('school_id', 'status')->get()->groupBy('school_id');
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
            if (is_string($type) && str_starts_with($type, '@')) {
                $table = substr($type, 1);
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
        $studentScopeId = Auth::user()?->linkedStudentId();
        if ($studentScopeId !== null) {
            if ($module === 'students') {
                $query->where('id', $studentScopeId);
            } elseif (isset($fields['student_id'])) {
                $query->where('student_id', $studentScopeId);
            }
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
        $studentScopeId = Auth::user()?->linkedStudentId();
        if ($editing && $studentScopeId !== null) {
            $ownerId = $module === 'students' ? (int) $editing->id : (int) ($editing->student_id ?? $studentScopeId);
            abort_if($ownerId !== $studentScopeId, 403, 'You can only access your own records.');
        }
        return view('erp.records', compact('module', 'title', 'icon', 'color', 'group', 'fields', 'references', 'records', 'editing'));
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
                    $value = isset($references[$field]) ? $this->referenceName($references[$field][$record->$field]) : $record->$field;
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

    private function activity(string $event): void
    {
        DB::table('erp_activity')->insert(['actor' => Auth::user()->name, 'event' => $event, 'created_at' => now()]);
    }
}



