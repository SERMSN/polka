<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Полка — аналитика для селлеров Ozon и Wildberries')</title>
    <meta name="description" content="@yield('description', 'Считайте прибыль, а не оборот. Аналитика Ozon и Wildberries: выручка, маржа, остатки, реклама и финансы в одном окне.')">
    <meta property="og:title" content="@yield('title', 'Полка — аналитика для селлеров Ozon и Wildberries')">
    <meta property="og:description" content="@yield('description', 'Считайте прибыль, а не оборот. Аналитика Ozon и Wildberries в одном окне.')">
    <meta property="og:type" content="website">
    @vite('resources/css/app.css')
</head>
<body class="landing-body">
    <div class="landing-wrap">
        @include('landing.partials.nav')
    </div>

    @yield('content')

    <div class="landing-wrap">
        @include('landing.partials.footer')
    </div>

    @vite('resources/js/app.js')
</body>
</html>
