<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · PHP Sandbox</title>
    <link rel="stylesheet" href="{{ asset('sandbox.css') }}">
    @stack('scripts')
</head>
<body>
    <header class="topbar">
        <div class="shell topbar-inner">
            <a class="brand" href="{{ route('console') }}"><span class="brand-icon" aria-hidden="true">&gt;_</span> PHP Sandbox</a>
            @auth
                <nav aria-label="Главная навигация">
                    <a @class(['active' => request()->routeIs('console')]) href="{{ route('console') }}">Консоль</a>
                    <a @class(['active' => request()->routeIs('history*')]) href="{{ route('history') }}">История</a>
                </nav>
                <form class="account" method="post" action="{{ route('logout') }}">
                    @csrf
                    <span title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span>
                    <button class="button secondary" type="submit">Выйти</button>
                </form>
            @endauth
        </div>
    </header>
    <main class="shell">@yield('content')</main>
</body>
</html>
