<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') | Abdallah Elhasany</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ url('/') }}"><span class="brand-mark">Abdallah Elhasany</span><span class="brand-product">Feature Flags</span></a>
    </div>
</header>
<main class="container page">
    <div class="card error-card">
        <p class="error-code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p class="meta">@yield('message')</p>
        <a class="btn primary" href="{{ url('/') }}">Back to the dashboard</a>
    </div>
</main>
<footer class="site-footer"><div class="container">Abdallah Elhasany | عبدالله الحسني</div></footer>
<script>document.querySelectorAll("table").forEach(function(t){var h=[].map.call(t.querySelectorAll("thead th"),function(x){return x.textContent.trim()});t.querySelectorAll("tbody tr").forEach(function(r){[].forEach.call(r.children,function(c,i){if(h[i])c.setAttribute("data-label",h[i])})});t.classList.add("stackable")})</script></body>
</html>
