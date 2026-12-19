<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\Attributes\Group;
use VnrLabs\Beehive\PlatformContracts\RequestContext;

require_once __DIR__.'/ShellHostTestCase.php';

#[Group('api-only')]
final class ApiOnlyTest extends ShellHostTestCase
{
    public function test_foundation_boots_without_shell_or_assets(): void
    {
        $this->inHost(function (Application $app): void {
            self::assertFalse(InstalledVersions::isInstalled('vnrlabs/ui-shell'));
            self::assertFalse(InstalledVersions::isInstalled('vnrlabs/identity'));
            self::assertInstanceOf(RequestContext::class, $app->make(RequestContext::class));
            self::assertFileDoesNotExist(public_path('build/manifest.json'));
        });
    }
}
