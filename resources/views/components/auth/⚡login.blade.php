<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function login(): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $this->remember)) {
            $this->addError('email', 'Email atau password tidak sesuai.');
            return;
        }

        session()->regenerate();

        $defaultRoute = auth()->user()?->hasAnyRole(['super_admin', 'staff'])
            ? route('dashboard')
            : route('customer.dashboard');

        $this->redirectIntended($defaultRoute, navigate: true);
    }
};
?>
<div class="mx-auto max-w-md py-12 px-4">
    <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-zinc-100">
                Masuk ke Sistem
            </h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-400 mt-1">
                Silakan login menggunakan akun sesuai role Anda.
            </p>
        </div>

        <form wire:submit="login" class="space-y-4">
            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                    Email
                </label>
                <input
                    id="email"
                    type="email"
                    wire:model="email"
                    placeholder="admin@test.local"
                    autofocus
                    class="w-full min-h-11 px-3.5 rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none focus:border-[#2563EB]"
                />
                @error('email')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                    Password
                </label>
                <input
                    id="password"
                    type="password"
                    wire:model="password"
                    placeholder="••••••••"
                    class="w-full min-h-11 px-3.5 rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none focus:border-[#2563EB]"
                />
                @error('password')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex items-center gap-2.5 text-sm text-zinc-700 dark:text-zinc-300 cursor-pointer select-none">
                <input
                    type="checkbox"
                    wire:model="remember"
                    class="w-4 h-4 rounded border-zinc-300 dark:border-zinc-700 text-[#2563EB] focus:ring-[#2563EB]"
                />
                <span>Ingat sesi saya</span>
            </label>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="w-full inline-flex items-center justify-center min-h-11 px-4 rounded-lg text-sm font-medium bg-[#2563EB] text-white hover:bg-blue-700 disabled:opacity-50 transition-colors cursor-pointer"
            >
                Login
            </button>
        </form>

        <div class="pt-4 border-t border-zinc-200 dark:border-zinc-800 text-center text-sm text-zinc-600 dark:text-zinc-400">
            Belum punya akun pemain?
            <a
                href="{{ route('register') }}"
                wire:navigate
                class="font-medium text-[#2563EB] dark:text-blue-400 hover:underline"
            >
                Daftar di sini
            </a>
        </div>
    </div>
</div>