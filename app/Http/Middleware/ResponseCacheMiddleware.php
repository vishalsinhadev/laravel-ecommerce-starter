<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;

class ResponseCacheMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $key = 'request|' . $request->url();
        if ($request->get('refresh-cache', 0) == 1) {
            Cache::forget($key);
            $key = 'request|' . $request->url();
        }

        return Cache::remember($key, Date::now(null)->addMinutes(5), function () use ($request, $next) {
            return $next($request);
        });
    }
}
