<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ActivityLog
{
    public static function record(string $event, ?int $schoolId = null): void
    {
        $user = Auth::user();
        if ($schoolId === null && $user) {
            if ($imp = session('impersonating_school_id')) {
                $schoolId = (int) $imp;
            } elseif (SchoolContext::userScope($user) === 'school' && $user->school_id) {
                $schoolId = (int) $user->school_id;
            }
        }

        DB::table('erp_activity')->insert([
            'school_id' => $schoolId,
            'actor' => $user?->name ?? 'System',
            'event' => $event,
            'created_at' => now(),
        ]);
    }
}
