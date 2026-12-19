@extends('ui-shell::themes.default.frame')

@section('shell-main')
    <div class="mx-auto min-h-[70vh] max-w-7xl px-5 py-8 sm:px-8 sm:py-12" data-ui-shell-area="public">
        @section('navigation')
            <x-ui-shell::navigation area="public" class="mb-8 border-b border-slate-200 pb-4" />
        @show
        <main id="main-content" tabindex="-1">
            @yield('content')
        </main>
    </div>
@endsection
