<?php

namespace App\Http\Requests;

use App\Models\Equipment;

class PickupRentalRequest extends RentalConditionsRequest
{
    protected function conditionOptions(): array
    {
        return Equipment::CONDITIONS;
    }
}
