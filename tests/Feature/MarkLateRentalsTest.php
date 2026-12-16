<?php

namespace Tests\Feature;

use App\Enums\RentalStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRentals;
use Tests\TestCase;

class MarkLateRentalsTest extends TestCase
{
    use CreatesRentals, RefreshDatabase;

    public function test_penyewaan_disewa_yang_lewat_jatuh_tempo_menjadi_terlambat(): void
    {
        $user = $this->pegawai();
        $late = $this->makeRental($user, now()->subDays(5)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Disewa);

        $this->artisan('rentals:mark-late')
            ->expectsOutput('1 penyewaan ditandai terlambat.')
            ->assertSuccessful();

        $this->assertSame(RentalStatus::Terlambat, $late->fresh()->status);
        $this->assertDatabaseHas('rental_status_logs', ['rental_id' => $late->id, 'status' => 'terlambat']);
    }

    public function test_penyewaan_yang_belum_jatuh_tempo_tidak_berubah(): void
    {
        $user = $this->pegawai();
        $today = $this->makeRental($user, now()->subDay()->toDateString(), now()->toDateString(), RentalStatus::Disewa);
        $future = $this->makeRental($user, now()->toDateString(), now()->addDays(3)->toDateString(), RentalStatus::Disewa);

        $this->artisan('rentals:mark-late')->assertSuccessful();

        $this->assertSame(RentalStatus::Disewa, $today->fresh()->status);
        $this->assertSame(RentalStatus::Disewa, $future->fresh()->status);
    }

    public function test_status_lain_tidak_disentuh(): void
    {
        $user = $this->pegawai();
        $dipesan = $this->makeRental($user, now()->subDays(5)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Dipesan);
        $selesai = $this->makeRental($user, now()->subDays(5)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Dikembalikan);

        $this->artisan('rentals:mark-late')->assertSuccessful();

        $this->assertSame(RentalStatus::Dipesan, $dipesan->fresh()->status);
        $this->assertSame(RentalStatus::Dikembalikan, $selesai->fresh()->status);
        $this->assertDatabaseCount('rental_status_logs', 0);
    }

    public function test_command_aman_dijalankan_berulang(): void
    {
        $user = $this->pegawai();
        $late = $this->makeRental($user, now()->subDays(5)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Disewa);

        $this->artisan('rentals:mark-late')->assertSuccessful();
        $this->artisan('rentals:mark-late')->expectsOutput('0 penyewaan ditandai terlambat.')->assertSuccessful();

        $this->assertSame(RentalStatus::Terlambat, $late->fresh()->status);
        $this->assertCount(1, $late->fresh()->statusLogs);
    }

    public function test_semua_penyewaan_terlambat_diproses_sekaligus(): void
    {
        $user = $this->pegawai();
        $rentals = collect(range(1, 5))->map(fn () => $this->makeRental(
            $user, now()->subDays(5)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Disewa
        ));

        $this->artisan('rentals:mark-late')->expectsOutput('5 penyewaan ditandai terlambat.')->assertSuccessful();

        $rentals->each(fn ($r) => $this->assertSame(RentalStatus::Terlambat, $r->fresh()->status));
    }

    public function test_pengubah_status_default_adalah_pemilik(): void
    {
        $pegawai = $this->pegawai();
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        $late = $this->makeRental($pegawai, now()->subDays(5)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Disewa);

        $this->artisan('rentals:mark-late')->assertSuccessful();

        $this->assertDatabaseHas('rental_status_logs', ['rental_id' => $late->id, 'changed_by' => $pemilik->id]);
    }

    public function test_opsi_user_menentukan_pengubah_status(): void
    {
        $pegawai = $this->pegawai();
        $late = $this->makeRental($pegawai, now()->subDays(5)->toDateString(), now()->subDay()->toDateString(), RentalStatus::Disewa);

        $this->artisan('rentals:mark-late', ['--user' => $pegawai->id])->assertSuccessful();

        $this->assertDatabaseHas('rental_status_logs', ['rental_id' => $late->id, 'changed_by' => $pegawai->id]);
    }

    public function test_gagal_bila_tidak_ada_pengguna(): void
    {
        $this->artisan('rentals:mark-late')->assertFailed();
    }

    public function test_perintah_terdaftar_di_jadwal(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();

        $terdaftar = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->contains(fn ($event) => str_contains($event->command, 'rentals:mark-late'));

        $this->assertTrue($terdaftar);
    }
}
