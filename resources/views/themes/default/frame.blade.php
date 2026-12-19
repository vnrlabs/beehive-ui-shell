<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php($brand = config('ui-shell.brand') ?? config('app.name'))
    <title>{{ isset($pageTitle) ? $pageTitle.' · '.$brand : $brand }}</title>
    @if (config('ui-shell.vite_entries'))
        @vite(config('ui-shell.vite_entries'))
    @endif
    @stack('head')
</head>
<body class="min-h-dvh bg-slate-50 font-sans text-slate-900 antialiased">
    <x-ui-shell::skip-link />
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-5 py-3 sm:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <span aria-hidden="true" class="h-3 w-3 shrink-0 rounded-sm bg-teal-700"></span>
                <span class="font-semibold tracking-tight">{{ $brand }}</span>
            </div>
            @yield('header')
        </div>
    </header>
    @yield('shell-main')
    <footer class="border-t border-slate-200 px-5 py-6 text-sm text-slate-600 sm:px-8">
        <div class="mx-auto max-w-7xl">
            @section('footer')
                {{ $brand }}
            @show
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
