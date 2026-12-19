<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell\Navigation;

/** @internal */
final class ShellNavigationContributor implements NavigationContributor
{
    public function items(): iterable
    {
        yield new NavigationItem('ui-shell.dashboard', 'vnrlabs/ui-shell', 'admin', 'platform', 'ui-shell::shell.dashboard', route: 'ui-shell.admin.dashboard', priority: 0);
        yield new NavigationItem('ui-shell.settings', 'vnrlabs/ui-shell', 'admin', 'platform', 'ui-shell::shell.settings', route: 'ui-shell.admin.settings', priority: 1);
        yield new NavigationItem('ui-shell.administration', 'vnrlabs/ui-shell', 'admin', 'platform', 'ui-shell::navigation.administration', priority: 2);
    }
}
