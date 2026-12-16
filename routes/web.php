<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RentalPickupController;
use App\Http\Controllers\RentalReturnController;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', EnsureUserHasRole::class.':pemilik,pegawai'])->group(function () {
    Route::resource('equipment', EquipmentController::class)->except('show');
    Route::resource('customers', CustomerController::class)->except('show');
});

// === Modul B: pembayaran, pengambilan, pengembalian ===
Route::middleware(['auth', EnsureUserHasRole::class.':pemilik,pegawai'])->group(function () {
    Route::post('rentals/{rental}/payments', [PaymentController::class, 'store'])->name('rentals.payments.store');
    Route::post('rentals/{rental}/pickup', RentalPickupController::class)->name('rentals.pickup');
    Route::post('rentals/{rental}/return', RentalReturnController::class)->name('rentals.return');
});

require __DIR__.'/auth.php';