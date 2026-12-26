<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Shop') | {{ config('app.name') }}</title>
    <meta name="description" content="@yield('description', 'Browse the ' . config('app.name') . ' product catalogue.')">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <x-brand />

            <button type="button" class="menu-toggle" data-menu-toggle aria-expanded="false" aria-controls="site-menu" aria-label="Open menu">
                <x-icon name="menu" />
            </button>

            <div class="site-header__panel" id="site-menu" data-menu-panel>
                <nav class="main-nav" aria-label="Main">
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
                    <a href="{{ route('products.index') }}" @if (request()->routeIs('products.*')) aria-current="page" @endif>Shop</a>
                </nav>

                <form class="header-search" action="{{ route('products.index') }}" method="GET" role="search">
                    <x-icon name="search" />
                    <label class="sr-only" for="header-q">Search products</label>
                    <input class="input" id="header-q" type="search" name="q" value="{{ request('q') }}" placeholder="Search products">
                </form>

                @auth
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-soft btn-sm">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline btn-sm">Admin sign in</a>
                @endauth
            </div>
        </div>
    </header>

    <x-flash />

    <main id="main">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container site-footer__inner">
            <div>
                <x-brand />
                <p>A curated catalogue of everyday pieces. Browse by category or search by name.</p>
            </div>
            <nav aria-label="Footer">
                <a href="{{ route('home') }}">Home</a>
                <a href="{{ route('products.index') }}">Shop</a>
                <a href="{{ route('login') }}">Admin sign in</a>
            </nav>
        </div>
        <div class="container site-footer__legal">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</div>
    </footer>
</body>
</html>
