<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LOCALES = ['lv', 'en'];

    /** The account's language, then the one chosen before signing in, then Latvian. */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->cookie('locale');
        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : 'lv');

        return $next($request);
    }
}
