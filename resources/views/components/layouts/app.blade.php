<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">

    <meta name="application-name" content="{{ config('app.name') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name') }}</title>

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    @filamentStyles
    @vite('resources/css/app.css')
</head>

<body class="antialiased" data-user-id="{{ auth()->id() }}" data-route-name="{{ Route::currentRouteName() }}">
    {{ $slot }}

    @filamentScripts
    @vite('resources/js/app.js')

    <!-- Role change listener (production fallback) -->
    <script src="{{ asset('js/app/role-change-listener.js') }}"></script>
</body>

</html>
