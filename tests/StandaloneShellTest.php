<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Psr\Log\LoggerInterface;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationItem;
use VnrLabs\Beehive\UiShell\UiSection;

require_once __DIR__.'/ShellHostTestCase.php';
require_once __DIR__.'/ThemeLayoutsTest.php';

final class StandaloneShellTest extends ShellHostTestCase
{
    public function test_a_clean_web_host_keeps_theme_menu_slots_and_route_security_independent(): void
    {
        $this->inHost(function (Application $app): void {
            $app->make(Gate::class)->define('fixture.restricted', static fn (GenericUser $user): bool => false);
            $app['auth']->guard('web')->setUser(new GenericUser(['id' => 7]));
            $app['view']->addNamespace('fixture', __DIR__.'/Fixtures/views');
            $app['router']->get('/front', static fn () => Blade::render("@extends('ui-shell::layouts.public') @section('content') Welcome to the fixture @endsection"))->name('fixture.front');
            $app['router']->get('/private', static fn () => 'private')->middleware(Authorize::class.':fixture.restricted')->name('fixture.private');
            $app['router']->getRoutes()->refreshNameLookups();
            $app['translator']->addLines(['menu.label' => 'Public guide', 'menu.private' => 'Restricted page'], 'en', 'fixture');
            $app['translator']->addLines(['menu.label' => 'Guide public'], 'fr', 'fixture');
            $app->instance('fixture.navigation', new NavigationFixture([
                new NavigationItem('fixture.guide', 'fixture', 'public', 'main', 'fixture::menu.label', route: 'fixture.front'),
                new NavigationItem('fixture.private', 'fixture', 'admin', 'platform', 'fixture::menu.private', route: 'fixture.private', ability: 'fixture.restricted'),
            ]));
            $app->tag('fixture.navigation', NavigationContributor::class);
            $hooks = new ShellHookDispatcher;
            $app->instance(HookDispatcher::class, $hooks);
            $hooks->add('ui-shell.admin.dashboard.sections', static fn () => [
                new UiSection('fixture::section', ['message' => 'Visible panel']),
                new UiSection('fixture::section', ['message' => 'Hidden panel'], 'fixture.restricted'),
            ]);
            $app->bind(FixtureUiTheme::class, static fn (): FixtureUiTheme => new FixtureUiTheme('fixture::theme-admin'));
            $app['config']->set('ui-shell.theme', FixtureUiTheme::class);

            $kernel = $app->make(Kernel::class);
            $public = $kernel->handle(Request::create('/front'));
            $admin = $kernel->handle(Request::create('/admin'));
            self::assertSame(200, $public->getStatusCode());
            self::assertSame(200, $admin->getStatusCode());
            self::assertStringContainsString('Public guide', $public->getContent());
            self::assertStringContainsString('data-fixture-theme="public"', $public->getContent());
            self::assertStringContainsString('data-fixture-theme="admin"', $admin->getContent());
            self::assertStringContainsString('Visible panel', $admin->getContent());
            self::assertStringNotContainsString('Hidden panel', $admin->getContent());
            self::assertStringNotContainsString('Restricted page', $admin->getContent());
            self::assertSame(403, $kernel->handle(Request::create('/private'))->getStatusCode());

            $logger = new ThemeLogFixture;
            $app->instance(LoggerInterface::class, $logger);
            $app['config']->set('ui-shell.theme', 'UnavailableThemeFixture');
            $app->setLocale('fr');
            $app->forgetInstance(HookDispatcher::class);
            $fallback = $kernel->handle(Request::create('/front'));
            self::assertStringNotContainsString('data-fixture-theme', $fallback->getContent());
            self::assertStringContainsString('Guide public', $fallback->getContent());
            self::assertStringContainsString('Welcome to the fixture', $fallback->getContent());
            self::assertSame('invalid_class', $logger->contexts[0]['reason']);
            self::assertStringContainsString('No dashboard sections are available.', $kernel->handle(Request::create('/admin'))->getContent());
        }, static function (Application $app): void {
            $app['config']->set([
                'app.key' => 'base64:'.base64_encode(str_repeat('t', 32)),
                'session.driver' => 'array',
                'ui-shell.admin.enabled' => true,
            ]);
        });
    }
}
