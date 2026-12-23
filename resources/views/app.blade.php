<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Read by the app's few bare `fetch` POSTs; Inertia's own requests
             carry the token themselves and do not need this. --}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        @fonts

        @viteReactRefresh
        {{-- Preloads the current page's chunk. Must mirror the resolver in
             app.tsx: `module/page` lives under modules/, a bare name under
             core/pages. --}}
        @php
            $component = $page['component'];
            $pageEntry = str_contains($component, '/')
                ? 'resources/js/modules/'.Str::before($component, '/').'/pages/'.Str::after($component, '/').'.tsx'
                : 'resources/js/core/pages/'.$component.'.tsx';
        @endphp
        @vite(['resources/css/app.css', 'resources/js/app.tsx', $pageEntry])
        <x-inertia::head>
            <title>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
