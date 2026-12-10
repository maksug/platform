<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Контекст HTTP-запроса для журнала аудита.
 *
 * Собирается в request-скоупе из текущего запроса (AppServiceProvider),
 * поэтому Action и AuditLogger не знают про HTTP: они получают готовый DTO.
 * В консоли/очереди контекст пустой — журнал пишется без IP, route и user-agent.
 */
final readonly class AuditContextData
{
    public function __construct(
        public ?int $causerId = null,
        public ?string $causerRole = null,
        public ?string $route = null,
        public ?string $ip = null,
        public ?string $userAgent = null,
        public ?string $requestId = null,
        public ?int $statusCode = null,
    ) {}
}
