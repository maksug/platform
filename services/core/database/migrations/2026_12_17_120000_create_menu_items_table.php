<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table): void {
            $table->id();

            // Дерево меню: parent_id = null — корневой пункт.
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('menu_items')
                ->nullOnDelete();

            $table->string('label', 100);
            $table->string('icon', 100)->nullable();

            // Ссылка пункта: имя маршрута SPA либо внешний URL. Ровно одно
            // из двух (проверяется валидацией); оба null — группа-разделитель.
            $table->string('route_name', 100)->nullable();
            $table->string('url', 2048)->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            // Право из каталога App\Support\Auth\Permission; null — пункт
            // виден любому вошедшему. requires_auth = false — виден анониму.
            $table->string('permission', 100)->nullable();
            $table->boolean('requires_auth')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['parent_id', 'sort_order']);
            $table->index('permission');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
