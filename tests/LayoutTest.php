<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Blade;

require_once __DIR__.'/ShellHostTestCase.php';

final class LayoutTest extends ShellHostTestCase
{
    public function test_public_and_admin_frames_escape_page_data_and_use_host_assets(): void
    {
        $this->inHost(function (Application $app): void {
            $app['config']->set(['ui-shell.brand' => 'Host & Co', 'ui-shell.vite_entries' => ['resources/css/test.css']]);
            $app['translator']->addLines(['shell.skip_to_content' => 'Aller au contenu'], 'fr', 'ui-shell');
            $app->setLocale('fr');
            $hotFile = tempnam(sys_get_temp_dir(), 'ui-vite');
            file_put_contents($hotFile, 'http://localhost:5173');
            $app->make(Vite::class)->useHotFile($hotFile);

            try {
                foreach (['public', 'admin'] as $area) {
                    $template = "@extends('ui-shell::layouts.{$area}') @section('content') {{ \$copy }} @endsection";
                    $html = Blade::render($template, ['copy' => '<script>bad</script>', 'pageTitle' => '<Untitled>']);
                    self::assertStringContainsString('data-ui-shell-area="'.$area.'"', $html);
                    self::assertStringContainsString('<header', $html);
                    self::assertStringContainsString('<footer', $html);
                    self::assertStringContainsString('<main id="main-content"', $html);
                    self::assertStringContainsString('Aller au contenu', $html);
                    self::assertStringContainsString('&lt;Untitled&gt; · Host &amp; Co', $html);
                    self::assertStringContainsString('&lt;script&gt;bad&lt;/script&gt;', $html);
                    self::assertStringNotContainsString('<script>bad</script>', $html);
                    self::assertStringContainsString('http://localhost:5173/resources/css/test.css', $html);
                    self::assertSame($area === 'admin', str_contains($html, '<aside'));
                }
            } finally {
                unlink($hotFile);
            }
        });
    }
}
