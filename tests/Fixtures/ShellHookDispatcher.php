<?php

declare(strict_types=1);

use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

final class ShellHookDispatcher implements HookDispatcher
{
    private array $handlers = [];

    public function add(string $name, Closure $filter, int $priority = 10): void
    {
        $this->handlers[$name][] = [$priority, $filter];
    }

    public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

    public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
    {
        $handlers = $this->handlers[$name] ?? [];
        usort($handlers, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $arguments ??= new HookArguments;
        $context ??= new HookContext('ui-fixture', new DateTimeImmutable);
        foreach ($handlers as [, $filter]) {
            $value = $filter($value, $context, $arguments);
        }

        return $value;
    }
}
