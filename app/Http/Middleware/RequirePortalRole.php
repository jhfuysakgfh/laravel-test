<?php

namespace App\Http\Middleware;

use App\Models\DemoVideo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePortalRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        abort_unless($request->user()?->role === $role, 403);

        // Preserve the student's class restriction even on direct media and checkout URLs.
        $demo = $request->route('demoVideo');
        if ($role === 'student' && $demo !== null) {
            abort_unless(DemoVideo::whereKey($demo instanceof DemoVideo ? $demo->getKey() : $demo)
                ->forStudentClass($request->user())->exists(), 404);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
