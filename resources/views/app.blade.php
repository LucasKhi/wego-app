<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#F8F6FC">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="WeGo">

        <title inertia>{{ config('app.name', 'WeGo') }}</title>

        <link rel="manifest" href="/build/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/icons/icon-192.png">

        <!-- Official WeGo Design System Fonts: Nunito (Display/Title) & Inter (Body/UI) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|nunito:700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="min-h-[100dvh] bg-canvas font-sans antialiased text-ink selection:bg-pastel-lavender selection:text-primary-deep">
        @inertia
    </body>
</html>
