<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\UiShell\DefaultTheme;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationItem;
use VnrLabs\Beehive\UiShell\UiSection;
use VnrLabs\Beehive\UiShell\UiTheme;

require_once __DIR__.'/ShellHostTestCase.php';
require_once __DIR__.'/Fixtures/ShellHookDispatcher.php';
require_once __DIR__.'/NavigationRegistryTest.php';

final class ThemeLayoutsTest extends ShellHostTestCase
{
    public function test_configured_theme_keeps_the_same_content_menu_and_authorized_slots(): void
    {
        $this->inHost(function (Application $app): void {
            $app['view']->addNamespace('fixture', __DIR__.'/Fixtures/views');
            $app['translator']->addLines(['menu.label' => 'Fixture navigation'], 'en', 'fixture');
            $app['router']->get('/guide', static fn () => 'guide')->name('fixture.guide');
            $app['router']->getRoutes()->refreshNameLookups();
            $app->instance('fixture.navigation', new NavigationFixture([
                new NavigationItem('fixture.public', 'fixture', 'public', 'main', 'fixture::menu.label', route: 'fixture.guide'),
                new NavigationItem('fixture.admin', 'fixture', 'admin', 'main', 'fixture::menu.label', route: 'fixture.guide'),
            ]));
            $app->tag('fixture.navigation', NavigationContributor::class);
            $app->make(Gate::class)->define('fixture.denied', static fn ($user = null): bool => false);
            $dispatcher = new ShellHookDispatcher;
            $app->instance(HookDispatcher::class, $dispatcher);
            $dispatcher->add('fixture.panel', static fn () => [
                new UiSection('fixture::section', ['message' => 'Widget text']),
                new UiSection('fixture::section', ['message' => 'Denied widget'], 'fixture.denied'),
            ]);

            foreach (['public', 'admin'] as $area) {
                $app['config']->set('ui-shell.theme', DefaultTheme::class);
                $page = "@extends('ui-shell::layouts.{$area}') @section('content') Business page <x-ui-shell::ui-slot name=\"fixture.panel\" /> @endsection";
                $default = Blade::render($page);
                $app->bind(FixtureUiTheme::class, static fn (): FixtureUiTheme => new FixtureUiTheme('fixture::theme-admin'));
                $app['config']->set('ui-shell.theme', FixtureUiTheme::class);
                $selected = Blade::render($page, ['themeBrand' => 'Host theme']);

                foreach ([$default, $selected] as $html) {
                    self::assertStringContainsString('Business page', $html);
                    self::assertStringContainsString('Fixture navigation', $html);
                    self::assertStringContainsString('Widget text', $html);
                    self::assertStringNotContainsString('Denied widget', $html);
                }
                self::assertStringNotContainsString('fixture-theme.css', $default);
                self::assertStringContainsString('fixture-theme.css', $selected);
                self::assertStringContainsString('data-fixture-theme="'.$area.'">Host theme', $selected);
            }
        });
    }

    public function test_invalid_theme_falls_back_and_a_real_view_failure_is_not_swallowed(): void
    {
        $this->inHost(function (Application $app): void {
            $app['view']->addNamespace('fixture', __DIR__.'/Fixtures/views');
            $logger = new ThemeLogFixture;
            $app->instance(LoggerInterface::class, $logger);
            $page = "@extends('ui-shell::layouts.admin')";
            foreach (['LostTheme', stdClass::class, FixtureUiTheme::class] as $class) {
                $app['config']->set('ui-shell.theme', $class);
                self::assertStringContainsString('data-ui-shell-area="admin"', Blade::render($page));
            }
            $app->bind(FixtureUiTheme::class, static fn (): FixtureUiTheme => new FixtureUiTheme('fixture::missing'));
            self::assertStringContainsString('data-ui-shell-area="admin"', Blade::render($page));
            self::assertSame(['invalid_class', 'invalid_class', 'unresolvable_class', 'unavailable_layout'], array_column($logger->contexts, 'reason'));
            self::assertSame('fixture::missing', $logger->contexts[3]['layout']);

            $app->bind(FixtureUiTheme::class, static fn (): FixtureUiTheme => new FixtureUiTheme('fixture::theme-throw'));
            $this->expectException(ViewException::class);
            $this->expectExceptionMessage('fixture view failed');
            Blade::render($page);
        });
    }
}

final readonly class FixtureUiTheme implements UiTheme
{
    public function __construct(private string $admin) {}

    public function publicLayout(): string
    {
        return 'fixture::theme-public';
    }

    public function adminLayout(): string
    {
        return $this->admin;
    }
}

final class ThemeLogFixture extends AbstractLogger
{
    public array $contexts = [];

    public function log($level, Stringable|string $message, array $context = []): void
    {
        $this->contexts[] = $context;
    }
}
