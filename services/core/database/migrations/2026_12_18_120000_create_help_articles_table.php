<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_articles', function (Blueprint $table): void {
            $table->id();

            // Стабильный адрес статьи в URL и API (например `menu-icon`).
            $table->string('slug', 150);

            $table->string('title', 200);

            // Текст статьи в Markdown.
            $table->longText('content');

            // Ключ элемента интерфейса для контекстной подсказки
            // (например `menu.icon`). Null — обычная статья из каталога.
            $table->string('context_key', 150)->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            // Черновики (is_published = false) не отдаются в публичном API.
            $table->boolean('is_published')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'sort_order']);
            $table->index('context_key');
        });

        // slug уникален среди непомеченных удалёнными записей.
        DB::statement(
            'create unique index help_articles_slug_unique on help_articles (slug) where deleted_at is null'
        );

        // context_key уникален там, где задан; NULL не участвует в уникальности.
        DB::statement(
            'create unique index help_articles_context_key_unique on help_articles (context_key) where deleted_at is null and context_key is not null'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('help_articles');
    }
};
