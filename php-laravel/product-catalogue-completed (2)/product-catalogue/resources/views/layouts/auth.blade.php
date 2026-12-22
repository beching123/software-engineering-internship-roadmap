<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    {{-- Shared frame for the sign-in and create-account pages: artwork on the left, the form on the right. --}}
    <div class="auth">
        <aside class="auth__art">
            <div>
                <x-brand />
                <h2>Run your catalogue with ease</h2>
                <p>Add products, organise categories and keep the shop looking its best, all from one place.</p>
            </div>
            <img src="{{ asset('images/login-laptop.jpg') }}" alt="" width="736" height="946">
        </aside>

        <main class="auth__form">
            <div class="auth__card">
                @yield('content')
                <a href="{{ route('home') }}" class="text-link auth__back">&larr; Back to the store</a>
            </div>
        </main>
    </div>
</body>
</html>
