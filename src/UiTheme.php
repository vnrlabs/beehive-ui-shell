<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell;

interface UiTheme
{
    public function publicLayout(): string;

    public function adminLayout(): string;
}
