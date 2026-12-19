<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UiShell;

final readonly class UiSection
{
    public function __construct(
        public string $view,
        public array $data = [],
        public ?string $ability = null,
    ) {}
}
