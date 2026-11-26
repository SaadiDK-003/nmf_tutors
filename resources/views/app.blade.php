<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        @php
            $brand = $page['props']['brand'] ?? [];
            $siteName = $brand['site_name'] ?? config('app.name', 'NMF Tutors');
            $favicon = \App\Support\PublicMediaUrl::path($brand['favicon_url'] ?? null, '/favicon.png');
        @endphp
        <title inertia>{{ $siteName }}</title>
        <link rel="icon" type="image/png" href="{{ $favicon }}">
        <link rel="apple-touch-icon" href="{{ $favicon }}">
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased text-slate-900 bg-slate-50 selection:bg-sky-500/20 selection:text-sky-900">
        @inertia
    </body>
</html>
