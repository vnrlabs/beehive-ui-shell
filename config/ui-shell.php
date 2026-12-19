<?php

declare(strict_types=1);

use VnrLabs\Beehive\UiShell\DefaultTheme;

return [
    'theme' => DefaultTheme::class,
    'brand' => null,
    'vite_entries' => [],
    'admin' => [
        'enabled' => false,
        'prefix' => 'admin',
        'guard' => null,
    ],
];
