<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class StudentLinkResolver
{
    public static function migrateLegacyLinks(): void
    {
        $roleId = DB::table('roles')->where('slug', 'student-parent')->value('id');
        $users = DB::table('users')
            ->where(function ($q) use ($roleId) {
                $q->where('role', 'Student / Parent');
                if ($roleId) {
                    $q->orWhere('role_id', $roleId);
                }
            })
            ->whereNotNull('school_id')
            ->get(['id', 'name', 'school_id']);

        foreach ($users as $u) {
            $alreadyLinked = DB::table('student_user_links')->where('user_id', $u->id)->exists();
            if ($alreadyLinked) {
                continue;
            }

            $cleanName = trim((string) preg_replace('/\s*\((student|parent)\)\s*$/i', '', (string) $u->name));
            $matches = DB::table('students')
                ->where('school_id', $u->school_id)
                ->whereNull('deleted_at')
                ->where(function ($q) use ($cleanName, $u) {
                    $q->where('name', $cleanName)->orWhere('name', $u->name);
                })
                ->pluck('id');

            if ($matches->count() === 1) {
                DB::table('student_user_links')->updateOrInsert(
                    ['user_id' => $u->id, 'student_id' => $matches->first()],
                    [
                        'school_id' => $u->school_id,
                        'relationship' => str_contains(strtolower((string) $u->name), 'parent') ? 'guardian' : 'student',
                        'verified_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            } else {
                DB::table('student_link_reviews')->updateOrInsert(
                    ['user_id' => $u->id, 'status' => 'pending'],
                    [
                        'school_id' => $u->school_id,
                        'reason' => $matches->count() > 1 ? 'ambiguous_name' : 'unmatched',
                        'candidate_student_ids' => json_encode($matches->values()->all()),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
