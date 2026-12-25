<!DOCTYPE html>
<html lang="pt-BR" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ config('app.name', 'Tichama') }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/tichama-logo.svg') }}">

    @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @inertiaHead
</head>
<body class="min-h-full bg-brand-soft font-sans text-slate-900 antialiased">
    @inertia
</body>
</html>
