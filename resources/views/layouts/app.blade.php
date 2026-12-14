<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SportCenter') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>
@if (auth()->check() && auth()->user()->hasAnyRole(['super_admin', 'staff']))
<body class="min-h-dvh bg-[#F9FAFB] text-zinc-900 font-sans antialiased dark:bg-zinc-950 dark:text-zinc-100">
    @include('components.layouts.app.sidebar')

    <flux:header class="lg:hidden bg-white dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
        <flux:sidebar.toggle class="lg:hidden min-h-11 min-w-11" icon="bars-2" inset="left" />

        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()?->initials()" />

            <flux:menu>
                <div class="px-2 py-1.5 text-xs text-[#6B7280]">
                    {{ auth()->user()?->name }}
                </div>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <flux:menu.item type="submit" icon="arrow-right-start-on-rectangle">
                        Logout
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    <flux:main inset class="lg:ms-0 bg-[#F9FAFB] dark:bg-zinc-950">
        {{ $slot }}
    </flux:main>

    @fluxScripts
    <flux:toast />
</body>
@else
<body class="min-h-screen flex flex-col bg-[#F9FAFB] text-zinc-900 font-sans antialiased dark:bg-zinc-950 dark:text-zinc-100">
    <flux:header class="border-b border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <flux:brand :href="route('home')" name="RAW SPORTS" wire:navigate />

            <flux:navbar class="hidden md:flex items-center gap-2">
                <flux:navbar.item :href="route('home')" :current="request()->routeIs('home')" class="min-h-11" wire:navigate>
                    Beranda
                </flux:navbar.item>
                @auth
                    <flux:navbar.item :href="route('dashboard')" :current="request()->routeIs('dashboard')" class="min-h-11" wire:navigate>
                        Dashboard
                    </flux:navbar.item>
                @endauth
                @can('booking.view')
                    <flux:navbar.item :href="route('bookings.index')" :current="request()->routeIs('bookings.*')" class="min-h-11" wire:navigate>
                        Booking
                    </flux:navbar.item>
                @endcan
            </flux:navbar>

            <div class="flex items-center gap-2">
                @auth
                    <flux:button size="sm" :href="route('dashboard')" variant="primary" class="min-h-11" wire:navigate>
                        Dashboard
                    </flux:button>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <flux:button type="submit" size="sm" variant="ghost" class="min-h-11">
                            Logout
                        </flux:button>
                    </form>
                @else
                    <flux:button size="sm" :href="route('register')" variant="ghost" class="min-h-11" wire:navigate>
                        Daftar
                    </flux:button>
                    <flux:button size="sm" :href="route('login')" variant="primary" class="min-h-11" wire:navigate>
                        Login
                    </flux:button>
                @endauth
            </div>
        </div>

        @auth
            <nav class="md:hidden border-t border-zinc-200 dark:border-zinc-800 bg-[#F9FAFB] dark:bg-zinc-900/70 px-4 py-1.5 flex items-center gap-2 overflow-x-auto">
                <flux:button size="sm" :variant="request()->routeIs('home') ? 'primary' : 'ghost'" :href="route('home')" class="min-h-11 shrink-0" wire:navigate>
                    Beranda
                </flux:button>
                <flux:button size="sm" :variant="request()->routeIs('dashboard') ? 'primary' : 'ghost'" :href="route('dashboard')" class="min-h-11 shrink-0" wire:navigate>
                    Dashboard
                </flux:button>
                @can('booking.view')
                    <flux:button size="sm" :variant="request()->routeIs('bookings.*') ? 'primary' : 'ghost'" :href="route('bookings.index')" class="min-h-11 shrink-0" wire:navigate>
                        Booking
                    </flux:button>
                @endcan
            </nav>
        @endauth
    </flux:header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-8">
        {{ $slot }}
    </main>

    @fluxScripts
    <flux:toast />
</body>
@endif
</html>
