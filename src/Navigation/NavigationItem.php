<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell\Navigation;

use InvalidArgumentException;

final readonly class NavigationItem
{
    public function __construct(
        public string $key,
        public string $package,
        public string $area,
        public string $section,
        public string $label,
        public ?string $parent = null,
        public ?string $route = null,
        public ?string $icon = null,
        public int|float $priority = 10,
        public ?string $ability = null,
    ) {
        if (! preg_match('/\A[a-z0-9_-]+(?:[.:][a-z0-9_-]+)+\z/', $key)
            || trim($package) === ''
            || ! in_array($area, ['public', 'admin'], true)
            || ! preg_match('/\A[a-z0-9_-]+\z/', $section)
            || ! preg_match('/\A[a-zA-Z0-9_-]+::[a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_-]+)+\z/', $label)
            || ! is_finite($priority)
            || $ability === '') {
            throw new InvalidArgumentException('ui-shell::navigation.invalid_item');
        }
    }
}
