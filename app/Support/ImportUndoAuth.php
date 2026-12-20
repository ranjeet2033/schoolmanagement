<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ImportUndoAuth
{
    public const IMPORT_MODULES = [
        'students' => 'module.students',
        'staff' => 'module.staff',
        'classes' => 'module.classes',
    ];

    public static function canAccessModule(?User $user, string $module, ?int $targetSchoolId = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user || !$user->hasPermission('records.write')) {
            return false;
        }

        $permission = self::IMPORT_MODULES[$module] ?? null;
        if (!$permission || !$user->hasPermission($permission)) {
            return false;
        }

        if ($targetSchoolId !== null && !$user->isSuperAdmin()) {
            $overridesJson = DB::table('schools')->where('id', $targetSchoolId)->value('module_overrides');
            if ($overridesJson) {
                $overrides = json_decode($overridesJson, true);
                if (is_array($overrides) && array_key_exists($module, $overrides) && !$overrides[$module]) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    public static function allowedImportModules(?User $user = null, ?int $targetSchoolId = null): array
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return [];
        }

        $allowed = [];
        foreach (array_keys(self::IMPORT_MODULES) as $module) {
            if (self::canAccessModule($user, $module, $targetSchoolId)) {
                $allowed[] = $module;
            }
        }

        return $allowed;
    }

    public static function canAccessImportHub(?User $user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user || SchoolContext::isUnassignedSchoolUser($user)) {
            return false;
        }

        $sid = SchoolContext::userScope($user) === 'school'
            ? (int) $user->school_id
            : (session('impersonating_school_id') ? (int) session('impersonating_school_id') : null);

        return !empty(self::allowedImportModules($user, $sid));
    }

    public static function canRollbackSettings(?User $user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        return SchoolContext::userScope($user) === 'platform'
            && !session('impersonating_school_id')
            && $user->hasPermission('platform.settings');
    }

    public static function canRestoreStudents(?User $user = null, ?int $targetSchoolId = null): bool
    {
        return self::canAccessModule($user, 'students', $targetSchoolId);
    }

    public static function canAccessUndoCenter(?User $user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user || SchoolContext::isUnassignedSchoolUser($user)) {
            return false;
        }

        $sid = SchoolContext::userScope($user) === 'school'
            ? (int) $user->school_id
            : (session('impersonating_school_id') ? (int) session('impersonating_school_id') : null);

        return self::canRollbackSettings($user) || self::canRestoreStudents($user, $sid);
    }

    /**
     * @return array{schools: \Illuminate\Support\Collection, batches: \Illuminate\Support\Collection, allowedModules: list<string>}
     */
    public static function importHubData(User $user): array
    {
        $sid = SchoolContext::resolve($user);
        $allowedModules = self::allowedImportModules($user, $sid);
        if (empty($allowedModules)) {
            abort(403, 'You do not have permission to import any module.');
        }

        $schools = DB::table('schools')
            ->when($sid !== null, fn ($q) => $q->where('id', $sid))
            ->orderBy('name')
            ->get();

        $batches = DB::table('import_batches')
            ->join('schools', 'schools.id', '=', 'import_batches.school_id')
            ->whereIn('import_batches.module', $allowedModules)
            ->when($sid !== null, fn ($q) => $q->where('import_batches.school_id', $sid))
            ->select('import_batches.*', 'schools.name as school_name')
            ->latest('import_batches.id')
            ->limit(20)
            ->get();

        return compact('schools', 'batches', 'allowedModules');
    }
}
