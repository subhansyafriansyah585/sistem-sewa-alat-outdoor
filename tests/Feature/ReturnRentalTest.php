<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRentals;
use Tests\TestCase;

class ReturnRentalTest extends TestCase
{
    use CreatesRentals, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['rental.late_fee.driver' => 'percent', 'rental.late_fee.percent' => 10]);
    }

    public function test_pengembalian_tepat_waktu_mencatat_kondisi_dan_status(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->subDay()->toDateString(), now()->toDateString(), RentalStatus::Disewa);
        $item = $rental->items->first();

        $this->actingAs($user)
            ->post(route('rentals.return', $rental), ['conditions' => [$item->id => 'baik']])
            ->assertSessionHasNoErrors();

        $fresh = $rental->fresh();
        $this->assertSame(RentalStatus::Dikembalikan, $fresh->status);
        $this->assertNotNull($fresh->returned_at);
        $this->assertSame(0, $fresh->extra_fee);
        $this->assertSame('baik', $item->fresh()->condition_in);
        $this->assertDatabaseHas('rental_status_logs', ['rental_id' => $rental->id, 'status' => 'dikembalikan']);
    }

    public function test_biaya_kerusakan_masuk_extra_fee_dan_total_diperbarui(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->toDateString(), now()->toDateString(), RentalStatus::Disewa); // total 100.000
        $item = $rental->items->first();

        $this->actingAs($user)->post(route('rentals.return', $rental), [
            'conditions' => [$item->id => 'rusak_berat'],
            'damage_fee' => 50000,
        ])->assertSessionHasNoErrors();

        $fresh = $rental->fresh();
        $this->assertSame(50000, $fresh->extra_fee);
        $this->assertSame(150000, $fresh->total_price);
        $this->assertSame('rusak_berat', $item->fresh()->condition_in);
    }

    public function test_alat_hilang_dapat_dicatat(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->toDateString(), now()->toDateString(), RentalStatus::Disewa);
        $item = $rental->items->first();

        $this->actingAs($user)->post(route('rentals.return', $rental), [
            'conditions' => [$item->id => 'hilang'],
            'damage_fee' => 300000,
        ])->assertSessionHasNoErrors();

        $this->assertSame('hilang', $item->fresh()->condition_in);
        $this->assertSame(400000, $rental->fresh()->total_price);
    }

    public function test_denda_terlambat_dihitung_otomatis_dan_ditambahkan_ke_extra_fee(): void
    {
        $user = $this->pegawai();
        // 4 hari lalu s/d 3 hari lalu = 2 hari sewa (200.000); terlambat 3 hari
        $rental = $this->makeRental($user, now()->subDays(4)->toDateString(), now()->subDays(3)->toDateString(), RentalStatus::Terlambat);
        $item = $rental->items->first();

        $this->actingAs($user)
            ->post(route('rentals.return', $rental), ['conditions' => [$item->id => 'baik']])
            ->assertSessionHasNoErrors();

        $fresh = $rental->fresh();
        $this->assertSame(30000, $fresh->extra_fee);   // 10% x 100.000 x 3 hari
        $this->assertSame(230000, $fresh->total_price); // 200.000 + 30.000
    }

    public function test_penyewaan_disewa_yang_lewat_jatuh_tempo_tetap_didenda_sebelum_command_berjalan(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->subDays(2)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Disewa);
        $item = $rental->items->first();

        $this->actingAs($user)->post(route('rentals.return', $rental), ['conditions' => [$item->id => 'baik']]);

        $this->assertSame(10000, $rental->fresh()->extra_fee); // 1 hari terlambat
    }

    public function test_denda_dan_biaya_kerusakan_dijumlahkan(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->subDays(2)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Disewa);
        $item = $rental->items->first();

        $this->actingAs($user)->post(route('rentals.return', $rental), [
            'conditions' => [$item->id => 'rusak_ringan'],
            'damage_fee' => 20000,
        ]);

        $this->assertSame(30000, $rental->fresh()->extra_fee); // 10.000 denda + 20.000 kerusakan
    }

    public function test_status_pembayaran_diperbarui_setelah_total_bertambah(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->toDateString(), now()->toDateString(), RentalStatus::Disewa);
        $item = $rental->items->first();

        Payment::create(['rental_id' => $rental->id, 'received_by' => $user->id, 'amount' => 100000, 'type' => 'pelunasan', 'paid_at' => now()]);
        $rental->refreshPaymentStatus();
        $this->assertSame(PaymentStatus::Lunas, $rental->fresh()->payment_status);

        $this->actingAs($user)->post(route('rentals.return', $rental), [
            'conditions' => [$item->id => 'rusak_ringan'],
            'damage_fee' => 30000,
        ]);

        $this->assertSame(PaymentStatus::Sebagian, $rental->fresh()->payment_status);
    }

    public function test_alat_tidak_bisa_dikembalikan_sebelum_diambil(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->toDateString(), now()->toDateString(), RentalStatus::Dipesan);

        $this->actingAs($user)
            ->post(route('rentals.return', $rental), ['conditions' => $this->conditionsFor($rental)])
            ->assertSessionHasErrors('rental');

        $this->assertSame(RentalStatus::Dipesan, $rental->fresh()->status);
        $this->assertDatabaseCount('rental_status_logs', 0);
    }

    public function test_penyewaan_yang_sudah_dikembalikan_tidak_bisa_dikembalikan_lagi(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->toDateString(), now()->toDateString(), RentalStatus::Disewa);
        $conditions = $this->conditionsFor($rental);

        $this->actingAs($user)->post(route('rentals.return', $rental), ['conditions' => $conditions]);
        $this->actingAs($user)
            ->post(route('rentals.return', $rental), ['conditions' => $conditions, 'damage_fee' => 99999])
            ->assertSessionHasErrors('rental');

        $this->assertSame(0, $rental->fresh()->extra_fee);
        $this->assertDatabaseCount('rental_status_logs', 1);
    }

    public function test_kondisi_tidak_valid_atau_tidak_lengkap_ditolak(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->toDateString(), now()->toDateString(), RentalStatus::Disewa);
        $item = $rental->items->first();

        $this->actingAs($user)
            ->post(route('rentals.return', $rental), ['conditions' => [$item->id => 'hancur']])
            ->assertSessionHasErrors('conditions.'.$item->id);

        $this->actingAs($user)
            ->post(route('rentals.return', $rental), [])
            ->assertSessionHasErrors('conditions');

        $this->assertSame(RentalStatus::Disewa, $rental->fresh()->status);
    }

    public function test_biaya_kerusakan_negatif_ditolak(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->toDateString(), now()->toDateString(), RentalStatus::Disewa);

        $this->actingAs($user)
            ->post(route('rentals.return', $rental), ['conditions' => $this->conditionsFor($rental), 'damage_fee' => -1])
            ->assertSessionHasErrors('damage_fee');
    }

    public function test_pelanggan_tidak_boleh_mengembalikan_alat(): void
    {
        $rental = $this->makeRental($this->pegawai(), now()->toDateString(), now()->toDateString(), RentalStatus::Disewa);
        $pelanggan = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($pelanggan)
            ->post(route('rentals.return', $rental), ['conditions' => $this->conditionsFor($rental)])
            ->assertForbidden();
    }
}
