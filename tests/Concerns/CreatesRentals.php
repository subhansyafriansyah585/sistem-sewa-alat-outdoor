<?php

namespace Tests\Concerns;

use App\Enums\RentalStatus;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;

/** Pembuat data penyewaan untuk tes (tidak bergantung pada RentalFactory). */
trait CreatesRentals
{
    protected function pegawai(): User
    {
        return User::factory()->create(['role' => 'pegawai']);
    }

    /**
     * Penyewaan dengan satu item (tarif per hari = $price, jumlah = $qty), total sudah dihitung.
     */
    protected function makeRental(
        User $user,
        string $start,
        string $end,
        RentalStatus $status = RentalStatus::Dipesan,
        int $price = 100000,
        int $qty = 1,
    ): Rental {
        $rental = Rental::create([
            'invoice_number' => Rental::generateInvoiceNumber(),
            'customer_id' => Customer::factory()->create()->id,
            'created_by' => $user->id,
            'start_date' => $start,
            'due_date' => $end,
            'status' => $status->value,
        ]);

        RentalItem::create([
            'rental_id' => $rental->id,
            'equipment_id' => Equipment::factory()->create(['stock' => 10])->id,
            'quantity' => $qty,
            'unit_price' => $price,
        ]);

        $rental->refreshTotal();

        return $rental->fresh();
    }

    /** Payload kondisi untuk semua item penyewaan. */
    protected function conditionsFor(Rental $rental, string $condition = 'baik'): array
    {
        return $rental->items->mapWithKeys(fn ($item) => [$item->id => $condition])->all();
    }
}
