<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RequestIdMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $requestId = (string) Str::uuid();

        $request->attributes->set(
            'request_id',
            $requestId
        );

        Log::withContext([
            'request_id' => $requestId,
        ]);

        $start = microtime(true);

        try {
            $response = $next($request);

            $response->headers->set(
                'X-Request-ID',
                $requestId
            );

            Log::info('api_request', [
                'method' => $request->method(),
                'route' => $request->route()?->uri(),
                'status' => $response->getStatusCode(),
                'duration_ms' => round(
                    (microtime(true) - $start) * 1000,
                    2
                ),
            ]);

            return $response;

        } catch (Throwable $e) {

            Log::error('api_exception', [
                'method' => $request->method(),
                'route' => $request->route()?->uri(),
                'exception' => get_class($e),
            ]);

            throw $e;
        }
    }
}