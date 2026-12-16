<?php

namespace App\Http\Controllers;

use App\Enums\RentalStatus;
use App\Http\Requests\PickupRentalRequest;
use App\Models\Rental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class RentalPickupController extends Controller
{
    public function __invoke(PickupRentalRequest $request, Rental $rental): RedirectResponse
    {
        if (! $rental->status->canMoveTo(RentalStatus::Disewa)) {
            return back()->withErrors(['rental' => 'Alat hanya bisa diambil pada penyewaan berstatus Dipesan.']);
        }

        DB::transaction(function () use ($request, $rental) {
            $conditions = $request->input('conditions', []);

            foreach ($rental->items as $item) {
                $item->update(['condition_out' => $conditions[$item->id] ?? null]);
            }

            $rental->markAsRented($request->user()->id);
        });

        return back()->with('status', 'Alat berhasil diambil. Status penyewaan: Disewa.');
    }
}
