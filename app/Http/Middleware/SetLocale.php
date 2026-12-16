<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * API requests answer in the language the app asks for (`Accept-Language`). Everything else, the dashboard
     * included, stays in the default locale (`config('app.locale')`, Arabic).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*')) {
            app()->setLocale($request->getPreferredLanguage(supportedLocales()->toArray()));
        }

        return $next($request);
    }
}
