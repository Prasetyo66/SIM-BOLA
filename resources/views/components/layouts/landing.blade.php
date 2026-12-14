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
<body class="min-h-screen flex flex-col bg-white dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased">
    {{-- Header & Navbar --}}
    <flux:header class="border-b border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" wire:navigate class="font-bold tracking-tight text-zinc-900 dark:text-zinc-100 text-base shrink-0">
                RAW SPORTS CENTER
            </a>

            <div class="flex items-center gap-2 shrink-0">
                <a
                    href="{{ route('register') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center min-h-10 px-3.5 rounded-lg text-sm font-medium text-zinc-700 dark:text-zinc-300 hover:text-zinc-900 dark:hover:text-white hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors"
                >
                    Daftar
                </a>
                <a
                    href="{{ route('login') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center min-h-10 px-4 rounded-lg text-sm font-medium bg-[#2563EB] text-white hover:bg-blue-700 transition-colors"
                >
                    Login
                </a>
            </div>
        </div>
    </flux:header>

    {{-- Konten Utama --}}
    <main class="flex-1 w-full bg-white dark:bg-zinc-950 pt-5 pb-8">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <flux:footer class="border-t border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 py-8 text-xs text-zinc-600 dark:text-zinc-400">
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="space-y-1">
                <div class="font-semibold text-zinc-900 dark:text-zinc-100 text-sm">{{ config('app.name', 'RAW SPORTS CENTER') }}</div>
                <p>Jl. Contoh Raya No. 123, Pamulang, Tangerang Selatan</p>
                <p>&copy; {{ date('Y') }} {{ config('app.name', 'RAW SPORTS CENTER') }} - Sistem Booking Lapangan</p>
            </div>

            <div class="space-y-1 text-left md:text-right">
                <div class="font-semibold text-zinc-900 dark:text-zinc-100">Contact Person &amp; Reservasi</div>
                <p>WhatsApp / Telp: +62 812-3456-7890 (Admin / CS)</p>
                <p>Buka Setiap Hari: 07.00 - 23.00 WIB</p>
            </div>
        </div>
    </flux:footer>

    @fluxScripts
    <flux:toast />
</body>
</html>