<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell;

use Illuminate\View\Factory;

/** @internal */
final class BladeView
{
    public static function exists(Factory $views, string $name): bool
    {
        return preg_match('/\A[a-zA-Z0-9_-]+::[a-zA-Z0-9_-]+(?:[.\/][a-zA-Z0-9_-]+)*\z/', $name) === 1
            && $views->exists($name) && str_ends_with($views->getFinder()->find($name), '.blade.php');
    }
}
