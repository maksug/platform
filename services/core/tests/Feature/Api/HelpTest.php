<?php

use App\Models\AuditLog;
use App\Models\HelpArticle;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| GET /api/v1/help — чтение помощи (auth:sanctum)
|--------------------------------------------------------------------------
|
| Каталог и статьи доступны любому вошедшему. Черновики (is_published = false)
| не отдаются ни в списке, ни по slug, ни по контексту.
|
*/

it('requires authentication to read help', function () {
    $this->getJson('/api/v1/help')->assertUnauthorized();
    $this->getJson('/api/v1/help/some-slug')->assertUnauthorized();
});

it('lists only published articles', function () {
    $user = User::factory()->role('user')->create();

    HelpArticle::factory()->create(['slug' => 'visible', 'title' => 'Видимая', 'is_published' => true]);
    HelpArticle::factory()->draft()->create(['slug' => 'hidden', 'title' => 'Черновик']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'visible');
});

it('searches articles by title', function () {
    $user = User::factory()->role('user')->create();

    HelpArticle::factory()->create(['slug' => 'alpha', 'title' => 'Настройка прав']);
    HelpArticle::factory()->create(['slug' => 'beta', 'title' => 'Работа с меню']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help?search=прав')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'alpha');
});

it('returns an article by slug', function () {
    $user = User::factory()->role('user')->create();
    HelpArticle::factory()->create(['slug' => 'guide', 'title' => 'Руководство', 'content' => '# Заголовок']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help/guide')
        ->assertOk()
        ->assertJsonPath('data.slug', 'guide')
        ->assertJsonPath('data.content', '# Заголовок');
});

it('returns 404 for an unknown slug', function () {
    $user = User::factory()->role('user')->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help/missing')
        ->assertNotFound();
});

it('returns 404 for a draft by slug', function () {
    $user = User::factory()->role('user')->create();
    HelpArticle::factory()->draft()->create(['slug' => 'draft-only']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help/draft-only')
        ->assertNotFound();
});

it('returns a contextual hint by context key', function () {
    $user = User::factory()->role('user')->create();
    HelpArticle::factory()->context('menu.icon')->create(['slug' => 'icon-hint', 'title' => 'Иконка']);

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help/context/menu.icon')
        ->assertOk()
        ->assertJsonPath('data.slug', 'icon-hint')
        ->assertJsonPath('data.context_key', 'menu.icon');
});

it('returns 404 for an unknown context', function () {
    $user = User::factory()->role('user')->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help/context/nope')
        ->assertNotFound();
});

/*
|--------------------------------------------------------------------------
| CRUD /api/v1/help-articles — редактор (permission:help.manage)
|--------------------------------------------------------------------------
*/

it('requires help.manage for the editor', function () {
    $user = User::factory()->role('user')->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help-articles')
        ->assertForbidden();
});

it('lists all articles including drafts for admin', function () {
    $admin = User::factory()->role('admin')->create();

    HelpArticle::factory()->create(['slug' => 'published']);
    HelpArticle::factory()->draft()->create(['slug' => 'draft']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson('/api/v1/help-articles')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('returns a draft article for the editor by id', function () {
    $admin = User::factory()->role('admin')->create();
    $draft = HelpArticle::factory()->draft()->create(['slug' => 'draft-id', 'content' => 'Черновик']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->getJson("/api/v1/help-articles/{$draft->id}")
        ->assertOk()
        ->assertJsonPath('data.slug', 'draft-id')
        ->assertJsonPath('data.content', 'Черновик')
        ->assertJsonPath('data.is_published', false);
});

it('requires help.manage to read a draft by id', function () {
    $user = User::factory()->role('user')->create();
    $draft = HelpArticle::factory()->draft()->create();

    $this->withToken($user->createToken('test')->plainTextToken)
        ->getJson("/api/v1/help-articles/{$draft->id}")
        ->assertForbidden();
});

it('creates an article and logs it', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/help-articles', [
            'slug' => 'new-guide',
            'title' => 'Новое руководство',
            'content' => 'Текст',
            'context_key' => 'users.block',
        ])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'new-guide')
        ->assertJsonPath('data.context_key', 'users.block');

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'help_article.created',
        'subject_type' => HelpArticle::class,
    ]);
});

it('rejects an invalid slug format', function () {
    $admin = User::factory()->role('admin')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/help-articles', [
            'slug' => 'Not Valid Slug',
            'title' => 'Заголовок',
            'content' => 'Текст',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('slug');
});

it('rejects a duplicate slug', function () {
    $admin = User::factory()->role('admin')->create();
    HelpArticle::factory()->create(['slug' => 'taken']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/help-articles', [
            'slug' => 'taken',
            'title' => 'Другая',
            'content' => 'Текст',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('slug');
});

it('rejects a duplicate context key', function () {
    $admin = User::factory()->role('admin')->create();
    HelpArticle::factory()->context('menu.icon')->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/help-articles', [
            'slug' => 'another',
            'title' => 'Другая',
            'content' => 'Текст',
            'context_key' => 'menu.icon',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('context_key');
});

it('updates an article and logs the changed fields', function () {
    $admin = User::factory()->role('admin')->create();
    $article = HelpArticle::factory()->create(['title' => 'Старое']);

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->putJson("/api/v1/help-articles/{$article->id}", ['title' => 'Новое'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Новое');

    $log = AuditLog::query()
        ->where('action', 'help_article.updated')
        ->sole();

    expect($log->properties)->toEqual(['fields' => ['title']]);
});

it('soft-deletes an article and logs it', function () {
    $admin = User::factory()->role('admin')->create();
    $article = HelpArticle::factory()->create();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->deleteJson("/api/v1/help-articles/{$article->id}")
        ->assertNoContent();

    expect($article->refresh()->trashed())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'help_article.deleted',
        'subject_id' => $article->id,
    ]);
});

it('allows reusing a slug after soft delete', function () {
    $admin = User::factory()->role('admin')->create();
    $article = HelpArticle::factory()->create(['slug' => 'reusable']);
    $article->delete();

    $this->withToken($admin->createToken('test')->plainTextToken)
        ->postJson('/api/v1/help-articles', [
            'slug' => 'reusable',
            'title' => 'Воссозданная',
            'content' => 'Текст',
        ])
        ->assertCreated();
});
