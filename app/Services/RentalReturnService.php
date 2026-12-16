<?php

namespace App\Services;

use App\Contracts\LateFeeCalculator;
use App\Enums\RentalStatus;
use App\Models\Equipment;
use App\Models\Rental;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Abstraksi proses pengembalian alat: catat kondisi, hitung denda,
 * perbarui total dan status pembayaran, lalu ubah status (semua dalam satu transaksi).
 */
class RentalReturnService
{
    /** Kondisi saat dikembalikan: kondisi alat biasa + hilang. */
    public const RETURN_CONDITIONS = Equipment::CONDITIONS + ['hilang' => 'Hilang'];

    public function __construct(private readonly LateFeeCalculator $lateFee)
    {
    }

    public function lateFeeRule(): string
    {
        return $this->lateFee->label();
    }

    /** Jumlah hari lewat jatuh tempo sampai hari ini (0 bila belum lewat). */
    public function lateDays(Rental $rental): int
    {
        if (! today()->gt($rental->due_date)) {
            return 0;
        }

        return (int) $rental->due_date->diffInDays(today(), true);
    }

    public function estimateLateFee(Rental $rental): int
    {
        return $this->lateFee->calculate($rental, $this->lateDays($rental));
    }

    /**
     * @param  array<int|string, string>  $conditions  condition_in per id rental_item
     * @return int denda keterlambatan yang ditambahkan
     *
     * @throws DomainException bila status penyewaan belum/tidak boleh dikembalikan
     */
    public function process(Rental $rental, array $conditions, int $damageFee, int $userId): int
    {
        return DB::transaction(function () use ($rental, $conditions, $damageFee, $userId) {
            $rental->refresh();

            if (! $rental->status->canMoveTo(RentalStatus::Dikembalikan)) {
                throw new DomainException(
                    $rental->status === RentalStatus::Dipesan
                        ? 'Alat belum diambil, jadi belum bisa dikembalikan.'
                        : 'Penyewaan ini sudah selesai dikembalikan.'
                );
            }

            foreach ($rental->items as $item) {
                $item->update(['condition_in' => $conditions[$item->id] ?? null]);
            }

            $lateFee = $this->estimateLateFee($rental);

            $rental->extra_fee += $damageFee + $lateFee;
            $rental->save();

            $rental->markAsReturned($userId);
            $rental->refreshTotal();
            $rental->refreshPaymentStatus();

            return $lateFee;
        });
    }
}
