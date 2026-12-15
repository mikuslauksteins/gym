<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#4B3B8F">
        <title>Treniņi</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        @vite('resources/js/app.js')
        @inertiaHead
    </head>
    <body>
        @inertia
        <noscript><p style="padding:16px">Lai pierakstītu treniņu, pārlūkā ieslēdz JavaScript. Please turn on JavaScript.</p></noscript>
    </body>
</html>
