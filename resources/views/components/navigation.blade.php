@props(['area'])

@inject('menu', 'VnrLabs\Beehive\UiShell\Navigation\NavigationMenu')
@php($sections = $menu->sections($area))

@if ($sections !== [])
    <nav {{ $attributes->merge(['aria-label' => __('ui-shell::shell.'.$area.'_navigation')]) }}>
        @foreach ($sections as $section => $nodes)
            <div data-navigation-section="{{ $section }}" class="mb-3 last:mb-0">
                @php($heading = 'ui-shell::navigation.sections.'.$section)
                @if (Lang::has($heading))
                    <p class="px-2 pb-1 text-xs font-semibold tracking-wide text-slate-600">{{ __($heading) }}</p>
                @endif
                @include('ui-shell::navigation.items', ['nodes' => $nodes])
            </div>
        @endforeach
    </nav>
@endif
