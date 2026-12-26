<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('app.name') }} Admin</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin">
    <a class="skip-link" href="#main">Skip to content</a>

    <div class="shell">
        <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
            <x-brand :href="route('admin.dashboard')" />

            <nav class="side-nav">
                <span class="side-nav__label">Manage</span>
                <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <x-icon name="home" /> Dashboard
                </a>
                <a href="{{ route('admin.products.index') }}" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
                    <x-icon name="box" /> Products
                </a>
                <a href="{{ route('admin.categories.index') }}" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                    <x-icon name="tag" /> Categories
                </a>
            </nav>

            <div class="sidebar__bottom">
                <nav class="side-nav">
                    <a href="{{ route('home') }}" target="_blank" rel="noopener"><x-icon name="external" /> View store</a>
                </nav>
                <div class="user-chip">
                    <span class="user-chip__avatar">{{ mb_substr(auth()->user()->username, 0, 1) }}</span>
                    <div>
                        <strong>{{ auth()->user()->username }}</strong>
                        <small>Administrator</small>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="side-nav">
                    @csrf
                    <button type="submit"><x-icon name="logout" /> Sign out</button>
                </form>
            </div>
        </aside>

        <div class="main">
            <header class="topbar">
                <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Open navigation">
                    <x-icon name="menu" />
                </button>
                <h1>@yield('title')</h1>
                <div class="topbar__actions">@yield('actions')</div>
            </header>

            <x-flash />

            <main class="content" id="main">
                @yield('content')
            </main>
        </div>
    </div>

    @include('admin.partials.confirm-dialog')
</body>
</html>
