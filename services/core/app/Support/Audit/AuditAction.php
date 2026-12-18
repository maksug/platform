<?php

declare(strict_types=1);

namespace App\Support\Audit;

/**
 * Допустимые действия в журнале аудита.
 *
 * Строки попадают в колонку `audit_logs.action` и в ответы API, поэтому
 * менять их нельзя — только добавлять новые. Единый список нужен, чтобы
 * фильтры фронта и тесты ссылались на константы, а не на строки-литералы.
 */
enum AuditAction: string
{
    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';
    case UserDeleted = 'user.deleted';
    case UserRoleAssigned = 'user.role.assigned';
    case UserBlocked = 'user.blocked';
    case UserUnblocked = 'user.unblocked';
    case UserAuthenticated = 'user.authenticated';
    case UserLogout = 'user.logout';

    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleDeleted = 'role.deleted';
    case RolePermissionsUpdated = 'role.permissions.updated';

    case MenuItemCreated = 'menu_item.created';
    case MenuItemUpdated = 'menu_item.updated';
    case MenuItemDeleted = 'menu_item.deleted';

    case HelpArticleCreated = 'help_article.created';
    case HelpArticleUpdated = 'help_article.updated';
    case HelpArticleDeleted = 'help_article.deleted';
}
