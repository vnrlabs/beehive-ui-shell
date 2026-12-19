@extends('ui-shell::themes.default.frame')

@section('shell-main')
    <div class="mx-auto grid min-h-[70vh] max-w-7xl items-start gap-8 px-5 py-6 sm:px-8 lg:grid-cols-[15rem_minmax(0,1fr)] lg:py-10" data-ui-shell-area="admin">
        <aside class="rounded-xl border border-slate-200 bg-white px-4 py-3 lg:sticky lg:top-6" aria-label="{{ __('ui-shell::shell.admin_navigation') }}">
            @section('navigation')
                <x-ui-shell::navigation area="admin" />
            @show
        </aside>
        <main id="main-content" tabindex="-1" class="min-w-0">
            @yield('content')
        </main>
    </div>
@endsection
