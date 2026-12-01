<?php

use App\Exceptions\InvalidIntakeTransitionException;
use App\Exceptions\MissingPermissionException;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            EnsureUserIsActive::class,
        ]);

        $middleware->alias([
            'permission' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (InvalidIntakeTransitionException $e, Request $request) {
            if ($request->header('X-Inertia')) {
                return back()->withErrors([
                    'intake' => $e->getMessage(),
                ]);
            }

            $payload = [
                'message' => $e->getMessage(),
                'errors' => ['intake' => [$e->getMessage()]],
            ];

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json($payload, 422);
            }

            return response($e->getMessage(), 422);
        });

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($response->getStatusCode() !== 403 || $request->user() === null) {
                return $response;
            }

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return $response;
            }

            $permission = null;
            $current = $exception;

            while ($current instanceof Throwable) {
                if ($current instanceof MissingPermissionException) {
                    $permission = $current->permission;
                    break;
                }

                $current = $current->getPrevious();
            }

            return Inertia::render('errors/403', [
                'permission' => $permission,
                'message' => "You don't have permission to view this page.",
            ])->toResponse($request)->setStatusCode(403);
        });
    })->create();
