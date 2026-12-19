<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Illuminate\View\Factory;
use Psr\Log\LoggerInterface;

/** @internal */
final readonly class ThemeLayouts
{
    public function __construct(
        private Repository $config,
        private Container $container,
        private Factory $views,
        private LoggerInterface $logger,
        private DefaultTheme $default,
    ) {}

    public function publicLayout(): string
    {
        return $this->layouts()[0];
    }

    public function adminLayout(): string
    {
        return $this->layouts()[1];
    }

    /** @return array{string, string} */
    private function layouts(): array
    {
        $class = $this->config->get('ui-shell.theme');
        if ($class === DefaultTheme::class) {
            return [$this->default->publicLayout(), $this->default->adminLayout()];
        }
        if (! is_string($class) || ! is_subclass_of($class, UiTheme::class)) {
            return $this->fallback(is_string($class) ? $class : null, 'invalid_class');
        }

        try {
            $theme = $this->container->make($class);
        } catch (BindingResolutionException) {
            return $this->fallback($class, 'unresolvable_class');
        }
        if (! $theme instanceof UiTheme) {
            return $this->fallback($class, 'invalid_class');
        }

        $layouts = [$theme->publicLayout(), $theme->adminLayout()];
        foreach ($layouts as $layout) {
            if (in_array(str_replace('/', '.', $layout), ['ui-shell::layouts.public', 'ui-shell::layouts.admin'], true)
                || ! BladeView::exists($this->views, $layout)) {
                return $this->fallback($class, 'unavailable_layout', $layout);
            }
        }

        return $layouts;
    }

    /** @return array{string, string} */
    private function fallback(?string $class, string $reason, ?string $layout = null): array
    {
        $this->logger->warning('ui-shell::theme.fallback', [
            'config' => 'ui-shell.theme',
            'theme' => $class,
            'reason' => $reason,
            'layout' => $layout,
        ]);

        return [$this->default->publicLayout(), $this->default->adminLayout()];
    }
}
