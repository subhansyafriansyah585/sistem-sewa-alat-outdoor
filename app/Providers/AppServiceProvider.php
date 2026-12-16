<?php

namespace App\Providers;

use App\Contracts\LateFeeCalculator;
use App\Services\FlatLateFee;
use App\Services\PercentLateFee;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Aturan denda dipilih lewat config/rental.php (RENTAL_LATE_FEE di .env).
        $this->app->bind(LateFeeCalculator::class, function () {
            return match (config('rental.late_fee.driver')) {
                'flat' => new FlatLateFee((int) config('rental.late_fee.flat_per_day')),
                default => new PercentLateFee((int) config('rental.late_fee.percent')),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
