<!DOCTYPE html>
<html lang="id" class="h-full" data-mode="{{ request()->cookie('gs_mode') === 'dark' ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Masuk') · {{ config('app.name') }}</title>
    <x-head-brand />
    <link rel="preload" href="{{ asset('fonts/PlusJakartaSans-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    @stack('head')
    <script defer src="{{ asset('js/feel.js') }}?v={{ @filemtime(public_path('js/feel.js')) }}"></script>
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body class="min-h-screen bg-canvas">
    @yield('content')
    <x-toast />
</body>
</html>
