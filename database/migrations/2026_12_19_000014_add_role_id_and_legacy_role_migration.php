<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
            });
        }

        $coreSlugs = ['super-admin', 'school-admin', 'branch-admin', 'teacher', 'accountant', 'student-parent'];

        // Ensure non-core roles are explicitly marked is_system = false
        DB::table('roles')->whereNotIn('slug', $coreSlugs)->update(['is_system' => false]);

        $rolesBySlug = DB::table('roles')->get()->keyBy('slug');
        $rolesByName = DB::table('roles')->get()->keyBy('name');

        // Reviewed legacy role alias -> canonical system role slug
        $aliasToSlug = [
            'Super Admin' => 'super-admin',
            'Platform Owner' => 'super-admin',
            'Root' => 'super-admin',
            'School Admin' => 'school-admin',
            'Branch Admin' => 'branch-admin',
            'Group Admin' => 'branch-admin',
            'Teacher' => 'teacher',
            'Accountant' => 'accountant',
            'Student / Parent' => 'student-parent',
            'Student' => 'student-parent',
            'Parent' => 'student-parent',
        ];

        $users = DB::table('users')->whereNull('role_id')->get(['id', 'role']);
        foreach ($users as $u) {
            $roleName = $u->role ?? 'Super Admin';
            $targetRole = null;

            if (isset($aliasToSlug[$roleName]) && $rolesBySlug->has($aliasToSlug[$roleName])) {
                $targetRole = $rolesBySlug->get($aliasToSlug[$roleName]);
            } elseif ($rolesByName->has($roleName)) {
                $targetRole = $rolesByName->get($roleName);
            }

            if ($targetRole) {
                DB::table('users')->where('id', $u->id)->update([
                    'role_id' => $targetRole->id,
                    'role' => $targetRole->name,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('role_id');
            });
        }
    }
};
