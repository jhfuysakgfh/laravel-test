<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectRailwayDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getHost(), ['tution.up.railway.app', 'www.seekhoza.com'], true)
            && rtrim(config('app.url'), '/') === 'https://seekhoza.com'
            && !$request->is('up')) {
            return redirect()->away('https://seekhoza.com'.$request->getRequestUri(), 308);
        }

        return $next($request);
    }
}
