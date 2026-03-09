<?php

use App\Support\ApiErrorResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $exception, Request $request) {
            return ApiErrorResponse::make(
                request: $request,
                status: 422,
                code: 'VALIDATION_FAILED',
                message: 'Periksa input Anda lalu coba lagi.',
                errors: $exception->errors(),
            );
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return ApiErrorResponse::make(
                request: $request,
                status: 401,
                code: 'AUTH_UNAUTHORIZED',
                message: 'Sesi Anda sudah berakhir. Silakan masuk kembali.',
            );
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            return ApiErrorResponse::make(
                request: $request,
                status: 403,
                code: 'AUTH_FORBIDDEN',
                message: 'Anda tidak memiliki izin untuk melakukan ini.',
            );
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            return ApiErrorResponse::make(
                request: $request,
                status: 404,
                code: 'RESOURCE_NOT_FOUND',
                message: 'Data yang Anda minta tidak ditemukan.',
            );
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            $status = $exception->getStatusCode();

            if ($status === 429) {
                return ApiErrorResponse::make(
                    request: $request,
                    status: 429,
                    code: 'TOO_MANY_REQUESTS',
                    message: 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.',
                );
            }

            if ($status === 403) {
                return ApiErrorResponse::make(
                    request: $request,
                    status: 403,
                    code: 'AUTH_FORBIDDEN',
                    message: 'Anda tidak memiliki izin untuk melakukan ini.',
                );
            }

            if ($status === 404) {
                return ApiErrorResponse::make(
                    request: $request,
                    status: 404,
                    code: 'RESOURCE_NOT_FOUND',
                    message: 'Data yang Anda minta tidak ditemukan.',
                );
            }

            if ($status === 401) {
                return ApiErrorResponse::make(
                    request: $request,
                    status: 401,
                    code: 'AUTH_UNAUTHORIZED',
                    message: 'Sesi Anda sudah berakhir. Silakan masuk kembali.',
                );
            }

            return null;
        });

        $exceptions->render(function (\Throwable $exception, Request $request) {
            return ApiErrorResponse::make(
                request: $request,
                status: 500,
                code: 'INTERNAL_SERVER_ERROR',
                message: 'Terjadi kesalahan pada sistem. Silakan coba lagi nanti.',
            );
        });
    })->create();
