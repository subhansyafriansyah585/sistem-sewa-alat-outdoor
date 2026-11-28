<?php

namespace App\Models;

use App\Enums\RentalStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipment';

    public const CONDITIONS = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
    ];

    protected $fillable = ['name', 'category', 'stock', 'condition', 'daily_rate', 'is_active'];

    protected $casts = [
        'stock' => 'integer',
        'daily_rate' => 'integer',
        'is_active' => 'boolean',
    ];

    public function rentalItems(): HasMany
    {
        return $this->hasMany(RentalItem::class);
    }

    /**
     * Stok yang masih tersedia pada rentang tanggal tertentu.
     * Stok tersedia = stok total - jumlah alat ini pada penyewaan lain yang
     * rentang tanggalnya beririsan dan statusnya masih memakai stok.
     */
    public function availableStock(string $start, string $end, ?int $exceptRentalId = null): int
    {
        $used = $this->rentalItems()
            ->whereHas('rental', function ($q) use ($start, $end, $exceptRentalId) {
                $q->whereIn('status', RentalStatus::occupyingValues())
                    ->whereDate('start_date', '<=', $end)
                    ->whereDate('due_date', '>=', $start);

                if ($exceptRentalId !== null) {
                    $q->where('id', '!=', $exceptRentalId);
                }
            })
            ->sum('quantity');

        return max(0, $this->stock - (int) $used);
    }
}
