<?php

namespace Database\Seeders;

use App\Models\HelpArticle;
use Illuminate\Database\Seeder;

/**
 * Стартовые статьи помощи.
 *
 * Идемпотентно: `firstOrCreate` по slug, существующие статьи не перезаписываются —
 * правки, сделанные через редактор, сохраняются.
 *
 * `context_key` связывает статью с элементом интерфейса: клиент по ключу
 * подтягивает подсказку к конкретному полю/разделу.
 */
class HelpArticleSeeder extends Seeder
{
    public function run(): void
    {
        $articles = [
            [
                'slug' => 'menu-overview',
                'title' => 'Как устроено меню',
                'content' => <<<'MD'
                    ## Меню

                    Меню строится из таблицы `menu_items`. Каждый пункт может быть:

                    - **публичным** (`requires_auth = false`) — виден анонимам;
                    - **закрытым** — виден только вошедшим;
                    - **защищённым правом** (`permission`) — виден только пользователям
                      с этим правом.

                    Вложенность задаётся полем `parent_id`. Ветка скрывается целиком,
                    если недоступен родитель.
                    MD,
                'context_key' => null,
                'sort_order' => 10,
            ],
            [
                'slug' => 'menu-icon',
                'title' => 'Иконка пункта меню',
                'content' => <<<'MD'
                    ### Иконка

                    Иконка пункта меню выбирается из полного набора
                    **Material Design Icons**. Хранится имя вида `mdi:account-group`.

                    Если иконка не задана, показывается нейтральная точка.
                    MD,
                'context_key' => 'menu.icon',
                'sort_order' => 20,
            ],
            [
                'slug' => 'users-block',
                'title' => 'Блокировка пользователя',
                'content' => <<<'MD'
                    ### Блокировка

                    Блокировка останавливает вход пользователя и отзывает все его
                    токены. Разблокировка не восстанавливает старые сессии —
                    пользователю нужно войти заново.

                    Заблокировать собственную учётную запись нельзя.
                    MD,
                'context_key' => 'users.block',
                'sort_order' => 30,
            ],
            [
                'slug' => 'permissions-matrix',
                'title' => 'Матрица прав',
                'content' => <<<'MD'
                    ### Матрица прав

                    Таблица «роль × право». Отметьте галочками права, которые
                    нужны роли, и сохраните. Роль `admin` обычно получают весь
                    каталог прав.

                    Изменения применяются сразу: пользователь увидит обновлённый
                    набор прав после перезагрузки страницы.
                    MD,
                'context_key' => 'permissions.matrix',
                'sort_order' => 40,
            ],
        ];

        foreach ($articles as $article) {
            HelpArticle::firstOrCreate(
                ['slug' => $article['slug']],
                [
                    'title' => $article['title'],
                    'content' => $article['content'],
                    'context_key' => $article['context_key'],
                    'sort_order' => $article['sort_order'],
                    'is_published' => true,
                ],
            );
        }
    }
}
