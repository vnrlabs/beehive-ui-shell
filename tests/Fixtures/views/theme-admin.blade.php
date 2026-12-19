@extends('ui-shell::themes.default.admin')

@push('head')
    <link rel="stylesheet" href="/fixture-theme.css">
@endpush

@section('header')
    <span data-fixture-theme="admin">{{ $themeBrand ?? 'Fixture theme' }}</span>
@endsection
