<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Rental;
use App\Models\Payment;
use App\Enums\RentalStatus;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalEquipment = Equipment::where('is_active', true)
            ->sum('stock');

        $activeRentals = Rental::where('status', RentalStatus::Disewa)
            ->count();

        $lateRentals = Rental::where('status', RentalStatus::Terlambat)
            ->orWhere(function ($query) {
                $query->where('status', RentalStatus::Disewa)
                    ->whereDate('due_date', '<', today());
            })
            ->count();

        $monthlyIncome = Payment::whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $role = auth()->user()->role;

        return view('dashboard', compact(
            'totalEquipment',
            'activeRentals',
            'lateRentals',
            'monthlyIncome',
            'role'
        ));
    }
}
