<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\UiShell\UiSection;
use VnrLabs\Beehive\UiShell\UiSlot;

require_once __DIR__.'/ShellHostTestCase.php';
require_once __DIR__.'/Fixtures/ShellHookDispatcher.php';

final class UiSlotTest extends ShellHostTestCase
{
    public function test_named_slot_renders_valid_sections_in_filter_order_with_normalized_context_and_gate(): void
    {
        $this->inHost(function (Application $app): void {
            $app['view']->addNamespace('fixture', __DIR__.'/Fixtures/views');
            $dispatcher = new ShellHookDispatcher;
            $app->instance(HookDispatcher::class, $dispatcher);
            $app->make(Gate::class)->define('fixture.denied', static fn ($user = null): bool => false);
            $dispatcher->add('fixture.slot', static fn (array $sections): array => [...$sections, new UiSection('fixture::section', ['message' => 'second'])], 20);
            $dispatcher->add('fixture.slot', static fn (array $sections, HookContext $context, HookArguments $args): array => [...$sections,
                new UiSection('fixture::section', ['message' => $context->operationId.' <'.$args->get('userId', 'guest').'>']),
                new UiSection('fixture::section', ['message' => 'hidden'], 'fixture.denied'),
            ], 1);

            $html = Blade::render("<x-ui-shell::ui-slot name=\"fixture.slot\" :arguments=\"['userId' => 42]\" />");
            self::assertStringContainsString('<p>ui-fixture &lt;42&gt;</p>', $html);
            self::assertLessThan(strpos($html, 'second'), strpos($html, 'ui-fixture'));
            self::assertStringNotContainsString('hidden', $html);
            self::assertStringContainsString('&lt;guest&gt;', Blade::render('<x-ui-shell::ui-slot name="fixture.slot" />'));
            self::assertSame('', trim(Blade::render('<x-ui-shell::ui-slot name="fixture.unused" />')));
            $app->forgetInstance(HookDispatcher::class);
            self::assertSame('', trim(Blade::render('<x-ui-shell::ui-slot name="fixture.slot" />')));
        });
    }

    public function test_slot_validates_every_descriptor_and_propagates_handler_errors(): void
    {
        $this->inHost(function (Application $app): void {
            $app['view']->addNamespace('fixture', __DIR__.'/Fixtures/views');
            $hooks = new ShellHookDispatcher;
            $app->instance(HookDispatcher::class, $hooks);
            $valid = new UiSection('fixture::section', ['message' => 'ok']);
            $cases = [
                ['bad', 'invalid_list'], [['key' => $valid], 'invalid_list'],
                [[$valid, '<p>raw</p>'], 'invalid_section'],
                [[new UiSection('fixture::missing')], 'invalid_section'],
                [[new UiSection('section')], 'invalid_section'],
            ];
            foreach ($cases as $index => [$result, $key]) {
                $name = 'fixture.'.$index;
                $hooks->add($name, static fn () => $result);
                try {
                    $app->make(UiSlot::class)->sections($name);
                    self::fail('Expected invalid slot output.');
                } catch (InvalidArgumentException $failure) {
                    self::assertSame('ui-shell::slots.'.$key, $failure->getMessage());
                }
            }

            $failure = new RuntimeException('fixture failure');
            $hooks->add('fixture.throws', static fn () => throw $failure);
            try {
                $app->make(UiSlot::class)->sections('fixture.throws');
                self::fail('Expected original dispatcher failure.');
            } catch (RuntimeException $caught) {
                self::assertSame($failure, $caught);
            }
        });
    }
}
