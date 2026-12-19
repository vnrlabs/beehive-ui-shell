@extends('ui-shell::layouts.admin', ['pageTitle' => __('ui-shell::shell.dashboard')])

@section('content')
    <h1 class="mb-6 text-3xl font-semibold tracking-tight">{{ __('ui-shell::shell.dashboard') }}</h1>
    <div class="space-y-4">
        <x-ui-shell::ui-slot name="ui-shell.admin.dashboard.sections">
            <p class="rounded-xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600">{{ __('ui-shell::shell.dashboard_empty') }}</p>
        </x-ui-shell::ui-slot>
    </div>
@endsection
