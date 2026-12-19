<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell\Navigation;

interface NavigationRegistry
{
    /** @return iterable<NavigationItem> Validated items in tree order. */
    public function items(string $area): iterable;
}
