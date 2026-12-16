<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReturnRentalRequest;
use App\Models\Rental;
use App\Services\RentalReturnService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class RentalReturnController extends Controller
{
    public function __invoke(ReturnRentalRequest $request, Rental $rental, RentalReturnService $service): RedirectResponse
    {
        try {
            $lateFee = $service->process(
                $rental,
                $request->input('conditions', []),
                $request->integer('damage_fee'),
                $request->user()->id,
            );
        } catch (DomainException $e) {
            return back()->withErrors(['rental' => $e->getMessage()]);
        }

        $message = 'Alat berhasil dikembalikan.';
        if ($lateFee > 0) {
            $message .= ' Denda keterlambatan Rp '.number_format($lateFee, 0, ',', '.').' ditambahkan ke biaya tambahan.';
        }

        return back()->with('status', $message);
    }
}
