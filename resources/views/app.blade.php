<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <script>
            /* Apply the saved theme (or the system one), content width, surface, sidebar style and animations (or the system's reduced motion) before first paint, so nothing flashes or jumps. */
            (function () {
                var theme = localStorage.getItem('theme');
                var motion = localStorage.getItem('motion');
                if (theme === 'dark' || (!theme && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
                if (localStorage.getItem('layout') === 'contained') document.documentElement.dataset.layout = 'contained';
                if (localStorage.getItem('surface') === 'flat') document.documentElement.dataset.surface = 'flat';
                if (localStorage.getItem('sidebar') === 'flat') document.documentElement.dataset.sidebar = 'flat';
                if (motion === 'reduced' || (!motion && matchMedia('(prefers-reduced-motion: reduce)').matches)) document.documentElement.dataset.motion = 'reduced';
            })();
        </script>

        @fonts

        @vite(['resources/assets/css/app.css', 'resources/frontend/app.ts'])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="antialiased">
        <x-inertia::app />
    </body>
</html>
