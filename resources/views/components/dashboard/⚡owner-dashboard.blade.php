<?php

use App\Models\Booking;
use App\Models\Court;
use Carbon\Carbon;
use Livewire\Component;

new class extends Component {
    private const ACTIVE_STATUSES = ['confirmed', 'completed'];
    private const OPERATING_HOURS_PER_DAY = 16; // 07:00 - 23:00

    public string $startDate = '';
    public string $endDate = '';

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
    }

    public function with(): array
    {
        [$start, $end] = $this->dateRange();

        $courtReports = $this->courtReports($start, $end);

        return [
            'greeting' => $this->greeting(),
            'verifiedRevenue' => $courtReports->sum('revenue'),
            'todayRevenue' => $this->todayRevenue(),
            'occupancyRate' => $this->occupancyRate($start, $end),
            'waitingVerificationCount' => Booking::where('status', 'pending')
                ->whereNotNull('payment_proof_path')
                ->count(),
            'totalActiveCount' => $courtReports->sum('active_count'),
            'totalCancelledCount' => $courtReports->sum('cancelled_count'),
            'courtReports' => $courtReports,
        ];
    }

    /** @return array{0: string, 1: string} */
    private function dateRange(): array
    {
        $start = $this->startDate ?: now()->startOfMonth()->toDateString();
        $end = $this->endDate ?: now()->toDateString();

        return [$start, max($start, $end)];
    }

    private function greeting(): string
    {
        $hour = now('Asia/Jakarta')->hour;

        return match (true) {
            $hour >= 4 && $hour < 11 => 'pagi',
            $hour >= 11 && $hour < 15 => 'siang',
            $hour >= 15 && $hour < 18 => 'sore',
            default => 'malam',
        };
    }

    private function todayRevenue(): float
    {
        return (float) Booking::whereDate('booking_date', now()->toDateString())
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->sum('total_price');
    }

    private function occupancyRate(string $start, string $end): float
    {
        $bookedHours = Booking::whereBetween('booking_date', [$start, $end])
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->get(['start_time', 'end_time'])
            ->sum(fn (Booking $b) => max(0, (strtotime((string) $b->end_time) - strtotime((string) $b->start_time)) / 3600));

        $days = (int) Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;
        $courts = max(1, Court::where('status', 'available')->count());
        $capacity = $days * $courts * self::OPERATING_HOURS_PER_DAY;

        return round(min(100, ($bookedHours / $capacity) * 100), 1);
    }

    /** Satu query agregat untuk semua lapangan (menghindari N+1). */
    private function courtReports(string $start, string $end)
    {
        $active = "'" . implode("','", self::ACTIVE_STATUSES) . "'";

        $stats = Booking::whereBetween('booking_date', [$start, $end])
            ->selectRaw("
                court_id,
                SUM(CASE WHEN status IN ($active) THEN 1 ELSE 0 END) AS active_count,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
                SUM(CASE WHEN status IN ($active) THEN total_price ELSE 0 END) AS revenue
            ")
            ->groupBy('court_id')
            ->get()
            ->keyBy('court_id');

        return Court::orderBy('name')->get()->map(fn (Court $court) => [
            'name' => $court->name,
            'category' => $court->category,
            'active_count' => (int) ($stats[$court->id]->active_count ?? 0),
            'cancelled_count' => (int) ($stats[$court->id]->cancelled_count ?? 0),
            'revenue' => (float) ($stats[$court->id]->revenue ?? 0),
        ]);
    }
};
?>

@php
    $rupiah = fn (float|int $amount) => 'Rp ' . number_format($amount, 0, ',', '.');

    $stats = [
        [
            'label' => 'Total Pendapatan',
            'value' => $rupiah($verifiedRevenue),
            'color' => 'text-[#2563EB] dark:text-blue-400',
            'hover' => 'group-hover:border-blue-400 dark:group-hover:border-blue-500 group-hover:bg-blue-50/20 dark:group-hover:bg-blue-950/20',
            'outline' => 'focus-visible:outline-blue-500',
            'route' => route('bookings.index'),
        ],
        [
            'label' => 'Pendapatan Hari Ini',
            'value' => $rupiah($todayRevenue),
            'color' => 'text-[#16A34A] dark:text-emerald-400',
            'hover' => 'group-hover:border-green-400 dark:group-hover:border-emerald-500 group-hover:bg-green-50/20 dark:group-hover:bg-emerald-950/20',
            'outline' => 'focus-visible:outline-emerald-500',
            'route' => route('bookings.index'),
        ],
        [
            'label' => 'Lapangan Terpakai',
            'value' => $occupancyRate . '%',
            'color' => 'text-[#D97706] dark:text-amber-400',
            'hover' => 'group-hover:border-amber-400 dark:group-hover:border-amber-500 group-hover:bg-amber-50/20 dark:group-hover:bg-amber-950/20',
            'outline' => 'focus-visible:outline-amber-500',
            'route' => route('courts.index'),
        ],
    ];
@endphp

