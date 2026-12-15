<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        // Pengecualian CSRF untuk endpoint publik pengecekan NIK
        $middleware->preventRequestForgery(except: [
            'api/check-nik',
            'api/pendaftaran',
            // 'api/health'
        ]);

        // Baru mau di tambahkan
        $middleware->append(HandleCors::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Tangani jika user mengakses endpoint 'verified' tapi email belum terverifikasi
        $exceptions->render(function (AuthenticationException $e, $request) {
            if($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthenticated. Silahkan login terlebih dahulu.'
                ], 401);
            }
        });
    })->create();
