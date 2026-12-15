<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use App\Http\Middleware\RequirePortalRole;
use Illuminate\Routing\Middleware\SubstituteBindings;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
   ->withMiddleware(function (Middleware $middleware): void {
    // Dev Tunnels forwards HTTPS requests to the local HTTP server.
    $middleware->trustProxies(at: ['127.0.0.1', '::1'], headers: Request::HEADER_X_FORWARDED_PROTO);

    $middleware->prepend(\App\Http\Middleware\RedirectRailwayDomain::class);

    $middleware->alias(['portal' => RequirePortalRole::class]);
    $middleware->prependToPriorityList(SubstituteBindings::class, RequirePortalRole::class);
    $middleware->redirectGuestsTo(fn (Request $request) => match ($request->segment(1)) {
        'admin', 'teacher', 'student' => route($request->segment(1).'.login'),
        default => url('/'),
    });
})
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['email_code', 'account_holder', 'account_number', 'account_number_confirmation', 'ifsc']);
        $exceptions->render(function (PostTooLargeException $e, \Illuminate\Http\Request $request) {
            if ($request->isMethod('POST') && $request->is('teacher/demo-videos') && !$request->expectsJson()) {
                return response()->view('demo-videos.upload-too-large', [], 413);
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn ($request, \Throwable $e) =>
                $request->is('api/*') || $request->expectsJson()
        );

        // Handle unauthenticated API requests
        $exceptions->render(function (
            AuthenticationException $e,
            $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Please login first.',
                ], 401);
            }
        });
        // Handle API route not found errors
        $exceptions->render(function (
            NotFoundHttpException $e,
            $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'API endpoint not found.',
                ], 404);
            }
        });
        // Handle 403 Forbidden API errors
        $exceptions->render(function (
            AccessDeniedHttpException $e,
            $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to perform this action.',
                ], 403);
            }
        });

    })->create();
