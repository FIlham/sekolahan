<?php

use App\Http\Middleware\EnsureModule;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class, 'module' => EnsureModule::class, 'abilities' => CheckForAnyAbility::class]);
        $middleware->append(SecurityHeaders::class);
        $middleware->redirectGuestsTo(fn () => null); // API selalu menjawab 401 JSON, bukan redirect
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // Balapan dua request membuat data yang sama: constraint database menolak duplikat;
        // jawab 422 yang bisa diulang pengguna, bukan 500.
        $exceptions->render(function (UniqueConstraintViolationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return false;
            }

            return response()->json([
                'message' => 'Data yang sama sudah ada, mungkin baru saja dibuat. Muat ulang lalu coba lagi.',
                'errors' => [],
            ], 422);
        });
    })->create();
