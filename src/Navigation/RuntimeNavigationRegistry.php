<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell\Navigation;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

final readonly class RuntimeNavigationRegistry implements NavigationRegistry
{
    public function __construct(private Container $container, private NavigationTree $tree) {}

    public function items(string $area): iterable
    {
        if (! in_array($area, ['public', 'admin'], true)) {
            throw new InvalidArgumentException('ui-shell::navigation.invalid_area');
        }

        return array_values(array_filter($this->tree->order($this->declarations()), static fn (NavigationItem $item): bool => $item->area === $area));
    }

    /** @return iterable<NavigationItem> */
    private function declarations(): iterable
    {
        foreach ($this->container->tagged(NavigationContributor::class) as $contributor) {
            if (! $contributor instanceof NavigationContributor) {
                throw new InvalidArgumentException('ui-shell::navigation.invalid_contributor');
            }

            yield from $contributor->items();
        }
    }
}
