@props(['title'])
<!DOCTYPE html>
<html lang="ms" data-theme="gamimath">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · GamiMath</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes->class('min-h-dvh font-sans text-base-content antialiased') }}>
    {{ $slot }}
</body>
</html>
