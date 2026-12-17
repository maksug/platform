<?php

/*
|--------------------------------------------------------------------------
| Сообщения API (en)
|--------------------------------------------------------------------------
|
| Тексты ошибок публичного API. Язык ответа выбирается заголовком
| Accept-Language (middleware SetLocale); ключи дублируются в
| lang/ru/api.php. Английский — fallback (APP_FALLBACK_LOCALE).
|
*/

return [

    'auth' => [
        'invalid_credentials' => 'The provided credentials are incorrect.',
        'unauthenticated' => 'Unauthenticated.',
        'forbidden' => 'Forbidden.',
    ],

    'role' => [
        'required' => 'A role is required: a user has exactly one role.',
        'not_found' => 'No such role.',
        'in_use' => 'The role is assigned to users and cannot be deleted.',
    ],

    'permission' => [
        'required' => 'Specify the list of permissions.',
        'unknown' => 'Unknown permission.',
    ],

    'menu' => [
        'has_children' => 'The menu item has sub-items and cannot be deleted.',
        'cycle' => 'The parent cannot be a sub-item of this item.',
    ],

    'user' => [
        'self_block' => 'You cannot block your own account.',
        'blocked' => 'The account is blocked.',
        'block_required' => 'Specify whether to block the account or unblock it.',
    ],

];
