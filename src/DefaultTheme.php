<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell;

final class DefaultTheme implements UiTheme
{
    public function publicLayout(): string
    {
        return 'ui-shell::themes.default.public';
    }

    public function adminLayout(): string
    {
        return 'ui-shell::themes.default.admin';
    }
}
