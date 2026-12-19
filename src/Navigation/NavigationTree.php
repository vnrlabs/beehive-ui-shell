<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell\Navigation;

use Illuminate\Routing\Router;
use InvalidArgumentException;

final readonly class NavigationTree
{
    public function __construct(private Router $router) {}

    /**
     * @param  iterable<NavigationItem>  $items
     * @return list<NavigationItem>
     */
    public function order(iterable $items): array
    {
        $byKey = [];
        foreach ($items as $item) {
            if (! $item instanceof NavigationItem) {
                throw new InvalidArgumentException('ui-shell::navigation.invalid_item');
            }
            if (isset($byKey[$item->key])) {
                throw new InvalidArgumentException('ui-shell::navigation.duplicate_key');
            }
            if ($item->route !== null && ! $this->router->has($item->route)) {
                throw new InvalidArgumentException('ui-shell::navigation.unknown_route');
            }
            $byKey[$item->key] = $item;
        }

        $children = [];
        foreach ($byKey as $item) {
            if ($item->parent !== null) {
                $parent = $byKey[$item->parent] ?? throw new InvalidArgumentException('ui-shell::navigation.unknown_parent');
                if ($parent->area !== $item->area) {
                    throw new InvalidArgumentException('ui-shell::navigation.cross_area_parent');
                }
            }
            $children[$item->parent ?? ''][] = $item;
        }
        foreach ($children as &$siblings) {
            usort($siblings, static fn (NavigationItem $first, NavigationItem $second): int => ($first->priority <=> $second->priority) ?: strcmp($first->key, $second->key));
        }
        unset($siblings);

        $ordered = iterator_to_array($this->walk($children), false);
        if (count($ordered) !== count($byKey)) {
            throw new InvalidArgumentException('ui-shell::navigation.cycle');
        }

        return $ordered;
    }

    /** @return iterable<NavigationItem> */
    private function walk(array $children, string $parent = ''): iterable
    {
        foreach ($children[$parent] ?? [] as $item) {
            yield $item;
            yield from $this->walk($children, $item->key);
        }
    }
}
