<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SchoolContext
{
    public const LEGACY_PLATFORM_ROLES = [
        'Super Admin',
        'Platform Owner',
        'Root',
        'Support Manager',
        'Billing Manager',
        'Developer',
    ];

    public static function roleScope(?string $roleName, ?User $user = null): string
    {
        if (!$roleName && $user) {
            $roleName = $user->role;
        }
        if (!$roleName || in_array($roleName, self::LEGACY_PLATFORM_ROLES, true)) {
            return 'platform';
        }

        $scope = DB::table('roles')->where('name', $roleName)->value('scope');
        if ($scope === 'platform' || $scope === 'school') {
            return $scope;
        }

        return 'school';
    }

    public static function userScope(?User $user = null): string
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return 'platform';
        }
        if ($user->isSuperAdmin()) {
            return 'platform';
        }
        if ($resolved = $user->resolvedRole()) {
            return $resolved->scope === 'platform' ? 'platform' : 'school';
        }

        return self::roleScope($user->role, $user);
    }

    public static function isUnassignedSchoolUser(?User $user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user || self::userScope($user) !== 'school') {
            return false;
        }

        if (!$user->school_id) {
            return true;
        }

        return !DB::table('schools')->where('id', (int) $user->school_id)->exists();
    }

    /**
     * Resolve the active school ID for the current request/user.
     * - Blocks unassigned school-scoped users with 403.
     * - Preserves impersonation for platform-scoped users.
     * - Preserves platform-wide oversight (returns null unless $fallbackFirstForPlatform is true).
     */
    public static function resolve(?User $user = null, bool $fallbackFirstForPlatform = false): ?int
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return null;
        }

        $scope = self::userScope($user);

        if ($scope === 'platform') {
            if ($imp = session('impersonating_school_id')) {
                return (int) $imp;
            }
            if ($fallbackFirstForPlatform) {
                $firstId = DB::table('schools')->orderBy('id')->value('id');
                return $firstId ? (int) $firstId : null;
            }
            return null;
        }

        // School-scoped user: must have a valid assigned school_id.
        if (self::isUnassignedSchoolUser($user)) {
            abort(403, 'No school is assigned to your account. Ask an administrator to assign your school branch.');
        }

        return (int) $user->school_id;
    }

    public static function enforce(int $recordSchoolId, ?User $user = null, string $message = 'You are not authorized to access records from another school.'): ?int
    {
        $sid = self::resolve($user);
        if ($sid !== null && $recordSchoolId !== $sid) {
            abort(403, $message);
        }

        return $sid;
    }

    public static function statusError(?User $user): ?string
    {
        if (!$user) {
            return null;
        }
        if (($user->status ?? 'Active') !== 'Active') {
            return 'Your account is suspended or inactive. Please contact an administrator.';
        }
        if (self::userScope($user) === 'school' && $user->school_id) {
            $schoolStatus = DB::table('schools')->where('id', (int) $user->school_id)->value('status');
            if ($schoolStatus !== 'Active') {
                return 'Your school is currently suspended or inactive. Please contact platform support.';
            }
        }
        return null;
    }

    public static function incompleteSchoolUsers(): Collection
    {
        $schoolRoleNames = DB::table('roles')
            ->where('scope', 'school')
            ->pluck('name')
            ->all();

        if (empty($schoolRoleNames)) {
            return collect();
        }

        $validSchoolIds = DB::table('schools')->pluck('id')->all();

        return DB::table('users')
            ->whereIn('role', $schoolRoleNames)
            ->where(function ($q) use ($validSchoolIds) {
                $q->whereNull('school_id');
                if (!empty($validSchoolIds)) {
                    $q->orWhereNotIn('school_id', $validSchoolIds);
                }
            })
            ->orderByDesc('id')
            ->get(['id', 'name', 'email', 'role', 'school_id', 'created_at']);
    }
}
