<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Foundation\Application;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\UiShell\UiShellServiceProvider;

require_once __DIR__.'/ShellHostTestCase.php';

final class ShellInstallationTest extends ShellHostTestCase
{
    public function test_a_clean_host_discovers_the_shell_without_optional_packages(): void
    {
        $this->inHost(function (Application $app): void {
            $packages = array_values(array_filter(InstalledVersions::getInstalledPackages(), static fn (string $name): bool => str_starts_with($name, 'vnrlabs/')));
            sort($packages);
            self::assertSame(['vnrlabs/platform-contracts', 'vnrlabs/platform-foundation', 'vnrlabs/platform-hook-contracts', 'vnrlabs/ui-shell'], $packages);
            self::assertCount(1, $app->getProviders(UiShellServiceProvider::class));
            self::assertSame('Skip to content', $app['translator']->get('ui-shell::shell.skip_to_content'));
            self::assertStringContainsString('Skip to content', $app['view']->make('ui-shell::components.skip-link')->render());
            self::assertSame('session', $app['config']->get('auth.guards.web.driver'));
            self::assertSame([], $app['migrator']->paths());
            self::assertFalse($app->bound(HookDispatcher::class));
            $dispatcher = new class implements HookDispatcher
            {
                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    return $value;
                }
            };
            $app->instance(HookDispatcher::class, $dispatcher);
            self::assertSame($dispatcher, $app->make(HookDispatcher::class));
        });
    }
}
