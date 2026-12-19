<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell\Navigation;

use Illuminate\Contracts\Auth\Access\Gate;

final readonly class NavigationMenu
{
    public function __construct(private NavigationRegistry $registry, private Gate $gate) {}

    public function sections(string $area): array
    {
        $children = [];
        foreach ($this->registry->items($area) as $item) {
            $children[$item->parent ?? ''][] = $item;
        }

        $sections = [];
        foreach ($this->visible($children) as $node) {
            $sections[$node['item']->section][] = $node;
        }

        return $sections;
    }

    private function visible(array $children, string $parent = ''): iterable
    {
        foreach ($children[$parent] ?? [] as $item) {
            if ($item->ability !== null && ! $this->gate->allows($item->ability)) {
                continue;
            }

            $visibleChildren = iterator_to_array($this->visible($children, $item->key), false);
            if ($item->route === null && $visibleChildren === []) {
                continue;
            }

            yield ['item' => $item, 'children' => $visibleChildren];
        }
    }
}
