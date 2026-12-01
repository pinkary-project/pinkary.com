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
        if (config('app.env') !== 'production' && ! $request->is('__sunset-preview')) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            return response()->json(['message' => 'Pinkary has shut down.'], Response::HTTP_GONE);
        }

        return response()->view('sunset');
    }
}
