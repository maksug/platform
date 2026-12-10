<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Журнал действий пользователей в админке.
 *
 * Таблица immut-журнала: записи не редактируются и не удаляются
 * приложением, поэтому `softDeletes()` здесь сознательно отсутствует —
 * это исключение из общего правила проекта (см. services/core/agents.md).
 *
 * `causer_role` денормализован: роль у пользователя одна и её могут
 * сменить, а журнал должен показывать роль на момент действия.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Что произошло: user.created, user.role.assigned, role.deleted...
            $table->string('action', 100);

            // Кто: пользователь и его роль на момент действия.
            $table->foreignId('causer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('causer_role', 50)->nullable();

            // Над чем: морфная ссылка без Eloquent-связей (журнал не должен
            // зависеть от существования субъекта — он может быть удалён).
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            // Контекст действия: только белый список полей из AuditLogger.
            // NULL означает «контекста нет» (например, удаление без деталей).
            $table->jsonb('properties')->nullable();

            // Транспортный контекст запроса.
            $table->string('route', 190)->nullable();
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->uuid('request_id')->nullable();
            $table->unsignedSmallInteger('status_code')->nullable();

            $table->timestampTz('occurred_at');

            // «Что делал пользователь X, последние сверху».
            $table->index(['causer_id', 'occurred_at']);
            // «История объекта Y».
            $table->index(['subject_type', 'subject_id']);
            // «Кто и когда делал действие Z».
            $table->index(['action', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
