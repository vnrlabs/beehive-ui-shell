<ul class="grid gap-1">
    @foreach ($nodes as $node)
        @php($item = $node['item'])
        <li data-navigation-key="{{ $item->key }}">
            @if ($item->route !== null)
                <a href="{{ route($item->route) }}" @if (request()->routeIs($item->route)) aria-current="page" @endif
                    class="block rounded-md px-2 py-2 text-sm font-medium text-slate-800 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-teal-700 aria-[current=page]:bg-teal-50 aria-[current=page]:text-teal-900">
                    {{ __($item->label) }}
                </a>
            @else
                <span class="block px-2 py-2 text-sm font-semibold text-slate-900">{{ __($item->label) }}</span>
            @endif
            @if ($node['children'] !== [])
                <div class="ms-3 border-s border-slate-200 ps-2">
                    @include('ui-shell::navigation.items', ['nodes' => $node['children']])
                </div>
            @endif
        </li>
    @endforeach
</ul>
