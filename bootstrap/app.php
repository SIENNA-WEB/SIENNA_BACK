<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'active' => \App\Http\Middleware\ActiveUserMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(
            fn(Request $request) =>
            $request->is('api/*') ? null : '/login'
        );

        $middleware->prepend(
            \App\Http\Middleware\RequestIdMiddleware::class
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->shouldRenderJsonWhen(
            fn(Request $request, \Throwable $e) =>
            $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (
            \Throwable $e,
            Request $request
        ) {
            if (!$request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return response()->json([
                    'message' => 'Error de validación.',
                    'errors' => $e->errors(),
                ], 422);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'message' => 'Usuario no autenticado.',
                ], 401);
            }

            $status = $e instanceof HttpExceptionInterface
                ? $e->getStatusCode()
                : 500;

            $message = match ($status) {
                400 => 'Solicitud incorrecta.',
                401 => 'Usuario no autenticado.',
                403 => 'Acceso denegado.',
                404 => 'Recurso no encontrado.',
                405 => 'Método HTTP no permitido.',
                409 => 'Conflicto con el estado del recurso.',
                419 => 'Sesión expirada.',
                422 => 'Error de validación.',
                429 => 'Demasiadas solicitudes.',
                500 => 'Error interno del servidor.',
                501 => 'Funcionalidad no implementada.',
                503 => 'Servicio no disponible.',
                default => 'No fue posible procesar la solicitud.',
            };

            return response()->json(
                ['message' => $message],
                $status,
                $e instanceof HttpExceptionInterface
                    ? $e->getHeaders()
                    : []
            )->header(
                'X-Request-ID',
                $request->attributes->get('request_id', '')
            );
        });
    })->create();
