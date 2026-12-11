<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\AcceptHeader;
use Symfony\Component\HttpFoundation\Response;

/**
 * Выбирает язык ответа по заголовку Accept-Language.
 *
 * Языки — BCP-47 (`ru-RU`, `en`); сравнение идёт по основному подтегу,
 * поэтому `ru-RU` и `ru` дают русский. Если ни один язык из заголовка
 * не поддерживается, остаётся локаль приложения (`config('app.locale')`).
 *
 * Поддерживаемые языки — те, для которых есть каталог `lang/{locale}/`.
 */
final class SetLocale
{
    /** @var list<string> */
    private const SUPPORTED = ['en', 'ru'];

    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Accept-Language');

        $locale = is_string($header) ? $this->negotiate($header) : null;

        if ($locale !== null) {
            App::setLocale($locale);
        }

        $response = $next($request);

        // Ответ зависит от языка: кэш и прокси не должны отдавать
        // сообщение на одном языке клиенту, который просил другой.
        $response->setVary('Accept-Language', false);

        return $response;
    }

    /**
     * Первый поддерживаемый язык заголовка (порядок — по убыванию q).
     */
    private function negotiate(string $header): ?string
    {
        foreach (AcceptHeader::fromString($header)->all() as $item) {
            $tag = strtolower(trim($item->getValue()));
            $primary = explode('-', $tag)[0];

            if (in_array($tag, self::SUPPORTED, true)) {
                return $tag;
            }

            if (in_array($primary, self::SUPPORTED, true)) {
                return $primary;
            }
        }

        return null;
    }
}
