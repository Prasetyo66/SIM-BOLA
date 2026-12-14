<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $hold_expires_at
 * @property Carbon|null $verified_at
 * @property string|null $payment_proof_path
 * @property string $status
 */
class Booking extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hold_expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Bookings that currently occupy a time slot (confirmed, completed,
     * pending with uploaded proof, or pending within active 15-min hold).
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeOccupyingSlot(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('status', ['confirmed', 'completed'])
                ->orWhere(function (Builder $pending) {
                    $pending->where('status', 'pending')
                        ->where(function (Builder $holdOrProof) {
                            $holdOrProof->whereNotNull('payment_proof_path')
                                ->orWhereNull('hold_expires_at')
                                ->orWhere('hold_expires_at', '>', now());
                        });
                });
        });
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'confirmed' => 'Aktif',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => $this->payment_proof_path
                ? 'Menunggu Verifikasi'
                : ($this->hold_expires_at && $this->hold_expires_at->isPast() ? 'Hold Kedaluwarsa' : 'Menunggu Pembayaran'),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'confirmed' => 'green',
            'completed' => 'blue',
            'cancelled' => 'red',
            default => $this->payment_proof_path ? 'blue' : 'amber',
        };
    }
}