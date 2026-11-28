<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipmentRequest;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $equipment = Equipment::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->string('q');
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('category', 'like', "%{$term}%"));
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('equipment.index', compact('equipment'));
    }

    public function create(): View
    {
        return view('equipment.create', ['equipment' => new Equipment(['is_active' => true, 'condition' => 'baik'])]);
    }

    public function store(EquipmentRequest $request): RedirectResponse
    {
        Equipment::create($request->validated());

        return redirect()->route('equipment.index')->with('status', 'Alat berhasil ditambahkan.');
    }

    public function edit(Equipment $equipment): View
    {
        return view('equipment.edit', compact('equipment'));
    }

    public function update(EquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        $equipment->update($request->validated());

        return redirect()->route('equipment.index')->with('status', 'Data alat berhasil diperbarui.');
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        if ($equipment->rentalItems()->exists()) {
            return back()->withErrors(['delete' => 'Alat sudah pernah disewa, nonaktifkan saja (jangan dihapus).']);
        }

        $equipment->delete();

        return redirect()->route('equipment.index')->with('status', 'Alat berhasil dihapus.');
    }
}
