<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationItem;
use VnrLabs\Beehive\UiShell\Navigation\NavigationRegistry;
use VnrLabs\Beehive\UiShell\Navigation\NavigationTree;

require_once __DIR__.'/ShellHostTestCase.php';

final class NavigationRegistryTest extends ShellHostTestCase
{
    public function test_contributor_order_does_not_change_cross_package_tree_or_sibling_order(): void
    {
        foreach ([['children', 'parent'], ['parent', 'children'], ['parent']] as $tags) {
            $this->inHost(function (Application $app) use ($tags): void {
                $parent = new NavigationItem('teams.root', 'vnrlabs/teams', 'admin', 'people', 'teams::menu.root', icon: 'people');
                $child = new NavigationItem('roles.manage', 'vnrlabs/roles', 'admin', 'people', 'roles::menu.manage', parent: $parent->key, route: 'roles.index', ability: 'roles.view');
                $early = new NavigationItem('roles.audit', 'vnrlabs/roles', 'admin', 'people', 'roles::menu.audit', parent: $parent->key, priority: 3);
                $tie = new NavigationItem('roles.guide', 'vnrlabs/roles', 'admin', 'people', 'roles::menu.guide', parent: $parent->key);
                $app['router']->get('/roles', static fn () => 'roles')->name('roles.index');
                $app['router']->getRoutes()->refreshNameLookups();
                $app->instance('parent', new NavigationFixture([$parent]));
                $app->instance('children', new NavigationFixture([$child, $tie, $early]));
                $app->tag($tags, NavigationContributor::class);

                $registry = $app->make(NavigationRegistry::class);
                $expected = count($tags) === 1 ? [$parent] : [$parent, $early, $tie, $child];
                self::assertSame($expected, $registry->items('admin'));
                self::assertSame($expected, $registry->items('admin'));
                self::assertSame([], $registry->items('public'));

                $app->instance(NavigationRegistry::class, new AlternateNavigationFixture([$parent]));
                self::assertSame([$parent], $app->make(NavigationRegistry::class)->items('admin'));
            });
        }
    }

    public function test_invalid_definitions_are_rejected_before_a_tree_is_returned(): void
    {
        $this->inHost(function (Application $app): void {
            $item = static fn (string $key, ?string $parent = null, string $area = 'admin', ?string $route = null): NavigationItem => new NavigationItem(
                $key,
                'vnrlabs/fixture',
                $area,
                'example',
                'fixture::menu.item',
                parent: $parent,
                route: $route,
            );
            $cases = [
                'duplicate_key' => [$item('a.root'), $item('a.root')],
                'unknown_parent' => [$item('a.root', 'a.missing')],
                'cross_area_parent' => [$item('a.root'), $item('b.root', 'a.root', 'public')],
                'cycle' => [$item('a.root', 'b.root'), $item('b.root', 'a.root')],
                'unknown_route' => [$item('a.root', route: 'not.registered')],
            ];
            foreach ($cases as $error => $items) {
                try {
                    $app->make(NavigationTree::class)->order($items);
                    self::fail('Expected invalid navigation to be rejected.');
                } catch (InvalidArgumentException $failure) {
                    self::assertSame('ui-shell::navigation.'.$error, $failure->getMessage());
                }
            }
        });
    }
}

final readonly class NavigationFixture implements NavigationContributor
{
    public function __construct(private array $items) {}

    public function items(): iterable
    {
        return $this->items;
    }
}

final readonly class AlternateNavigationFixture implements NavigationRegistry
{
    public function __construct(private array $items) {}

    public function items(string $area): iterable
    {
        return $this->items;
    }
}
