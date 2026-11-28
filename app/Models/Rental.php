<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Rental extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number', 'customer_id', 'created_by', 'start_date', 'due_date',
        'returned_at', 'extra_fee', 'total_price', 'status', 'payment_status', 'notes',
    ];

    protected $attributes = [
        'status' => 'dipesan',
        'payment_status' => 'belum_bayar',
        'extra_fee' => 0,
        'total_price' => 0,
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'returned_at' => 'datetime',
        'extra_fee' => 'integer',
        'total_price' => 'integer',
        'status' => RentalStatus::class,
        'payment_status' => PaymentStatus::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(RentalStatusLog::class);
    }

    /** Nomor transaksi unik, mis. RNT-20261125-0001. */
    public static function generateInvoiceNumber(): string
    {
        $today = now()->format('Ymd');
        $count = static::where('invoice_number', 'like', "RNT-{$today}-%")->count() + 1;

        return sprintf('RNT-%s-%04d', $today, $count);
    }

    /** Lama sewa (hari), tanggal mulai dan tanggal kembali sama-sama dihitung. Minimal 1. */
    public function rentalDays(): int
    {
        return max(1, (int) $this->start_date->diffInDays($this->due_date) + 1);
    }

    /** total = jumlah(unit_price x quantity) x lama sewa + biaya tambahan. */
    public function calculateTotal(): int
    {
        $perDay = $this->items()->get()->sum(fn (RentalItem $i) => $i->unit_price * $i->quantity);

        return ($perDay * $this->rentalDays()) + $this->extra_fee;
    }

    public function refreshTotal(): void
    {
        $this->total_price = $this->calculateTotal();
        $this->save();
    }

    public function paidTotal(): int
    {
        return (int) $this->payments()->sum('amount');
    }

    public function refreshPaymentStatus(): void
    {
        $this->payment_status = PaymentStatus::fromAmounts($this->paidTotal(), $this->total_price);
        $this->save();
    }

    public function isLate(): bool
    {
        return in_array($this->status, [RentalStatus::Disewa, RentalStatus::Terlambat], true)
            && $this->due_date->lt(today());
    }

    /** Ubah status mengikuti urutan yang diizinkan, lalu catat ke log. */
    public function transitionTo(RentalStatus $next, int $userId): void
    {
        if (! $this->status->canMoveTo($next)) {
            throw new DomainException(
                "Status tidak boleh berubah dari {$this->status->value} ke {$next->value}."
            );
        }

        DB::transaction(function () use ($next, $userId) {
            $this->status = $next;

            if ($next === RentalStatus::Dikembalikan) {
                $this->returned_at = now();
            }

            $this->save();
            $this->statusLogs()->create(['status' => $next->value, 'changed_by' => $userId]);
        });
    }

    public function markAsRented(int $userId): void
    {
        $this->transitionTo(RentalStatus::Disewa, $userId);
    }

    public function markAsReturned(int $userId): void
    {
        $this->transitionTo(RentalStatus::Dikembalikan, $userId);
    }
}
