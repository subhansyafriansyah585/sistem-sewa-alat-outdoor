<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Rental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function store(StorePaymentRequest $request, Rental $rental): RedirectResponse
    {
        DB::transaction(function () use ($request, $rental) {
            $rental->payments()->create([
                'received_by' => $request->user()->id,
                'amount' => $request->integer('amount'),
                'type' => $request->input('type'),
                'method' => $request->input('method'),
                'paid_at' => now(),
            ]);

            $rental->refreshPaymentStatus();
        });

        return back()->with('status', 'Pembayaran berhasil dicatat. Status pembayaran: '.$rental->payment_status->label().'.');
    }
}
