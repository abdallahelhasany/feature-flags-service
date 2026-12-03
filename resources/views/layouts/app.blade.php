<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Feature Flags') | Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ url('/') }}"><span class="brand-mark">Abdallah Elhasany</span><span class="brand-product">Feature Flags</span></a>
        @auth
            <nav class="nav" aria-label="Main">
                @if (auth()->user()->isStaff())
                    <a href="{{ route('flags.index') }}" @class(['active' => request()->routeIs('flags.*')])>Flags</a>
                    <a href="{{ route('audit.index') }}" @class(['active' => request()->routeIs('audit.*')])>Audit log</a>
                @endif
                <a href="{{ route('playground') }}" @class(['active' => request()->routeIs('playground')])>Playground</a>
            </nav>
            <div class="header-user">
                <span class="meta">{{ auth()->user()->name }} <span class="badge brand">{{ auth()->user()->role }}</span></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn quiet" type="submit">Sign out</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main class="container page">
    @if (session('status'))
        <div class="flash ok" role="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container">Abdallah Elhasany | عبدالله الحسني</div>
</footer>

@auth
    @flagsScript
    <script src="{{ asset('js/flags.js') }}"></script>
@endauth
@stack('scripts')
<script>document.querySelectorAll("table").forEach(function(t){var h=[].map.call(t.querySelectorAll("thead th"),function(x){return x.textContent.trim()});t.querySelectorAll("tbody tr").forEach(function(r){[].forEach.call(r.children,function(c,i){if(h[i])c.setAttribute("data-label",h[i])})});t.classList.add("stackable")})</script></body>
</html>
