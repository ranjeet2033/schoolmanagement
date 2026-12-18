<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetErpLocale
{
    public const SUPPORTED = ['en', 'hi', 'bn', 'te', 'mr', 'ta', 'gu', 'kn', 'ml', 'pa', 'or', 'ur'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('erp_locale') ?: $request->cookie('erp_locale', 'en');
        if (!in_array($locale, self::SUPPORTED, true)) {
            $locale = 'en';
        }
        App::setLocale($locale);

        return $next($request);
    }
}
