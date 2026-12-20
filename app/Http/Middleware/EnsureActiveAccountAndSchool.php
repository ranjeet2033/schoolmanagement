<?php

namespace App\Http\Middleware;

use App\Support\SchoolContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccountAndSchool
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ($err = SchoolContext::statusError($user))) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            if ($request->expectsJson()) {
                abort(403, $err);
            }
            return redirect()->route('login')->withErrors(['email' => $err]);
        }

        return $next($request);
    }
}
