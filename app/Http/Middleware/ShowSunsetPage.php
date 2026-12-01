<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class ShowSunsetPage
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/*')) {
            return $next($request);
        }

        if (config('app.env') !== 'production' && ! $request->is('__sunset-preview')) {
            return $next($request);
        }

        return response()->view('sunset');
    }
}
