@props(['name', 'arguments' => null])

@inject('uiSlot', 'VnrLabs\Beehive\UiShell\UiSlot')

@forelse ($uiSlot->sections($name, $arguments) as $section)
    {{ view($section->view, $section->data) }}
@empty
    {{ $slot }}
@endforelse
