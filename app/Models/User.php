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

    public function isSuperAdmin(): bool
    {
        $role = $this->role ?? 'Super Admin';
        return in_array($role, ['Super Admin', 'Platform Owner', 'Root'], true);
    }

    public function isStudentParent(): bool
    {
        return ($this->role ?? '') === 'Student / Parent';
    }

    public function linkedStudentId(): ?int
    {
        if (!$this->isStudentParent()) {
            return null;
        }
        $cleanName = trim((string) preg_replace('/\s*\((student|parent)\)\s*$/i', '', (string) $this->name));
        $id = DB::table('students')
            ->when($this->school_id, fn ($q) => $q->where('school_id', $this->school_id))
            ->whereNull('deleted_at')
            ->where(function ($q) use ($cleanName) {
                $q->where('name', $cleanName)->orWhere('name', $this->name);
            })
            ->value('id');

        return $id ? (int) $id : 0;
    }

    public function rolePermissions(): array
    {
        if ($this->isSuperAdmin()) {
            return ['*'];
        }

        $roleName = $this->role ?? 'Super Admin';
        $roleId = DB::table('roles')->where('name', $roleName)->value('id');
        if (!$roleId) {
            return [];
        }

        return DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', $roleId)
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
