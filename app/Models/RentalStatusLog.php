<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalStatusLog extends Model
{
    protected $fillable = ['rental_id', 'status', 'changed_by'];

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
