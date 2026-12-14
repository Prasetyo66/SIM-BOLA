<?php

use App\Models\Court;
use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.landing')] class extends Component {
    public string $search = '';
    public string $category = '';

    public function pesan(int $courtId): void
    {
        $court = Court::findOrFail($courtId);

        if ($court->status !== 'available') {
            Flux::toast('Lapangan sedang dalam perawatan (maintenance).', variant: 'danger');
            return;
        }

        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);
            return;
        }

        $this->redirect(route('bookings.index', [
            'court_id' => $courtId,
        ]), navigate: true);
    }

    public function with(): array
    {
        $courts = Court::query()
            ->when($this->search !== '', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('description', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->category !== '', fn ($q) => $q->where('category', $this->category))
            ->orderBy('name')
            ->get();

        return [
            'courts' => $courts,
        ];
    }
};
?>

<div class="w-full bg-white dark:bg-zinc-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-zinc-900 dark:text-zinc-100">
                    Daftar &amp; Booking Lapangan
                </h1>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">
                    Pilih lapangan yang tersedia dan klik pesan untuk melanjutkan reservasi.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @auth
                    <a
                        href="{{ route('bookings.index') }}"
                        wire:navigate
                        class="inline-flex items-center justify-center min-h-11 px-4 rounded-lg text-sm font-medium bg-[#2563EB] text-white hover:bg-blue-700 transition-colors"
                    >
                        Booking Saya
                    </a>
                @endauth
            </div>
        </div>

        {{-- Filter Pencarian & Kategori --}}
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl p-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <flux:input
                icon="magnifying-glass"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama atau fasilitas lapangan..."
            />
            <flux:select wire:model.live="category" placeholder="Semua Kategori">
                <flux:select.option value="">Semua Kategori</flux:select.option>
                <flux:select.option value="Futsal">Futsal</flux:select.option>
                <flux:select.option value="Badminton">Badminton</flux:select.option>
                <flux:select.option value="Mini Soccer">Mini Soccer</flux:select.option>
            </flux:select>
        </div>

        {{-- Grid Card Lapangan --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($courts as $court)
                <div wire:key="court-{{ $court->id }}" class="rounded-xl overflow-hidden bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 flex flex-col">
                    {{-- Foto Lapangan --}}
                    @if ($court->image_path)
                        <img
                            src="{{ asset('storage/' . $court->image_path) }}"
                            alt="{{ $court->name }}"
                            class="w-full h-48 object-cover border-b border-zinc-200 dark:border-zinc-800"
                        />
                    @else
                        <div class="w-full h-48 bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-800 flex items-center justify-center text-xs text-zinc-400">
                            Foto Lapangan Belum Tersedia
                        </div>
                    @endif

                    {{-- Detail Lapangan --}}
                    <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-950 text-blue-800 dark:text-blue-300">
                                    {{ $court->category }}
                                </span>

                                <span @class([
                                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold',
                                    'bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300' => $court->status === 'available',
                                    'bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300' => $court->status !== 'available',
                                ])>
                                    {{ $court->status === 'available' ? 'Tersedia' : 'Maintenance' }}
                                </span>
                            </div>

                            <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ $court->name }}
                            </h2>

                            <p class="text-sm text-zinc-600 dark:text-zinc-400 line-clamp-3">
                                {{ $court->description ?: 'Lapangan olahraga standar dengan fasilitas lengkap dan area parkir yang nyaman.' }}
                            </p>
                        </div>

                        {{-- Tarif & Tombol Pesan --}}
                        <div class="pt-4 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-between gap-3">
                            <div>
                                <div class="text-xs text-zinc-500 dark:text-zinc-400">Tarif Sewa</div>
                                <div class="text-base font-bold text-[#2563EB] dark:text-blue-400 tabular-nums">
                                    Rp {{ number_format((float) $court->price_per_hour, 0, ',', '.') }}<span class="text-xs font-normal text-zinc-500 dark:text-zinc-400">/jam</span>
                                </div>
                            </div>

                            <button
                                type="button"
                                wire:click="pesan({{ $court->id }})"
                                @disabled($court->status !== 'available')
                                class="inline-flex items-center justify-center min-h-11 px-4 rounded-lg text-sm font-medium bg-[#2563EB] text-white hover:bg-blue-700 disabled:opacity-40 disabled:cursor-not-allowed transition-colors cursor-pointer"
                            >
                                Pesan
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-8 md:col-span-2 lg:col-span-3 text-center bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-xl">
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">Tidak ada lapangan yang sesuai dengan filter pencarian.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>