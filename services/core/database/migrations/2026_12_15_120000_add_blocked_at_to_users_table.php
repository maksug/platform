<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Блокировка учётной записи админом.
 *
 * Состояние хранится одним полем: `blocked_at IS NULL` — пользователь активен,
 * заполнено — заблокирован (и сразу видно, когда это произошло). Отдельного
 * булева флага нет, чтобы состояние и момент блокировки не разъезжались.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('blocked_at');
        });
    }
};
