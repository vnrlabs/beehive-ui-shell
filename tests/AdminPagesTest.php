<?php

declare(strict_types=1);

use Illuminate\Auth\GenericUser;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\UiShell\UiSection;

require_once __DIR__.'/ShellHostTestCase.php';
require_once __DIR__.'/Fixtures/ShellHookDispatcher.php';

final class AdminPagesTest extends ShellHostTestCase
{
    public function test_native_auth_protects_admin_pages_and_permitted_sections_appear(): void
    {
        $this->inHost(function (Application $app): void {
            $app['router']->get('/login', static fn () => 'sign in')->name('login');
            $app['router']->get('/fixture/report', static fn () => 'protected')->middleware(Authorize::class.':fixture.secret');
            $app['router']->getRoutes()->refreshNameLookups();
            $gate = $app->make(Gate::class);
            $gate->define('fixture.granted', static fn (GenericUser $user): bool => $user->getAuthIdentifier() === 21);
            $gate->define('fixture.secret', static fn (GenericUser $user): bool => false);
            $kernel = $app->make(Kernel::class);

            $guest = $kernel->handle(Request::create('/ops', server: ['HTTP_ACCEPT' => 'application/json']));
            self::assertSame(401, $guest->getStatusCode());
            $redirect = $kernel->handle(Request::create('/ops/settings'));
            self::assertSame(302, $redirect->getStatusCode());
            self::assertStringEndsWith('/login', $redirect->headers->get('Location'));

            $app['auth']->guard('web')->setUser(new GenericUser(['id' => 21]));
            $app['view']->addNamespace('fixture', __DIR__.'/Fixtures/views');
            $app['translator']->addLines(['shell.dashboard' => 'Tableau de bord', 'shell.settings' => 'Paramètres'], 'fr', 'ui-shell');
            $app->setLocale('fr');
            $hooks = new ShellHookDispatcher;
            $app->instance(HookDispatcher::class, $hooks);
            $hooks->add('ui-shell.admin.dashboard.sections', static fn () => [
                new UiSection('fixture::section', ['message' => 'Dashboard widget'], 'fixture.granted'),
                new UiSection('fixture::section', ['message' => 'Hidden secret'], 'fixture.secret'),
            ]);
            $dashboard = $kernel->handle(Request::create('/ops'));
            self::assertSame(200, $dashboard->getStatusCode());
            self::assertStringContainsString('Tableau de bord', $dashboard->getContent());
            self::assertStringContainsString('Dashboard widget', $dashboard->getContent());
            self::assertStringNotContainsString('Hidden secret', $dashboard->getContent());
            self::assertStringContainsString('aria-current="page"', $dashboard->getContent());
            self::assertStringContainsString('/ops/settings', $dashboard->getContent());

            $empty = $kernel->handle(Request::create('/ops/settings'));
            self::assertStringContainsString('No settings sections are available.', $empty->getContent());
            $hooks->add('ui-shell.settings.sections', static fn () => [new UiSection('fixture::section', ['message' => 'Settings section'])]);
            $settings = $kernel->handle(Request::create('/ops/settings'));
            self::assertSame(200, $settings->getStatusCode());
            self::assertStringContainsString('Paramètres', $settings->getContent());
            self::assertStringContainsString('Settings section', $settings->getContent());
            self::assertStringNotContainsString('No settings sections are available.', $settings->getContent());
            self::assertSame(403, $kernel->handle(Request::create('/fixture/report'))->getStatusCode());
        }, static function (Application $app): void {
            $app['config']->set([
                'app.key' => 'base64:'.base64_encode(str_repeat('f', 32)),
                'session.driver' => 'array',
                'ui-shell.admin.enabled' => true,
                'ui-shell.admin.prefix' => 'ops',
            ]);
        });
    }
}
