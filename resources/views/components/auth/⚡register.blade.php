<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        foreach (['court.view', 'booking.view', 'booking.create'] as $permName) {
            Permission::firstOrCreate(['name' => $permName]);
        }

        $customerRole = Role::firstOrCreate(['name' => 'customer']);
        $customerRole->givePermissionTo(['court.view', 'booking.view', 'booking.create']);
        $user->assignRole($customerRole);

        Auth::login($user);
        session()->regenerate();

        $this->redirect(route('home'), navigate: true);
    }
};
?>

<div class="mx-auto max-w-md py-12 px-4">
    <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-zinc-100">
                Daftar Akun Pemain
            </h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-400 mt-1">
                Buat akun baru untuk mencari jadwal dan memesan lapangan.
            </p>
        </div>

        <form wire:submit="register" class="space-y-4">
            <div class="space-y-1.5">
                <label for="name" class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                    Nama Lengkap
                </label>
                <input
                    id="name"
                    type="text"
                    wire:model="name"
                    placeholder="Contoh: Budi Santoso"
                    autofocus
                    class="w-full min-h-11 px-3.5 rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none focus:border-[#2563EB]"
                />
                @error('name')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                    Email
                </label>
                <input
                    id="email"
                    type="email"
                    wire:model="email"
                    placeholder="budi@example.com"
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
                    placeholder="Minimal 8 karakter"
                    class="w-full min-h-11 px-3.5 rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none focus:border-[#2563EB]"
                />
                @error('password')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">
                    Konfirmasi Password
                </label>
                <input
                    id="password_confirmation"
                    type="password"
                    wire:model="password_confirmation"
                    placeholder="Ulangi password"
                    class="w-full min-h-11 px-3.5 rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 dark:placeholder:text-zinc-500 focus:outline-none focus:border-[#2563EB]"
                />
                @error('password_confirmation')
                    <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="w-full inline-flex items-center justify-center min-h-11 px-4 rounded-lg text-sm font-medium bg-[#2563EB] text-white hover:bg-blue-700 disabled:opacity-50 transition-colors cursor-pointer"
            >
                Daftar Sekarang
            </button>
        </form>

        <div class="pt-4 border-t border-zinc-200 dark:border-zinc-800 text-center text-sm text-zinc-600 dark:text-zinc-400">
            Sudah punya akun?
            <a
                href="{{ route('login') }}"
                wire:navigate
                class="font-medium text-[#2563EB] dark:text-blue-400 hover:underline"
            >
                Login di sini
            </a>
        </div>
    </div>
</div>
