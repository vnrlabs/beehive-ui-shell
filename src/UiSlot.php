<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\View\Factory;
use InvalidArgumentException;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

/** @internal */
final readonly class UiSlot
{
    public function __construct(private Factory $views, private Gate $gate, private ?HookDispatcher $hooks = null) {}

    /** @return list<UiSection> */
    public function sections(string $name, HookArguments|array|null $arguments = null): array
    {
        if ($name === '') {
            throw new InvalidArgumentException('ui-shell::slots.empty_name');
        }

        $arguments = is_array($arguments) ? new HookArguments($arguments) : $arguments;
        if ($this->hooks === null) {
            return [];
        }

        $sections = $this->hooks->applyFilters($name, [], $arguments);
        if (! is_array($sections) || ! array_is_list($sections)) {
            throw new InvalidArgumentException('ui-shell::slots.invalid_list');
        }
        foreach ($sections as $section) {
            if (! $section instanceof UiSection
                || $section->ability === ''
                || ! BladeView::exists($this->views, $section->view)) {
                throw new InvalidArgumentException('ui-shell::slots.invalid_section');
            }
        }

        return array_values(array_filter($sections, fn (UiSection $section): bool => $section->ability === null || $this->gate->allows($section->ability)));
    }
}
