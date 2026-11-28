<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Customer;
use App\Models\Equipment;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalLogicTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role' => 'pegawai']);
    }

    private function makeRental(string $start, string $end, RentalStatus $status, array $items): Rental
    {
        static $n = 0;
        $n++;

        $rental = Rental::create([
            'invoice_number' => sprintf('RNT-TEST-%04d', $n),
            'customer_id' => Customer::factory()->create()->id,
            'created_by' => $this->user->id,
            'start_date' => $start,
            'due_date' => $end,
            'status' => $status->value,
        ]);

        foreach ($items as [$equipment, $qty, $price]) {
            RentalItem::create([
                'rental_id' => $rental->id,
                'equipment_id' => $equipment->id,
                'quantity' => $qty,
                'unit_price' => $price,
            ]);
        }

        return $rental;
    }

    public function test_stok_tersedia_dihitung_dari_penyewaan_yang_beririsan(): void
    {
        $tenda = Equipment::factory()->create(['stock' => 5]);

        $this->makeRental('2026-12-10', '2026-12-12', RentalStatus::Dipesan, [[$tenda, 2, 75000]]);
        $this->makeRental('2026-12-12', '2026-12-14', RentalStatus::Disewa, [[$tenda, 1, 75000]]);
        $this->makeRental('2026-12-13', '2026-12-15', RentalStatus::Dikembalikan, [[$tenda, 3, 75000]]); // tidak dihitung

        $this->assertSame(3, $tenda->availableStock('2026-12-11', '2026-12-11'));
        $this->assertSame(2, $tenda->availableStock('2026-12-12', '2026-12-13'));
        $this->assertSame(4, $tenda->availableStock('2026-12-13', '2026-12-13'));
        $this->assertSame(5, $tenda->availableStock('2026-12-15', '2026-12-16'));
    }

    public function test_stok_tersedia_tidak_pernah_negatif(): void
    {
        $tenda = Equipment::factory()->create(['stock' => 1]);
        $this->makeRental('2026-12-10', '2026-12-12', RentalStatus::Disewa, [[$tenda, 3, 75000]]);

        $this->assertSame(0, $tenda->availableStock('2026-12-10', '2026-12-10'));
    }

    public function test_penyewaan_yang_sedang_diedit_tidak_menghitung_dirinya_sendiri(): void
    {
        $tenda = Equipment::factory()->create(['stock' => 5]);
        $rental = $this->makeRental('2026-12-10', '2026-12-12', RentalStatus::Dipesan, [[$tenda, 2, 75000]]);

        $this->assertSame(5, $tenda->availableStock('2026-12-10', '2026-12-12', $rental->id));
    }

    public function test_total_biaya_dihitung_dari_item_lama_sewa_dan_biaya_tambahan(): void
    {
        $tenda = Equipment::factory()->create();
        $carrier = Equipment::factory()->create();

        // 10-12 Des = 3 hari; per hari = 2x50.000 + 1x30.000 = 130.000
        $rental = $this->makeRental('2026-12-10', '2026-12-12', RentalStatus::Dipesan, [
            [$tenda, 2, 50000],
            [$carrier, 1, 30000],
        ]);
        $rental->update(['extra_fee' => 10000]);

        $this->assertSame(3, $rental->rentalDays());
        $this->assertSame(400000, $rental->calculateTotal());

        $rental->refreshTotal();
        $this->assertSame(400000, $rental->fresh()->total_price);
    }

    public function test_status_hanya_boleh_maju_sesuai_urutan(): void
    {
        $rental = $this->makeRental('2026-12-10', '2026-12-12', RentalStatus::Dipesan, []);

        $rental->markAsRented($this->user->id);
        $this->assertSame(RentalStatus::Disewa, $rental->fresh()->status);

        $rental->markAsReturned($this->user->id);
        $fresh = $rental->fresh();
        $this->assertSame(RentalStatus::Dikembalikan, $fresh->status);
        $this->assertNotNull($fresh->returned_at);
        $this->assertCount(2, $fresh->statusLogs);
    }

    public function test_status_tidak_boleh_loncat_atau_mundur(): void
    {
        $rental = $this->makeRental('2026-12-10', '2026-12-12', RentalStatus::Dipesan, []);

        $this->expectException(DomainException::class);
        $rental->markAsReturned($this->user->id); // dipesan -> dikembalikan tidak diizinkan
    }

    public function test_deteksi_keterlambatan(): void
    {
        $late = $this->makeRental(
            now()->subDays(5)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Disewa, []
        );
        $onTime = $this->makeRental(
            now()->toDateString(), now()->addDays(2)->toDateString(), RentalStatus::Disewa, []
        );

        $this->assertTrue($late->isLate());
        $this->assertFalse($onTime->isLate());
    }

    public function test_status_pembayaran_mengikuti_jumlah_yang_dibayar(): void
    {
        $tenda = Equipment::factory()->create();
        $rental = $this->makeRental('2026-12-10', '2026-12-10', RentalStatus::Dipesan, [[$tenda, 1, 100000]]);
        $rental->refreshTotal();

        $rental->refreshPaymentStatus();
        $this->assertSame(PaymentStatus::BelumBayar, $rental->payment_status);

        Payment::create(['rental_id' => $rental->id, 'received_by' => $this->user->id, 'amount' => 40000, 'type' => 'uang_muka', 'paid_at' => now()]);
        $rental->refreshPaymentStatus();
        $this->assertSame(PaymentStatus::Sebagian, $rental->payment_status);

        Payment::create(['rental_id' => $rental->id, 'received_by' => $this->user->id, 'amount' => 60000, 'type' => 'pelunasan', 'paid_at' => now()]);
        $rental->refreshPaymentStatus();
        $this->assertSame(PaymentStatus::Lunas, $rental->payment_status);
    }

    public function test_nomor_transaksi_unik_dan_berurutan(): void
    {
        $first = Rental::generateInvoiceNumber();
        $this->assertMatchesRegularExpression('/^RNT-\d{8}-0001$/', $first);

        Rental::create([
            'invoice_number' => $first,
            'customer_id' => Customer::factory()->create()->id,
            'created_by' => $this->user->id,
            'start_date' => '2026-12-01',
            'due_date' => '2026-12-01',
        ]);

        $this->assertMatchesRegularExpression('/^RNT-\d{8}-0002$/', Rental::generateInvoiceNumber());
    }
}
