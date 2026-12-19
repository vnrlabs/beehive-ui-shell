<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell\Navigation;

interface NavigationContributor
{
    /** @return iterable<NavigationItem> */
    public function items(): iterable;
}
