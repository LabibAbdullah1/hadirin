<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} - Hadirin HRIS</title>
    <x-pwa-head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f7f7f7] text-[#3c3c3c]">
    <main class="flex min-h-screen items-center justify-center px-4 py-8 sm:px-6">
        {{ $slot }}
    </main>
</body>
</html>
