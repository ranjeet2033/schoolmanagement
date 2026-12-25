<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'role_id',
        'school_id',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function resolvedRole(): ?object
    {
        if ($this->role_id) {
            return DB::table('roles')->where('id', (int) $this->role_id)->first();
        }

        $roleName = $this->role ?? 'Super Admin';
        $legacySlug = match ($roleName) {
            'Super Admin', 'Platform Owner', 'Root' => 'super-admin',
            'Branch Admin', 'Group Admin' => 'branch-admin',
            'School Admin' => 'school-admin',
            'Teacher' => 'teacher',
            'Accountant' => 'accountant',
            'Student / Parent', 'Student', 'Parent' => 'student-parent',
            default => null,
        };

        if ($legacySlug) {
            $sysRole = DB::table('roles')->where('slug', $legacySlug)->where('is_system', true)->first();
            if ($sysRole) {
                return $sysRole;
            }
        }

        return DB::table('roles')->where('name', $roleName)->first();
    }

    public function isSuperAdmin(): bool
    {
        $resolved = $this->resolvedRole();
        if ($resolved) {
            return $resolved->slug === 'super-admin' && (bool) $resolved->is_system;
        }

        // Bootstrap fallback only before RolesAndPermissionsSeeder has populated roles
        return DB::table('roles')->count() === 0
            && in_array($this->role ?? 'Super Admin', ['Super Admin', 'Platform Owner', 'Root'], true);
    }

    public function isStudentParent(): bool
    {
        $resolved = $this->resolvedRole();
        if ($resolved) {
            return $resolved->slug === 'student-parent' && (bool) $resolved->is_system;
        }
        return ($this->role ?? '') === 'Student / Parent';
    }

    public function isTeacher(): bool
    {
        $resolved = $this->resolvedRole();
        if ($resolved) {
            return $resolved->slug === 'teacher' && (bool) $resolved->is_system;
        }

        return ($this->role ?? '') === 'Teacher';
    }

    public function linkedStudentIds(): ?array
    {
        if (!$this->isStudentParent()) {
            return null;
        }

        return DB::table('student_user_links')
            ->join('students', 'students.id', '=', 'student_user_links.student_id')
            ->where('student_user_links.user_id', $this->id)
            ->whereNotNull('student_user_links.verified_at')
            ->whereNull('students.deleted_at')
            ->when($this->school_id, fn ($q) => $q->where('student_user_links.school_id', (int) $this->school_id))
            ->pluck('student_user_links.student_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function linkedStudentId(): ?int
    {
        $ids = $this->linkedStudentIds();
        if ($ids === null) {
            return null;
        }

        return $ids[0] ?? 0;
    }

    public function linkedParticipantNames(): ?array
    {
        $ids = $this->linkedStudentIds();
        if ($ids === null) {
            return null;
        }

        $studentNames = !empty($ids)
            ? DB::table('students')->whereIn('id', $ids)->pluck('name')->all()
            : [];

        return array_values(array_unique(array_filter(array_merge([(string) $this->name], $studentNames))));
    }

    public function rolePermissions(): array
    {
        if ($this->isSuperAdmin()) {
            return ['*'];
        }

        $role = $this->resolvedRole();
        if (!$role) {
            return [];
        }

        return DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', $role->id)
            ->pluck('permissions.slug')
            ->all();
    }

    public function hasPermission(string $permission): bool
    {
        $impersonatingId = session('impersonating_school_id');
        if ($this->isSuperAdmin() && !$impersonatingId) {
            return true;
        }

        $effectiveSchoolId = $impersonatingId ?: $this->school_id;
        if ($effectiveSchoolId && str_starts_with($permission, 'module.')) {
            $modKey = substr($permission, 7);
            $overridesJson = DB::table('schools')->where('id', $effectiveSchoolId)->value('module_overrides');
            if ($overridesJson) {
                $overrides = json_decode($overridesJson, true);
                if (is_array($overrides) && array_key_exists($modKey, $overrides) && !$overrides[$modKey]) {
                    return false;
                }
            }
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        $perms = $this->rolePermissions();
        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }
}
