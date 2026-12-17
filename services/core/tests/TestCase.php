<?php

namespace Tests;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Базовые роли и права из сидеров доступны в каждом Feature-тесте:
     * проверки middleware `permission:*` и `UserResource.permissions`
     * должны видеть тот же каталог, что и приложение.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }
}
