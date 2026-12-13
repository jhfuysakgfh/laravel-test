<?php

namespace App\Http\Middleware;

use App\Models\DemoVideo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StudentMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            return redirect()->route('student.login');
        }

        if ($request->user()->role !== 'student') {
            abort(403, 'You are not authorized to access this page.');
        }

        $demo = $request->route('demoVideo');
        if ($demo !== null) {
            abort_unless(DemoVideo::whereKey($demo instanceof DemoVideo ? $demo->getKey() : $demo)
                ->forStudentClass($request->user())->exists(), 404);
        }

        return $next($request);
    }
}
