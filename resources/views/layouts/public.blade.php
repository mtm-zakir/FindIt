<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen antialiased bg-slate-50 dark:bg-zinc-950">
        {{ $slot }}
        @fluxScripts
    </body>
</html>
