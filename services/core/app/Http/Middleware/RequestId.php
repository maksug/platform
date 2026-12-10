<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Присваивает запросу идентификатор и возвращает его клиенту.
 *
 * Идентификатор берётся из заголовка X-Request-Id (если это UUID),
 * иначе генерируется. По нему запись журнала аудита связывается
 * с конкретным запросом в логах приложения.
 */
final class RequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('X-Request-Id');
        $requestId = is_string($header) && Str::isUuid($header)
            ? $header
            : (string) Str::uuid();

        $request->attributes->set('request_id', $requestId);

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
