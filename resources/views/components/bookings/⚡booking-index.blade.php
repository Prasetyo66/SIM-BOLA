<?php

use App\Models\Booking;
use App\Models\Court;
use Flux\Flux;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new class extends Component {
    use WithFileUploads;
    use WithPagination;

    public ?int $bookingId = null;
    public $court_id = '';
    public $booking_date = '';
    public $start_time = '';
    public $end_time = '';
    public $status = 'pending';
    public $notes = '';
    public bool $isEdit = false;

    public string $statusFilter = '';
    public ?int $activePaymentBookingId = null;
    public $paymentProof = null;
    public ?int $verifyingBookingId = null;
    public string $rejectionReason = '';

    public function mount(): void
    {
        $courtId = request()->query('court_id');
        $date = request()->query('date');
        $startTime = request()->query('start_time');
        $endTime = request()->query('end_time');

        if ($courtId && $date && $startTime && $endTime && auth()->user()->can('booking.create')) {
            $this->court_id = (string) $courtId;
            $this->booking_date = (string) $date;
            $this->start_time = (string) $startTime;
            $this->end_time = (string) $endTime;
            $this->status = 'pending';
            $this->isEdit = false;
            Flux::modal('booking-modal')->show();
        }
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('booking.create');

        $this->reset(['bookingId', 'court_id', 'start_time', 'end_time', 'notes']);
        $this->booking_date = now()->toDateString();
        $this->status = 'pending';
        $this->isEdit = false;
        $this->resetErrorBag();

        Flux::modal('booking-modal')->show();
    }

    public function edit(Booking $booking): void
    {
        $this->authorize('booking.edit');

        $this->bookingId = $booking->id;
        $this->court_id = (string) $booking->court_id;
        $this->booking_date = (string) $booking->booking_date;
        $this->start_time = substr((string) $booking->start_time, 0, 5);
        $this->end_time = substr((string) $booking->end_time, 0, 5);
        $this->status = (string) $booking->status;
        $this->notes = (string) ($booking->notes ?? '');
        $this->isEdit = true;
        $this->resetErrorBag();

        Flux::modal('booking-modal')->show();
    }

    public function save(): void
    {
        $this->authorize($this->isEdit ? 'booking.edit' : 'booking.create');

        $this->validate([
            'court_id' => 'required|exists:courts,id',
            'booking_date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required|after:start_time',
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'notes' => 'nullable|string|max:500',
        ]);

        $court = Court::findOrFail($this->court_id);
        if ($court->status !== 'available' && $this->status !== 'cancelled') {
            $this->addError('court_id', 'Lapangan ini sedang dalam status maintenance.');
            return;
        }

        // Validasi bentrok jadwal hanya terhadap booking yang aktif menempati slot
        $isConflict = Booking::where('court_id', $this->court_id)
            ->where('booking_date', $this->booking_date)
            ->occupyingSlot()
            ->where(function ($query) {
                $query->where('start_time', '<', $this->end_time)
                    ->where('end_time', '>', $this->start_time);
            })
            ->when($this->bookingId, fn ($q) => $q->where('id', '!=', $this->bookingId))
            ->exists();

        if ($isConflict) {
            $this->addError('start_time', 'Jadwal pada lapangan dan rentang jam tersebut sudah terisi.');
            return;
        }

        $startTimestamp = strtotime($this->booking_date . ' ' . $this->start_time);
        $endTimestamp = strtotime($this->booking_date . ' ' . $this->end_time);
        $durationHours = max(0.5, ($endTimestamp - $startTimestamp) / 3600);
        $totalPrice = round($durationHours * (float) $court->price_per_hour, 2);

        $existingBooking = $this->bookingId ? Booking::find($this->bookingId) : null;

        $finalStatus = auth()->user()->hasAnyRole(['super_admin', 'staff'])
            ? $this->status
            : ($existingBooking?->status ?? 'pending');

        $booking = Booking::updateOrCreate(
            ['id' => $this->bookingId],
            [
                'booking_code' => $existingBooking?->booking_code ?? 'BKG-' . now()->format('YmdHis') . '-' . random_int(10, 99),
                'user_id' => $existingBooking?->user_id ?? auth()->id(),
                'court_id' => $this->court_id,
                'booking_date' => $this->booking_date,
                'start_time' => $this->start_time,
                'end_time' => $this->end_time,
                'total_price' => $totalPrice,
                'status' => $finalStatus,
                'notes' => $this->notes !== '' ? $this->notes : null,
                'hold_expires_at' => $existingBooking
                    ? $existingBooking->hold_expires_at
                    : ($finalStatus === 'pending' ? now()->addMinutes(15) : null),
            ]
        );

        Flux::modal('booking-modal')->close();

        if (! $this->isEdit && $booking->status === 'pending' && ! $booking->payment_proof_path) {
            $this->openPaymentModal($booking->id);
            Flux::toast('Slot dikunci selama 15 menit. Silakan lakukan transfer & unggah bukti.');
            return;
        }

        Flux::toast($this->isEdit ? 'Data booking berhasil diperbarui.' : 'Booking baru berhasil dibuat.');
    }

    public function openPaymentModal(int $bookingId): void
    {
        $booking = Booking::findOrFail($bookingId);
        if ($booking->user_id !== auth()->id() && ! auth()->user()->hasAnyRole(['super_admin', 'staff'])) {
            abort(403);
        }

        $this->activePaymentBookingId = $booking->id;
        $this->reset('paymentProof');
        $this->resetErrorBag('paymentProof');
        Flux::modal('payment-modal')->show();
    }

    public function uploadPaymentProof(): void
    {
        $booking = Booking::findOrFail($this->activePaymentBookingId);

        if ($booking->user_id !== auth()->id() && ! auth()->user()->hasAnyRole(['super_admin', 'staff'])) {
            abort(403);
        }

        if ($booking->status !== 'pending') {
            $this->addError('paymentProof', 'Booking ini tidak lagi dalam status menunggu pembayaran.');
            return;
        }

        if ($booking->hold_expires_at && $booking->hold_expires_at->isPast() && ! $booking->payment_proof_path) {
            $this->addError('paymentProof', 'Waktu hold 15 menit telah habis. Silakan buat booking baru.');
            return;
        }

        $this->validate([
            'paymentProof' => ['required', 'image', 'max:2048'],
        ]);

        $path = $this->paymentProof->store('payment-proofs', 'public');

        $booking->update([
            'payment_proof_path' => $path,
        ]);

        $this->reset(['paymentProof', 'activePaymentBookingId']);
        Flux::modal('payment-modal')->close();
        Flux::toast('Bukti transfer berhasil diunggah. Status: Menunggu Verifikasi Admin.');
    }

    public function openVerifyModal(int $bookingId): void
    {
        $this->authorize('booking.edit');
        if (! auth()->user()->hasAnyRole(['super_admin', 'staff'])) {
            abort(403);
        }

        $this->verifyingBookingId = $bookingId;
        $this->rejectionReason = '';
        $this->resetErrorBag('rejectionReason');
        Flux::modal('verify-modal')->show();
    }

    public function approveBooking(): void
    {
        $this->authorize('booking.edit');
        if (! auth()->user()->hasAnyRole(['super_admin', 'staff'])) {
            abort(403);
        }

        $booking = Booking::findOrFail($this->verifyingBookingId);
        $booking->update([
            'status' => 'confirmed',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);

        $this->reset(['verifyingBookingId', 'rejectionReason']);
        Flux::modal('verify-modal')->close();
        Flux::toast('Booking disetujui dan berstatus Aktif.');
    }

    public function rejectBooking(): void
    {
        $this->authorize('booking.edit');
        if (! auth()->user()->hasAnyRole(['super_admin', 'staff'])) {
            abort(403);
        }

        $this->validate([
            'rejectionReason' => ['nullable', 'string', 'max:255'],
        ]);

        $booking = Booking::findOrFail($this->verifyingBookingId);
        $booking->update([
            'status' => 'cancelled',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => $this->rejectionReason !== '' ? $this->rejectionReason : 'Bukti transfer ditolak oleh Admin.',
        ]);

        $this->reset(['verifyingBookingId', 'rejectionReason']);
        Flux::modal('verify-modal')->close();
        Flux::toast('Booking ditolak dan slot dikembalikan ke daftar tersedia.');
    }

    public function delete(Booking $booking): void
    {
        $this->authorize('booking.delete');
        $booking->delete();
        Flux::toast('Data booking berhasil dihapus.');
    }

    public function with(): array
    {
        $isStaffOrAdmin = auth()->user()->hasAnyRole(['super_admin', 'staff']);

        $query = Booking::with(['court', 'user', 'verifier'])->latest();

        if (! $isStaffOrAdmin) {
            $query->where('user_id', auth()->id());
        }

        if ($this->statusFilter === 'waiting_verification') {
            $query->where('status', 'pending')->whereNotNull('payment_proof_path');
        } elseif ($this->statusFilter === 'waiting_payment') {
            $query->where('status', 'pending')->whereNull('payment_proof_path');
        } elseif (in_array($this->statusFilter, ['confirmed', 'completed', 'cancelled'], true)) {
            $query->where('status', $this->statusFilter);
        }

        $estimatedPrice = null;
        if ($this->court_id && $this->start_time && $this->end_time && strtotime($this->end_time) > strtotime($this->start_time)) {
            $selectedCourt = Court::find($this->court_id);
            if ($selectedCourt) {
                $hours = (strtotime($this->end_time) - strtotime($this->start_time)) / 3600;
                $estimatedPrice = round($hours * (float) $selectedCourt->price_per_hour);
            }
        }

        return [
            'bookings' => $query->paginate(10),
            'courts' => Court::orderBy('name')->get(),
            'estimatedPrice' => $estimatedPrice,
            'activePaymentBooking' => $this->activePaymentBookingId ? Booking::with('court')->find($this->activePaymentBookingId) : null,
            'verifyingBooking' => $this->verifyingBookingId ? Booking::with(['court', 'user'])->find($this->verifyingBookingId) : null,
            'isStaffOrAdmin' => $isStaffOrAdmin,
        ];
    }
};
?>

<div class="space-y-6">
    {{-- Header & Filter --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <flux:heading size="xl" class="text-zinc-900 dark:text-zinc-100">Manajemen Booking Lapangan</flux:heading>
            <flux:subheading class="text-zinc-600 dark:text-zinc-400">
                Kelola reservasi jadwal, transfer manual, dan verifikasi pembayaran.
            </flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <flux:select wire:model.live="statusFilter" class="w-full sm:w-52">
                <flux:select.option value="">Semua Status</flux:select.option>
                <flux:select.option value="waiting_payment">Menunggu Pembayaran</flux:select.option>
                <flux:select.option value="waiting_verification">Menunggu Verifikasi</flux:select.option>
                <flux:select.option value="confirmed">Aktif (Confirmed)</flux:select.option>
                <flux:select.option value="completed">Selesai</flux:select.option>
                <flux:select.option value="cancelled">Dibatalkan / Ditolak</flux:select.option>
            </flux:select>

            @can('booking.create')
                <flux:button variant="primary" class="min-h-11 shrink-0" wire:click="create">
                    + Buat Booking
                </flux:button>
            @endcan
        </div>
    </div>

    {{-- Tabel Data Booking --}}
    <flux:card class="p-0 overflow-hidden bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-none">
        <div class="px-6 py-2">
            <flux:table :paginate="$bookings">
                <flux:table.columns>
                    <flux:table.column class="w-36 text-zinc-700 dark:text-zinc-300">Kode Booking</flux:table.column>
                    <flux:table.column class="w-40 text-zinc-700 dark:text-zinc-300">Lapangan</flux:table.column>
                    <flux:table.column class="w-40 text-zinc-700 dark:text-zinc-300">Pemesan</flux:table.column>
                    <flux:table.column class="w-44 text-zinc-700 dark:text-zinc-300">Tanggal &amp; Jam</flux:table.column>
                    <flux:table.column class="w-36 text-zinc-700 dark:text-zinc-300">Total Biaya</flux:table.column>
                    <flux:table.column class="w-36 text-zinc-700 dark:text-zinc-300">Status</flux:table.column>
                    <flux:table.column class="w-44 text-zinc-700 dark:text-zinc-300" align="end">Aksi</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($bookings as $booking)
                        <flux:table.row :key="$booking->id" class="border-zinc-200 dark:border-zinc-800 hover:bg-zinc-50/70 dark:hover:bg-zinc-800/50 transition-colors">
                            <flux:table.cell>
                                <div class="font-mono font-semibold text-zinc-900 dark:text-zinc-100">
                                    {{ $booking->booking_code }}
                                </div>
                                @if ($booking->status === 'pending' && ! $booking->payment_proof_path && $booking->hold_expires_at && $booking->hold_expires_at->isFuture())
                                    <div class="mt-1 text-xs font-medium text-[#D97706] dark:text-amber-400">
                                        Hold s/d {{ $booking->hold_expires_at->format('H:i') }}
                                    </div>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell class="font-medium text-zinc-800 dark:text-zinc-200">
                                {{ $booking->court?->name ?? '-' }}
                            </flux:table.cell>

                            <flux:table.cell class="text-zinc-700 dark:text-zinc-300">
                                {{ $booking->user?->name ?? '-' }}
                            </flux:table.cell>

                            <flux:table.cell>
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $booking->booking_date }}</div>
                                <div class="text-xs text-zinc-600 dark:text-zinc-400 mt-0.5 tabular-nums">
                                    {{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }} WIB
                                </div>
                            </flux:table.cell>

                            <flux:table.cell class="font-semibold tabular-nums text-zinc-900 dark:text-zinc-100">
                                Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}
                            </flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" :color="$booking->statusColor()">
                                    {{ $booking->statusLabel() }}
                                </flux:badge>
                            </flux:table.cell>

                            <flux:table.cell align="end">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($booking->status === 'pending' && ($booking->user_id === auth()->id() || $isStaffOrAdmin))
                                        <flux:button
                                            size="sm"
                                            variant="primary"
                                            class="min-h-10"
                                            wire:click="openPaymentModal({{ $booking->id }})"
                                        >
                                            {{ $booking->payment_proof_path ? 'Ubah Bukti' : 'Upload Bukti' }}
                                        </flux:button>
                                    @endif

                                    @if ($isStaffOrAdmin && $booking->status === 'pending')
                                        <flux:button
                                            size="sm"
                                            variant="outline"
                                            class="min-h-10"
                                            wire:click="openVerifyModal({{ $booking->id }})"
                                        >
                                            Verifikasi
                                        </flux:button>
                                    @endif

                                    @can('booking.edit')
                                        <flux:button
                                            size="sm"
                                            variant="ghost"
                                            class="min-h-10"
                                            wire:click="edit({{ $booking->id }})"
                                        >
                                            Edit
                                        </flux:button>
                                    @endcan

                                    @can('booking.delete')
                                        <flux:button
                                            size="sm"
                                            variant="danger"
                                            class="min-h-10"
                                            wire:click="delete({{ $booking->id }})"
                                            wire:confirm="Yakin ingin menghapus data booking {{ $booking->booking_code }}?"
                                        >
                                            Hapus
                                        </flux:button>
                                    @endcan
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-12 text-center">
                                <div class="space-y-1 text-zinc-600 dark:text-zinc-400">
                                    <div class="font-medium text-zinc-700 dark:text-zinc-300">Belum ada data booking lapangan</div>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>

    {{-- Modal Form Booking --}}
    <flux:modal name="booking-modal" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800">
        <form wire:submit="save" class="space-y-5">
            <div class="space-y-1">
                <flux:heading size="lg" class="text-zinc-900 dark:text-zinc-100">
                    {{ $isEdit ? 'Edit Data Booking' : 'Buat Booking Baru' }}
                </flux:heading>
                <flux:subheading class="text-zinc-600 dark:text-zinc-400">
                    Pilih lapangan dan rentang waktu bermain yang tersedia.
                </flux:subheading>
            </div>

            <div class="space-y-4">
                <flux:select label="Pilih Lapangan" wire:model.live="court_id" placeholder="Pilih lapangan...">
                    @foreach ($courts as $court)
                        <flux:select.option value="{{ $court->id }}">
                            {{ $court->name }} ({{ $court->category }} - Rp {{ number_format((float) $court->price_per_hour, 0, ',', '.') }}/jam)
                            @if ($court->status !== 'available')
                                [Maintenance]
                            @endif
                        </flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input label="Tanggal Main" type="date" wire:model.live="booking_date" />

                <div class="grid grid-cols-2 gap-3">
                    <flux:input label="Jam Mulai" type="time" wire:model.live="start_time" />
                    <flux:input label="Jam Selesai" type="time" wire:model.live="end_time" />
                </div>

                @if (! is_null($estimatedPrice))
                    <div class="rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/60 dark:bg-blue-950/30 px-4 py-3 flex items-center justify-between">
                        <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Estimasi Total Biaya</span>
                        <span class="text-base font-bold text-[#2563EB] dark:text-blue-400 tabular-nums">
                            Rp {{ number_format($estimatedPrice, 0, ',', '.') }}
                        </span>
                    </div>
                @endif

                @if ($isStaffOrAdmin)
                    <flux:select label="Status Booking" wire:model="status">
                        <flux:select.option value="pending">Pending</flux:select.option>
                        <flux:select.option value="confirmed">Confirmed</flux:select.option>
                        <flux:select.option value="completed">Completed</flux:select.option>
                        <flux:select.option value="cancelled">Cancelled</flux:select.option>
                    </flux:select>
                @endif

                <flux:textarea label="Catatan Tambahan" wire:model="notes" rows="2" placeholder="Opsional..." />
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                <flux:modal.close>
                    <flux:button variant="ghost" class="min-h-11">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled">
                    Simpan Booking
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal Instruksi Transfer & Upload Bukti (F3) --}}
    <flux:modal name="payment-modal" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800">
        @if ($activePaymentBooking)
            <form wire:submit="uploadPaymentProof" class="space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <flux:heading size="lg" class="text-zinc-900 dark:text-zinc-100">Konfirmasi Transfer Manual</flux:heading>
                        <flux:subheading class="text-zinc-600 dark:text-zinc-400">
                            Lakukan transfer sesuai nominal lalu unggah bukti bayar.
                        </flux:subheading>
                    </div>
                    <flux:badge color="zinc" class="font-mono shrink-0">
                        {{ $activePaymentBooking->booking_code }}
                    </flux:badge>
                </div>

                <div class="rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/70 dark:bg-blue-950/30 p-4 space-y-2.5 text-sm">
                    <div class="font-semibold text-[#2563EB] dark:text-blue-400">Instruksi Transfer Bank</div>

                    <div class="grid grid-cols-2 gap-2 pt-1 text-zinc-700 dark:text-zinc-300">
                        <div>
                            <div class="text-xs text-zinc-600 dark:text-zinc-400">Bank &amp; No. Rekening</div>
                            <div class="font-semibold text-zinc-900 dark:text-zinc-100">BCA 1234-567-890</div>
                        </div>
                        <div>
                            <div class="text-xs text-zinc-600 dark:text-zinc-400">Atas Nama</div>
                            <div class="font-semibold text-zinc-900 dark:text-zinc-100">RAW SPORTS CENTER</div>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-blue-200/70 dark:border-blue-800/60 flex items-center justify-between">
                        <span class="text-xs font-medium text-zinc-600 dark:text-zinc-400">Total Transfer</span>
                        <span class="text-base font-bold text-[#2563EB] dark:text-blue-400 tabular-nums">
                            Rp {{ number_format((float) $activePaymentBooking->total_price, 0, ',', '.') }}
                        </span>
                    </div>

                    @if ($activePaymentBooking->hold_expires_at && ! $activePaymentBooking->payment_proof_path)
                        <div class="text-xs font-medium text-[#D97706] dark:text-amber-400 pt-1">
                            Batas waktu hold slot: {{ $activePaymentBooking->hold_expires_at->format('H:i') }} WIB (15 menit)
                        </div>
                    @endif
                </div>

                @if ($paymentProof && method_exists($paymentProof, 'temporaryUrl'))
                    <div class="space-y-1.5">
                        <flux:text size="sm" variant="strong" class="text-zinc-900 dark:text-zinc-100">Preview Bukti Baru:</flux:text>
                        <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2 flex justify-center">
                            <img
                                src="{{ $paymentProof->temporaryUrl() }}"
                                alt="Preview Bukti Transfer"
                                class="max-h-48 rounded-lg object-contain"
                            />
                        </div>
                    </div>
                @elseif ($activePaymentBooking->payment_proof_path)
                    <div class="space-y-1.5">
                        <flux:text size="sm" variant="strong" class="text-zinc-900 dark:text-zinc-100">Bukti Transfer Terunggah:</flux:text>
                        <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2 flex justify-center">
                            <img
                                src="{{ asset('storage/' . $activePaymentBooking->payment_proof_path) }}"
                                alt="Bukti Transfer"
                                class="max-h-48 rounded-lg object-contain"
                            />
                        </div>
                    </div>
                @endif

                <flux:input
                    type="file"
                    label="Unggah Foto Bukti Transfer (JPG/PNG, maks 2MB)"
                    wire:model="paymentProof"
                    accept="image/*"
                />

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <flux:modal.close>
                        <flux:button variant="ghost" class="min-h-11">Tutup</flux:button>
                    </flux:modal.close>
                    <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled">
                        Kirim Bukti Bayar
                    </flux:button>
                </div>
            </form>
        @endif
    </flux:modal>

    {{-- Modal Panel Verifikasi Admin (F4) --}}
    <flux:modal name="verify-modal" class="w-full max-w-lg bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800">
        @if ($verifyingBooking)
            <div class="space-y-5">
                <div class="space-y-1">
                    <flux:heading size="lg" class="text-zinc-900 dark:text-zinc-100">Verifikasi Pembayaran Booking</flux:heading>
                    <flux:subheading class="text-zinc-600 dark:text-zinc-400">
                        Periksa kesesuaian nominal dan bukti transfer sebelum menyetujui jadwal.
                    </flux:subheading>
                </div>

                <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-[#F9FAFB] dark:bg-zinc-950 p-4 grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <div class="text-xs text-zinc-600 dark:text-zinc-400">Kode Booking</div>
                        <div class="font-mono font-semibold text-zinc-900 dark:text-zinc-100">{{ $verifyingBooking->booking_code }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-zinc-600 dark:text-zinc-400">Pemesan</div>
                        <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $verifyingBooking->user?->name ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-zinc-600 dark:text-zinc-400">Lapangan</div>
                        <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $verifyingBooking->court?->name ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-zinc-600 dark:text-zinc-400">Jadwal Main</div>
                        <div class="font-medium text-zinc-900 dark:text-zinc-100 tabular-nums">
                            {{ $verifyingBooking->booking_date }} ({{ substr((string) $verifyingBooking->start_time, 0, 5) }} - {{ substr((string) $verifyingBooking->end_time, 0, 5) }})
                        </div>
                    </div>
                    <div class="col-span-2 pt-2 border-t border-zinc-200 dark:border-zinc-800 flex items-center justify-between">
                        <span class="text-xs font-medium text-zinc-600 dark:text-zinc-400">Total Pembayaran</span>
                        <span class="text-base font-bold text-zinc-900 dark:text-zinc-100 tabular-nums">
                            Rp {{ number_format((float) $verifyingBooking->total_price, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <div class="space-y-2">
                    <flux:text variant="strong" size="sm" class="text-zinc-900 dark:text-zinc-100">Bukti Transfer:</flux:text>
                    @if ($verifyingBooking->payment_proof_path)
                        <div class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 p-2 flex justify-center">
                            <img
                                src="{{ asset('storage/' . $verifyingBooking->payment_proof_path) }}"
                                alt="Bukti Transfer {{ $verifyingBooking->booking_code }}"
                                class="w-full max-h-64 rounded-lg object-contain bg-white dark:bg-zinc-900"
                            />
                        </div>
                    @else
                        <div class="rounded-xl border border-amber-200 dark:border-amber-800/70 bg-amber-50 dark:bg-amber-950/30 p-3.5 text-sm text-[#D97706] dark:text-amber-400">
                            Pemesan belum mengunggah bukti transfer.
                        </div>
                    @endif
                </div>

                <flux:input
                    label="Alasan Penolakan (opsional jika menolak)"
                    wire:model="rejectionReason"
                    placeholder="Contoh: Nominal tidak sesuai atau bukti tidak terbaca"
                />

                <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                    <flux:modal.close>
                        <flux:button variant="ghost" class="min-h-11">Batal</flux:button>
                    </flux:modal.close>
                    <flux:button
                        type="button"
                        variant="danger"
                        class="min-h-11"
                        wire:click="rejectBooking"
                    >
                        Tolak
                    </flux:button>
                    <flux:button
                        type="button"
                        variant="primary"
                        class="min-h-11"
                        wire:click="approveBooking"
                    >
                        Setujui
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>
</div>