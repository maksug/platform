<?php

namespace App\Providers;

use App\Data\AuditContextData;
use App\Models\User;
use App\Services\Kafka\KafkaService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Синглтон, чтобы RdKafka\Producer переиспользовался в рамках
        // процесса. Продюсер создаётся лениво, поэтому без ext-rdkafka или
        // при kafka.enabled=false объект собирается, не трогая расширение.
        $this->app->singleton(KafkaService::class);

        // Контекст аудита собирается из текущего запроса и кешируется на
        // время запроса. Резолвится лениво — в момент первой записи в журнал,
        // то есть уже после auth:sanctum: пользователь к этому моменту известен.
        $this->app->scoped(AuditContextData::class, function (Application $app): AuditContextData {
            /** @var Request $request */
            $request = $app->make('request');

            // request_id ставит middleware RequestId — только на HTTP-запросах.
            // В консоли и очереди транспорта нет: не пишем фиктивные IP и route.
            $requestId = $request->attributes->get('request_id');
            $isHttp = is_string($requestId);

            $user = $request->user();
            $user = $user instanceof User ? $user : null;

            return new AuditContextData(
                causerId: $user?->id,
                causerRole: $user?->getRoleNames()->first(),
                route: $isHttp ? $request->route()?->getName() : null,
                ip: $isHttp ? $request->ip() : null,
                userAgent: $isHttp ? $request->userAgent() : null,
                requestId: $isHttp ? $requestId : null,
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
