@extends('ui-shell::themes.default.public')

@push('head')
    <link rel="stylesheet" href="/fixture-theme.css">
@endpush

@section('header')
    <span data-fixture-theme="public">{{ $themeBrand ?? 'Fixture theme' }}</span>
@endsection
