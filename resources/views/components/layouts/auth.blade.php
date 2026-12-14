<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'RAW SPORTS CENTER') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        try {
            localStorage.removeItem('flux.appearance');
        } catch (e) {}
    </script>
    @fluxAppearance
</head>
<body class="min-h-screen bg-[#F9FAFB] dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased">
    {{ $slot }}

    @fluxScripts
    <flux:toast />
</body>
</html>