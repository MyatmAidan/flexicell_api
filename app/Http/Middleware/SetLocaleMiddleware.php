<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->header('X-Locale') ?? $request->getPreferredLanguage(['en', 'my']) ?? 'en';
        if (in_array($locale, ['en', 'my'], true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
