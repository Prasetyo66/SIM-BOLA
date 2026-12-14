<?php

use App\Models\Booking;
use App\Models\Court;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Layout('components.layouts.customer')] class extends Component {
    use WithFileUploads;
    use WithPagination;

    private const CLOSING_HOUR = 23;
    private const CLOSING_TIME = '23:00:00';
    private const MAX_DURATION = 4;
    private const INACTIVE_STATUSES = ['cancelled', 'rejected'];
    private const ACTIVE_STATUSES = ['confirmed', 'paid', 'approved', 'completed'];

    public string $categoryFilter = 'all';

    // Form booking baru
    public ?Court $selectedCourt = null;
    public string $booking_date = '';
    public string $start_time = '08:00';
    public int $duration = 1;
    public string $notes = '';
    public $paymentProof = null;

    // Modal upload bukti pembayaran untuk booking existing
    public ?Booking $proofBooking = null;
    public $existingPaymentProof = null;

    public function mount(): void
    {
        $this->booking_date = now()->format('Y-m-d');
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStartTime(): void
    {
        if ($this->duration > $this->maxAvailableDuration) {
            $this->duration = $this->maxAvailableDuration;
        }
    }

    public function openBooking(Court $court): void
    {
        if ($court->status !== 'available') {
            Flux::toast('Lapangan sedang maintenance.', variant: 'danger');
            return;
        }

        $this->selectedCourt = $court;
        $this->reset(['start_time', 'duration', 'notes', 'paymentProof']);
        $this->booking_date = now()->format('Y-m-d');
        $this->resetErrorBag();

        Flux::modal('booking-modal')->show();
    }

    public function openProofModal(Booking $booking): void
    {
        if ($booking->user_id !== auth()->id() || $booking->status !== 'pending') {
            return;
        }

        $this->proofBooking = $booking->loadMissing('court');
        $this->reset(['existingPaymentProof']);
        $this->resetErrorBag();

        Flux::modal('proof-modal')->show();
    }

    public function getMaxAvailableDurationProperty(): int
    {
        $startHour = (int) substr($this->start_time, 0, 2);
        $remainingHours = max(1, self::CLOSING_HOUR - $startHour);

        return min(self::MAX_DURATION, $remainingHours);
    }

    public function getTimeRangePreviewProperty(): string
    {
        $start = Carbon::createFromFormat('H:i', $this->start_time);
        $end = (clone $start)->addHours(max(1, $this->duration));

        return $start->format('H:i') . ' – ' . $end->format('H:i') . ' WIB';
    }

    public function getTotalPriceProperty(): float
    {
        if (! $this->selectedCourt) {
            return 0;
        }

        return (float) $this->selectedCourt->price_per_hour * max(1, $this->duration);
    }

    public function submitBooking(): void
    {
        $this->validate([
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'min:1', 'max:' . self::MAX_DURATION],
            'notes' => ['nullable', 'string', 'max:255'],
            'paymentProof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (! $this->selectedCourt || $this->selectedCourt->status !== 'available') {
            return;
        }

        $start = Carbon::createFromFormat('H:i', $this->start_time);
        $end = (clone $start)->addHours($this->duration);

        $startTime = $start->format('H:i:s');
        $endTime = $end->format('H:i:s');

        if (! $end->isSameDay($start) || $endTime > self::CLOSING_TIME) {
            $this->addError('duration', 'Waktu selesai booking melewati jam operasional (maksimal 23:00 WIB).');
            return;
        }

        if ($this->hasConflict($startTime, $endTime)) {
            $this->addError('start_time', 'Jam tersebut sudah dibooking. Silakan pilih jam atau durasi lain.');
            return;
        }

        $proofPath = $this->paymentProof
            ? $this->paymentProof->store('payment-proofs', 'public')
            : null;

        $booking = new Booking();
        $booking->booking_code = $this->generateBookingCode();
        $booking->user_id = auth()->id();
        $booking->court_id = $this->selectedCourt->id;
        $booking->booking_date = $this->booking_date;
        $booking->start_time = $startTime;
        $booking->end_time = $endTime;
        $booking->total_price = $this->totalPrice;
        $booking->status = 'pending';
        $booking->notes = $this->notes ?: null;
        $booking->payment_proof_path = $proofPath;
        $booking->save();

        $this->reset(['paymentProof']);
        $this->resetPage();
        Flux::modal('booking-modal')->close();

        Flux::toast(
            $proofPath
                ? 'Booking & bukti pembayaran berhasil dikirim! Menunggu verifikasi admin.'
                : 'Booking berhasil dibuat! Silakan upload bukti pembayaran pada riwayat booking.'
        );
    }

    public function uploadProof(): void
    {
        $this->validate([
            'existingPaymentProof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'existingPaymentProof.required' => 'Silakan pilih foto bukti pembayaran terlebih dahulu.',
            'existingPaymentProof.image' => 'File harus berupa gambar.',
            'existingPaymentProof.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'existingPaymentProof.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if (! $this->proofBooking || $this->proofBooking->user_id !== auth()->id() || $this->proofBooking->status !== 'pending') {
            return;
        }

        if ($this->proofBooking->payment_proof_path) {
            Storage::disk('public')->delete($this->proofBooking->payment_proof_path);
        }

        $path = $this->existingPaymentProof->store('payment-proofs', 'public');

        $this->proofBooking->payment_proof_path = $path;
        $this->proofBooking->save();

        $this->reset(['existingPaymentProof', 'proofBooking']);
        Flux::modal('proof-modal')->close();
        Flux::toast('Bukti pembayaran berhasil diunggah! Menunggu verifikasi admin.');
    }

    public function cancelBooking(Booking $booking): void
    {
        if ($booking->user_id !== auth()->id() || $booking->status !== 'pending') {
            return;
        }

        if ($booking->payment_proof_path) {
            Storage::disk('public')->delete($booking->payment_proof_path);
        }

        $booking->update([
            'status' => 'cancelled',
            'payment_proof_path' => null,
        ]);

        Flux::toast('Booking berhasil dibatalkan.');
    }

    public function with(): array
    {
        $userId = (int) auth()->id();

        $statusCounts = Booking::where('user_id', $userId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'courts' => Court::query()
                ->when($this->categoryFilter !== 'all', fn ($q) => $q->where('category', $this->categoryFilter))
                ->latest()
                ->get(),
            'myBookings' => Booking::with('court')
                ->where('user_id', $userId)
                ->latest()
                ->paginate(5),
            'activeCount' => collect(self::ACTIVE_STATUSES)->sum(fn ($s) => (int) ($statusCounts[$s] ?? 0)),
            'pendingCount' => (int) ($statusCounts['pending'] ?? 0),
        ];
    }

    private function generateBookingCode(): string
    {
        do {
            $code = 'BK-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }

    private function hasConflict(string $startTime, string $endTime): bool
    {
        return Booking::where('court_id', $this->selectedCourt->id)
            ->whereDate('booking_date', $this->booking_date)
            ->whereNotIn('status', self::INACTIVE_STATUSES)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
    }
};
?>

@php
    $rupiah = fn (float|int|string|null $amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');

    $categories = ['all' => 'Semua', 'Futsal' => 'Futsal', 'Badminton' => 'Badminton', 'Mini Soccer' => 'Mini Soccer'];

    $statusBadge = function (Booking $item): array {
        if ($item->status === 'pending') {
            return $item->payment_proof_path
                ? ['label' => 'Menunggu Verifikasi', 'color' => 'blue']
                : ['label' => 'Belum Bayar', 'color' => 'amber'];
        }

        return match ($item->status) {
            'confirmed', 'paid', 'approved', 'completed' => ['label' => ucfirst($item->status), 'color' => 'green'],
            'cancelled', 'rejected' => ['label' => ucfirst($item->status), 'color' => 'red'],
            default => ['label' => ucfirst((string) $item->status), 'color' => 'zinc'],
        };
    };
@endphp

<div class="min-h-dvh bg-zinc-50/70 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100">

    {{-- Top bar --}}
    <header class="sticky top-0 z-30 bg-white/90 dark:bg-zinc-950/90 backdrop-blur border-b border-zinc-200/80 dark:border-zinc-800">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6 sm:gap-8">
                <a href="{{ route('customer.dashboard') }}" wire:navigate class="font-semibold tracking-tight text-zinc-900 dark:text-zinc-100">
                    {{ config('app.name', 'Sport Center') }}
                </a>

                <nav class="flex items-center gap-4 sm:gap-6 text-sm text-zinc-500 dark:text-zinc-400">
                    <a href="{{ route('customer.dashboard') }}" wire:navigate class="font-medium text-zinc-900 dark:text-zinc-100">
                        Booking
                    </a>
                    <a href="#riwayat-booking" class="hover:text-zinc-900 dark:hover:text-zinc-100 transition-colors">
                        Riwayat
                    </a>
                </nav>
            </div>

            <flux:dropdown position="bottom" align="end">
                <flux:profile :name="auth()->user()?->name ?? 'Customer'" />

                <flux:menu>
                    <div class="px-2.5 py-1.5">
                        <div class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ auth()->user()?->name }}</div>
                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ auth()->user()?->email }}</div>
                    </div>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer">
                            Logout
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-12">

        {{-- Ringkasan singkat & daftar lapangan --}}
        <section class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <flux:heading size="xl" level="1">Booking Lapangan</flux:heading>
                    <flux:text class="mt-1">Pilih lapangan yang tersedia dan tentukan jadwal main Anda.</flux:text>
                </div>

                <div class="flex items-center gap-3 text-xs">
                    <a href="#riwayat-booking" class="inline-flex items-center gap-2 rounded-full border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 px-3 py-1.5 hover:border-zinc-300 dark:hover:border-zinc-700 transition">
                        <span class="size-2 rounded-full bg-emerald-500"></span>
                        <span class="text-zinc-600 dark:text-zinc-400">Aktif:</span>
                        <strong class="font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $activeCount }}</strong>
                    </a>
                    <a href="#riwayat-booking" class="inline-flex items-center gap-2 rounded-full border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 px-3 py-1.5 hover:border-zinc-300 dark:hover:border-zinc-700 transition">
                        <span class="size-2 rounded-full bg-amber-500"></span>
                        <span class="text-zinc-600 dark:text-zinc-400">Pending:</span>
                        <strong class="font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $pendingCount }}</strong>
                    </a>
                </div>
            </div>

            {{-- Filter kategori --}}
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ($categories as $key => $label)
                    <flux:button
                        size="sm"
                        :variant="$categoryFilter === $key ? 'primary' : 'ghost'"
                        wire:click="$set('categoryFilter', '{{ $key }}')"
                    >
                        {{ $label }}
                    </flux:button>
                @endforeach
            </div>

            {{-- Grid daftar lapangan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse ($courts as $court)
                    @php $isAvailable = $court->status === 'available'; @endphp

                    <article class="group flex flex-col rounded-2xl border border-zinc-200/80 dark:border-zinc-800 bg-white dark:bg-zinc-900/60 overflow-hidden transition hover:border-zinc-300 dark:hover:border-zinc-700">
                        <div class="relative aspect-[4/3] overflow-hidden bg-zinc-100 dark:bg-zinc-900 border-b border-zinc-100 dark:border-zinc-800/80">
                            @if ($court->image_path)
                                <img
                                    src="{{ asset('storage/' . $court->image_path) }}"
                                    alt="{{ $court->name }}"
                                    loading="lazy"
                                    class="size-full object-cover transition duration-300 {{ $isAvailable ? 'group-hover:scale-[1.02]' : 'opacity-50 grayscale' }}"
                                />
                            @else
                                <div class="size-full flex items-center justify-center text-xs text-zinc-400 dark:text-zinc-500">
                                    Belum ada foto lapangan
                                </div>
                            @endif

                            <div class="absolute top-3 left-3 flex items-center gap-1.5">
                                <flux:badge size="sm" color="zinc" class="backdrop-blur-md bg-white/90 dark:bg-zinc-900/90">
                                    {{ $court->category }}
                                </flux:badge>
                            </div>

                            @unless ($isAvailable)
                                <div class="absolute top-3 right-3">
                                    <flux:badge size="sm" color="amber">Maintenance</flux:badge>
                                </div>
                            @endunless
                        </div>

                        <div class="p-5 flex-1 flex flex-col">
                            <div class="space-y-1.5">
                                <flux:heading size="lg">{{ $court->name }}</flux:heading>

                                @if ($court->description)
                                    <flux:text size="sm" class="line-clamp-2">{{ $court->description }}</flux:text>
                                @endif
                            </div>

                            <div class="mt-auto pt-4 border-t border-zinc-100 dark:border-zinc-800/80 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">Tarif sewa</div>
                                    <div class="font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">
                                        {{ $rupiah($court->price_per_hour) }}
                                        <span class="text-xs font-normal text-zinc-500 dark:text-zinc-400">/ jam</span>
                                    </div>
                                </div>

                                <flux:button
                                    size="sm"
                                    variant="primary"
                                    :disabled="! $isAvailable"
                                    wire:click="openBooking({{ $court->id }})"
                                >
                                    {{ $isAvailable ? 'Booking' : 'Penuh / Tutup' }}
                                </flux:button>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-zinc-300 dark:border-zinc-800 bg-white dark:bg-zinc-900/40 py-16 text-center">
                        <div class="font-medium text-zinc-800 dark:text-zinc-200">Belum ada lapangan pada kategori ini</div>
                        <flux:text size="sm" class="mt-1">Silakan pilih kategori olahraga lainnya.</flux:text>
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Riwayat booking --}}
        <section id="riwayat-booking" class="space-y-4 scroll-mt-20">
            <div>
                <flux:heading size="lg">Riwayat Booking</flux:heading>
                <flux:text size="sm">Upload bukti transfer untuk pesanan berstatus pending agar segera diverifikasi admin.</flux:text>
            </div>

            <div class="rounded-2xl border border-zinc-200/80 dark:border-zinc-800 bg-white dark:bg-zinc-900/60 overflow-hidden">
                <div class="px-5 py-3 overflow-x-auto">
                    <flux:table :paginate="$myBookings" class="min-w-[740px]">
                        <flux:table.columns>
                            <flux:table.column>Kode & Lapangan</flux:table.column>
                            <flux:table.column>Jadwal Main</flux:table.column>
                            <flux:table.column>Total Bayar</flux:table.column>
                            <flux:table.column>Status</flux:table.column>
                            <flux:table.column align="end">Aksi</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @forelse ($myBookings as $item)
                                @php $badge = $statusBadge($item); @endphp
                                <flux:table.row :key="$item->id">
                                    <flux:table.cell>
                                        <div class="text-[11px] font-mono text-zinc-500 dark:text-zinc-400">
                                            {{ $item->booking_code }}
                                        </div>
                                        <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $item->court->name ?? 'Lapangan dihapus' }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                            {{ $item->court->category ?? '-' }}
                                            @if ($item->notes)
                                                &middot; <span class="italic">{{ $item->notes }}</span>
                                            @endif
                                        </div>
                                    </flux:table.cell>

                                    <flux:table.cell>
                                        <div class="text-zinc-900 dark:text-zinc-100">{{ \Carbon\Carbon::parse($item->booking_date)->translatedFormat('d M Y') }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400 tabular-nums">
                                            {{ substr($item->start_time, 0, 5) }} – {{ substr($item->end_time, 0, 5) }} WIB
                                        </div>
                                    </flux:table.cell>

                                    <flux:table.cell class="font-medium tabular-nums">
                                        <div>{{ $rupiah($item->total_price) }}</div>
                                        @if ($item->payment_proof_path)
                                            <a
                                                href="{{ asset('storage/' . $item->payment_proof_path) }}"
                                                target="_blank"
                                                class="text-[11px] text-blue-600 dark:text-blue-400 hover:underline"
                                            >
                                                Lihat bukti
                                            </a>
                                        @endif
                                    </flux:table.cell>

                                    <flux:table.cell>
                                        <flux:badge size="sm" inset="top bottom" :color="$badge['color']">
                                            {{ $badge['label'] }}
                                        </flux:badge>
                                    </flux:table.cell>

                                    <flux:table.cell align="end">
                                        @if ($item->status === 'pending')
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <flux:button
                                                    size="sm"
                                                    :variant="$item->payment_proof_path ? 'ghost' : 'primary'"
                                                    wire:click="openProofModal({{ $item->id }})"
                                                >
                                                    {{ $item->payment_proof_path ? 'Ganti Bukti' : 'Upload Bukti' }}
                                                </flux:button>

                                                <flux:button
                                                    size="sm"
                                                    variant="ghost"
                                                    class="text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30"
                                                    wire:click="cancelBooking({{ $item->id }})"
                                                    wire:confirm="Yakin ingin membatalkan booking ini?"
                                                >
                                                    Batalkan
                                                </flux:button>
                                            </div>
                                        @else
                                            <span class="text-xs text-zinc-400 dark:text-zinc-600">—</span>
                                        @endif
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5" class="py-12 text-center text-zinc-500 dark:text-zinc-400">
                                        Anda belum memiliki riwayat booking.
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                </div>
            </div>
        </section>
    </main>

    {{-- Modal booking baru --}}
    <flux:modal name="booking-modal" class="w-full max-w-md">
        <form wire:submit="submitBooking" class="space-y-5">
            <div>
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ $selectedCourt?->category }}</div>
                <flux:heading size="lg" class="mt-0.5">{{ $selectedCourt?->name }}</flux:heading>
                <flux:text class="mt-1">{{ $rupiah($selectedCourt?->price_per_hour ?? 0) }} / jam</flux:text>
            </div>

            <div class="space-y-4">
                <div>
                    <flux:input type="date" label="Tanggal main" wire:model="booking_date" min="{{ now()->format('Y-m-d') }}" />
                    <flux:error name="booking_date" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <flux:select label="Jam mulai" wire:model.live="start_time">
                            @for ($hour = 7; $hour <= 22; $hour++)
                                @php $time = sprintf('%02d:00', $hour); @endphp
                                <flux:select.option value="{{ $time }}">{{ $time }} WIB</flux:select.option>
                            @endfor
                        </flux:select>
                        <flux:error name="start_time" />
                    </div>

                    <div>
                        <flux:select label="Durasi" wire:model.live="duration">
                            @for ($d = 1; $d <= $this->maxAvailableDuration; $d++)
                                <flux:select.option value="{{ $d }}">{{ $d }} jam</flux:select.option>
                            @endfor
                        </flux:select>
                        <flux:error name="duration" />
                    </div>
                </div>

                <div>
                    <flux:input label="Catatan (opsional)" wire:model="notes" placeholder="Contoh: tambah pinjam rompi" />
                    <flux:error name="notes" />
                </div>

                {{-- Upload bukti transfer opsional langsung saat booking --}}
                <div class="space-y-2">
                    <flux:input
                        type="file"
                        label="Bukti pembayaran (opsional)"
                        wire:model="paymentProof"
                        accept="image/png,image/jpeg,image/webp"
                    />
                    <flux:text size="xs">Format JPG, PNG, atau WEBP (maks. 2 MB). Bisa diunggah nanti di Riwayat Booking.</flux:text>
                    <flux:error name="paymentProof" />

                    <div wire:loading wire:target="paymentProof" class="text-xs text-zinc-500">
                        Mengunggah preview foto...
                    </div>

                    @if ($paymentProof && str_starts_with((string) $paymentProof->getMimeType(), 'image/'))
                        <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900 p-2">
                            <img src="{{ $paymentProof->temporaryUrl() }}" alt="Preview bukti pembayaran" class="max-h-44 w-full rounded-lg object-contain" />
                        </div>
                    @endif
                </div>
            </div>

            <div class="rounded-xl bg-zinc-50 dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-4 space-y-2">
                <div class="flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                    <span>Jadwal pilihan</span>
                    <span class="font-medium text-zinc-800 dark:text-zinc-200 tabular-nums">{{ $this->timeRangePreview }}</span>
                </div>
                <div class="flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                    <span>Rekening tujuan</span>
                    <span class="font-medium text-zinc-800 dark:text-zinc-200">BCA 1234567890 a.n. Sport Center</span>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-zinc-200/70 dark:border-zinc-800">
                    <span class="text-sm text-zinc-600 dark:text-zinc-400">Total pembayaran</span>
                    <span class="text-lg font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">{{ $rupiah($this->totalPrice) }}</span>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-1">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submitBooking,paymentProof">
                    Konfirmasi Booking
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal upload / ganti bukti pembayaran --}}
    <flux:modal name="proof-modal" class="w-full max-w-md">
        <form wire:submit="uploadProof" class="space-y-5">
            <div>
                <div class="text-xs font-mono text-zinc-500 dark:text-zinc-400">{{ $proofBooking?->booking_code }}</div>
                <flux:heading size="lg" class="mt-0.5">Upload Bukti Pembayaran</flux:heading>
                <flux:text class="mt-1">
                    {{ $proofBooking?->court?->name }} &middot; Total <strong class="text-zinc-900 dark:text-zinc-100">{{ $rupiah($proofBooking?->total_price ?? 0) }}</strong>
                </flux:text>
            </div>

            <div class="rounded-xl bg-zinc-50 dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-3.5 text-xs space-y-1">
                <div class="text-zinc-500 dark:text-zinc-400">Transfer ke rekening berikut:</div>
                <div class="font-semibold text-zinc-900 dark:text-zinc-100">BCA 1234567890 a.n. Sport Center</div>
            </div>

            @if ($proofBooking?->payment_proof_path && ! $existingPaymentProof)
                <div class="space-y-1.5">
                    <div class="text-xs text-zinc-500 dark:text-zinc-400">Bukti yang tersimpan saat ini:</div>
                    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900 p-2">
                        <img
                            src="{{ asset('storage/' . $proofBooking->payment_proof_path) }}"
                            alt="Bukti pembayaran tersimpan"
                            class="max-h-48 w-full rounded-lg object-contain"
                        />
                    </div>
                </div>
            @endif

            <div class="space-y-2">
                <flux:input
                    type="file"
                    label="Pilih foto bukti transfer"
                    wire:model="existingPaymentProof"
                    accept="image/png,image/jpeg,image/webp"
                />
                <flux:text size="xs">Format JPG, PNG, atau WEBP (maksimal 2 MB).</flux:text>
                <flux:error name="existingPaymentProof" />

                <div wire:loading wire:target="existingPaymentProof" class="text-xs text-zinc-500">
                    Memuat preview foto...
                </div>

                @if ($existingPaymentProof && str_starts_with((string) $existingPaymentProof->getMimeType(), 'image/'))
                    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900 p-2">
                        <img src="{{ $existingPaymentProof->temporaryUrl() }}" alt="Preview bukti baru" class="max-h-48 w-full rounded-lg object-contain" />
                    </div>
                @endif
            </div>

            <div class="flex justify-end gap-2 pt-1">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="uploadProof,existingPaymentProof">
                    Simpan Bukti
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>