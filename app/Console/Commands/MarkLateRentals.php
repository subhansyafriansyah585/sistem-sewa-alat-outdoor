<?php

namespace App\Console\Commands;

use App\Enums\RentalStatus;
use App\Models\Rental;
use App\Models\User;
use DomainException;
use Illuminate\Console\Command;

class MarkLateRentals extends Command
{
    protected $signature = 'rentals:mark-late {--user= : ID pengguna yang dicatat sebagai pengubah status (default: pemilik pertama)}';

    protected $description = 'Ubah penyewaan berstatus disewa yang lewat jatuh tempo menjadi terlambat';

    public function handle(): int
    {
        $user = $this->option('user')
            ? User::find($this->option('user'))
            : (User::where('role', 'pemilik')->orderBy('id')->first() ?? User::orderBy('id')->first());

        if (! $user) {
            $this->error('Tidak ada pengguna untuk dicatat sebagai pengubah status.');

            return self::FAILURE;
        }

        $count = 0;

        Rental::where('status', RentalStatus::Disewa->value)
            ->whereDate('due_date', '<', today()->toDateString())
            ->eachById(function (Rental $rental) use ($user, &$count) {
                try {
                    $rental->transitionTo(RentalStatus::Terlambat, $user->id);
                    $count++;
                } catch (DomainException) {
                    // status sudah berubah, lewati
                }
            });

        $this->info("{$count} penyewaan ditandai terlambat.");

        return self::SUCCESS;
    }
}
