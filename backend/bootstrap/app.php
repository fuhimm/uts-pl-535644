<?php

use App\Http\Middleware\CollectPrometheusMetrics;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(CollectPrometheusMetrics::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->report(function (QueryException|\PDOException $e): false {
            $request = app()->bound('request') ? request() : null;
            $actorUserId = null;

            if ($request !== null) {
                try {
                    $actorUserId = $request->user()?->id;
                } catch (\Throwable) {
                    $actorUserId = null;
                }
            }

            Log::error('Koneksi atau kueri basis data gagal', [
                'event' => 'database.connection_failed',
                'actor_user_id' => $actorUserId,
                'action' => $request ? $request->method().' /'.ltrim($request->path(), '/') : 'cli',
                'component' => 'database',
                'error_code' => (string) $e->getCode(),
                'reason' => $e->getMessage(),
            ]);

            return false;
        });
    })->create();
