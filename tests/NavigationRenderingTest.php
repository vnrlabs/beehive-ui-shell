<?php

declare(strict_types=1);

use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationItem;
use VnrLabs\Beehive\UiShell\Navigation\NavigationRegistry;

require_once __DIR__.'/ShellHostTestCase.php';
require_once __DIR__.'/NavigationRegistryTest.php';

final class NavigationRenderingTest extends ShellHostTestCase
{
    public function test_layouts_render_translated_nested_navigation_and_hide_a_denied_branch(): void
    {
        $this->inHost(function (Application $app): void {
            $router = $app['router'];
            $router->get('/guide', static fn () => 'guide')->name('guide.index');
            $router->get('/report', static fn () => 'private')->middleware(Authorize::class.':reports.view')->name('report.index');
            $router->getRoutes()->refreshNameLookups();
            $translations = ['menu.home' => 'Guide', 'menu.root' => 'Tools', 'menu.report' => 'Private report', 'menu.child' => 'Private child'];
            $app['translator']->addLines($translations, 'en', 'fixture');
            $app['translator']->addLines(['menu.home' => 'Aide', 'menu.root' => 'Outils'], 'fr', 'fixture');
            $app['translator']->addLines(['navigation.sections.tools' => 'Outils internes'], 'fr', 'ui-shell');
            $app->instance('menus', new NavigationFixture([
                new NavigationItem('fixture.report', 'fixture', 'admin', 'tools', 'fixture::menu.report', parent: 'fixture.root', route: 'report.index', ability: 'reports.view', priority: 1),
                new NavigationItem('fixture.home', 'fixture', 'public', 'docs', 'fixture::menu.home', route: 'guide.index'),
                new NavigationItem('fixture.child', 'fixture', 'admin', 'tools', 'fixture::menu.child', parent: 'fixture.report', route: 'guide.index'),
                new NavigationItem('fixture.root', 'fixture', 'admin', 'tools', 'fixture::menu.root', ability: 'tools.view'),
            ]));
            $app->tag('menus', NavigationContributor::class);

            $app->setLocale('fr');
            $app->make(Gate::class)->define('reports.view', static fn ($user = null): bool => false);
            $app->make(Gate::class)->define('tools.view', static fn ($user = null): bool => true);
            $public = Blade::render("@extends('ui-shell::layouts.public')");
            $admin = Blade::render("@extends('ui-shell::layouts.admin')");
            self::assertStringContainsString('Aide', $public);
            self::assertStringNotContainsString('fixture.root', $public);
            self::assertStringNotContainsString('Outils internes', $admin);
            self::assertStringNotContainsString('Outils', $admin);
            self::assertStringNotContainsString('fixture.report', $admin);
            self::assertStringNotContainsString('fixture.child', $admin);
            self::assertSame(403, $app->make(Kernel::class)->handle(Request::create('/report'))->getStatusCode());

            $app->setLocale('en');
            $app->make(Gate::class)->define('reports.view', static fn ($user = null): bool => true);
            $allowed = Blade::render("@extends('ui-shell::layouts.admin')");
            self::assertStringContainsString('Tools', $allowed);
            self::assertStringContainsString('/report', $allowed);
            self::assertLessThan(strpos($allowed, 'Private child'), strpos($allowed, 'Private report'));

            $app->make(Gate::class)->define('tools.view', static fn ($user = null): bool => false);
            self::assertStringNotContainsString('Private report', Blade::render("@extends('ui-shell::layouts.admin')"));
        });
    }

    public function test_administration_renders_visible_children_in_priority_order_only(): void
    {
        foreach ([['early', 'late'], ['late', 'early']] as $tags) {
            $this->inHost(function (Application $app) use ($tags): void {
                $app['router']->getRoutes()->refreshNameLookups();
                $registry = $app->make(NavigationRegistry::class);
                self::assertSame(
                    ['ui-shell.dashboard', 'ui-shell.settings', 'ui-shell.administration'],
                    array_column($registry->items('admin'), 'key'),
                );
                $render = static fn () => Blade::render('<x-ui-shell::navigation area="admin" />');
                $shellOnly = $render();
                self::assertStringContainsString('Dashboard', $shellOnly);
                self::assertStringContainsString('Platform settings', $shellOnly);
                self::assertStringNotContainsString('data-navigation-key="ui-shell.administration"', $shellOnly);

                $app['translator']->addLines(['menu.early' => 'Early fixture', 'menu.late' => 'Late fixture', 'menu.empty' => 'Empty fixture'], 'en', 'fixture');
                foreach (['early' => 1, 'late' => 2] as $key => $priority) {
                    $app['router']->get('/fixture/'.$key, static fn () => 'fixture')->name('fixture.'.$key);
                    $app->instance($key, new NavigationFixture([
                        new NavigationItem('fixture.'.$key, 'fixture', 'admin', 'platform', 'fixture::menu.'.$key, parent: 'ui-shell.administration', route: 'fixture.'.$key, priority: $priority, ability: 'fixture.view'),
                    ]));
                }
                $app->instance('empty', new NavigationFixture([
                    new NavigationItem('fixture.empty', 'fixture', 'admin', 'platform', 'fixture::menu.empty', parent: 'ui-shell.administration'),
                ]));
                $app['router']->getRoutes()->refreshNameLookups();
                $app->tag([...$tags, 'empty'], NavigationContributor::class);

                $allowed = false;
                $app->make(Gate::class)->define('fixture.view', static function ($user = null) use (&$allowed): bool {
                    return $allowed;
                });
                self::assertStringNotContainsString('data-navigation-key="ui-shell.administration"', $render());
                $allowed = true;
                $menu = $render();
                self::assertStringContainsString('data-navigation-key="ui-shell.administration"', $menu);
                self::assertStringContainsString('>Administration</span>', $menu);
                self::assertStringContainsString('/fixture/early', $menu);
                self::assertStringContainsString('/fixture/late', $menu);
                self::assertLessThan(strpos($menu, 'Late fixture'), strpos($menu, 'Early fixture'));
                self::assertStringNotContainsString('Empty fixture', $menu);
            }, static fn (Application $app) => $app['config']->set('ui-shell.admin.enabled', true));
        }
    }
}
