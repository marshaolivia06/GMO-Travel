<?php

declare(strict_types=1);

use App\Helpers\ApiResponse;
use App\Support\MissingRecord;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Modules\Identity\Exceptions\AccountNotUsable;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: ['172.16.11.6', '172.16.11.25', '192.168.240.0/20']);
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('api/*') ? null : '/login');

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(static function (NotFoundHttpException $exception, Request $request) {
            $missing = $exception->getPrevious();

            if (! $missing instanceof ModelNotFoundException || ! ($request->is('api/*') || $request->expectsJson())) {
                return null;
            }

            return ApiResponse::error(MissingRecord::sentence($missing), Response::HTTP_NOT_FOUND);
        });

        $exceptions->render(fn (AccountNotUsable $exception) => ApiResponse::error(
            $exception->getMessage(),
            Response::HTTP_FORBIDDEN,
            [],
            ['status' => $exception->status->value],
        ));
    })->create();