<div class="space-y-6">
    {{-- Header + filter periode --}}
    <div>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1" class="text-zinc-900 dark:text-zinc-100">
                    Selamat {{ $greeting }}, {{ auth()->user()->name }}
                </flux:heading>
                <flux:text class="mt-2 mb-6 text-base text-zinc-600 dark:text-zinc-400">
                    Ringkasan aktivitas booking lapangan dan pendapatan aplikasi.
                </flux:text>
            </div>

            <div class="flex flex-wrap items-end gap-3 pb-6">
                <flux:input type="date" label="Dari Tanggal" wire:model.live="startDate" />
                <flux:input type="date" label="Sampai Tanggal" wire:model.live="endDate" />
            </div>
        </div>

        <flux:separator variant="subtle" />
    </div>

    {{-- Kartu statistik --}}
    <div wire:poll.visible.15s class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($stats as $stat)
            <a href="{{ $stat['route'] }}" wire:navigate class="block group rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 {{ $stat['outline'] }}">
                <flux:card class="h-full p-5 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-none cursor-pointer transition {{ $stat['hover'] }}">
                    <div class="flex items-center justify-between gap-3">
                        <div class="space-y-1">
                            <flux:text size="sm" class="text-zinc-600 dark:text-zinc-400">{{ $stat['label'] }}</flux:text>
                            <flux:heading size="lg" class="{{ $stat['color'] }} tabular-nums">{{ $stat['value'] }}</flux:heading>
                        </div>
                    </div>
                </flux:card>
            </a>
        @endforeach

        <a href="{{ route('bookings.index') }}" wire:navigate class="block group rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-500">
            <flux:card class="h-full p-5 bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-none cursor-pointer transition group-hover:border-amber-400 dark:group-hover:border-amber-500 group-hover:bg-amber-50/30 dark:group-hover:bg-amber-950/20">
                <div class="flex items-center justify-between gap-3">
                    <div class="space-y-1">
                        <flux:text size="sm" class="text-zinc-600 dark:text-zinc-400">Menunggu Verifikasi</flux:text>
                        <flux:heading size="lg" class="text-[#D97706] dark:text-amber-400 tabular-nums">{{ $waitingVerificationCount }}</flux:heading>
                    </div>
                </div>
            </flux:card>
        </a>
    </div>

    {{-- Laporan per lapangan --}}
    <flux:card class="p-0 overflow-hidden bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-none">
        <div class="px-6 py-4 border-b border-zinc-200 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-3">
            <flux:heading size="md" class="text-zinc-900 dark:text-zinc-100">Ringkasan Booking</flux:heading>
            <div class="text-sm text-zinc-600 dark:text-zinc-400">
                Total Aktif: <strong class="text-[#16A34A] dark:text-emerald-400 tabular-nums">{{ $totalActiveCount }}</strong> &middot;
                Total Batal: <strong class="text-[#DC2626] dark:text-rose-400 tabular-nums">{{ $totalCancelledCount }}</strong>
            </div>
        </div>

        <div class="overflow-x-auto">
            <flux:table class="w-full">
                <flux:table.columns>
                    <flux:table.column style="padding-inline: 1.5rem; padding-block: 0.875rem;" class="whitespace-nowrap min-w-[180px] text-zinc-700 dark:text-zinc-300">
                        Lapangan
                    </flux:table.column>
                    <flux:table.column style="padding-inline: 1.5rem; padding-block: 0.875rem;" class="whitespace-nowrap min-w-[140px] text-zinc-700 dark:text-zinc-300">
                        Kategori
                    </flux:table.column>
                    <flux:table.column style="padding-inline: 1.5rem; padding-block: 0.875rem;" class="whitespace-nowrap min-w-[130px] text-zinc-700 dark:text-zinc-300">
                        Booking Aktif
                    </flux:table.column>
                    <flux:table.column style="padding-inline: 1.5rem; padding-block: 0.875rem;" class="whitespace-nowrap min-w-[130px] text-zinc-700 dark:text-zinc-300">
                        Booking Batal
                    </flux:table.column>
                    <flux:table.column style="padding-inline: 1.5rem; padding-block: 0.875rem;" class="whitespace-nowrap min-w-[190px] text-zinc-700 dark:text-zinc-300" align="end">
                        Pendapatan Terverifikasi
                    </flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($courtReports as $report)
                        <flux:table.row :key="$report['name']" class="border-zinc-200 dark:border-zinc-800">
                            <flux:table.cell style="padding-inline: 1.5rem; padding-block: 0.875rem;" variant="strong" class="whitespace-nowrap text-zinc-900 dark:text-zinc-100">
                                {{ $report['name'] }}
                            </flux:table.cell>
                            <flux:table.cell style="padding-inline: 1.5rem; padding-block: 0.875rem;" class="whitespace-nowrap text-zinc-700 dark:text-zinc-300">
                                {{ $report['category'] }}
                            </flux:table.cell>
                            <flux:table.cell style="padding-inline: 1.5rem; padding-block: 0.875rem;" class="whitespace-nowrap">
                                <flux:badge color="green">{{ $report['active_count'] }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell style="padding-inline: 1.5rem; padding-block: 0.875rem;" class="whitespace-nowrap">
                                <flux:badge color="red">{{ $report['cancelled_count'] }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell style="padding-inline: 1.5rem; padding-block: 0.875rem;" align="end" class="whitespace-nowrap text-zinc-900 dark:text-zinc-100 tabular-nums">
                                {{ $rupiah($report['revenue']) }}
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="text-center py-10 px-6 text-zinc-600 dark:text-zinc-400">
                                Belum ada data lapangan.
                            </flux:table.cell>
                        </flux:row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </flux:card>
</div>