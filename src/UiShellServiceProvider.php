<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell;

use Illuminate\Support\ServiceProvider;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationRegistry;
use VnrLabs\Beehive\UiShell\Navigation\RuntimeNavigationRegistry;
use VnrLabs\Beehive\UiShell\Navigation\ShellNavigationContributor;

final class UiShellServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(NavigationRegistry::class, RuntimeNavigationRegistry::class);
        $this->mergeConfigFrom(__DIR__.'/../config/ui-shell.php', 'ui-shell');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'ui-shell');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'ui-shell');

        if ($this->app['config']->get('ui-shell.admin.enabled') === true) {
            $this->app->tag(ShellNavigationContributor::class, NavigationContributor::class);
            $this->loadRoutesFrom(__DIR__.'/../routes/admin.php');
        }
    }
}
