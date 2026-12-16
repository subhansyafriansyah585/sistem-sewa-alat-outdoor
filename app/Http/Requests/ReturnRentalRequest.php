<?php

namespace App\Http\Requests;

use App\Services\RentalReturnService;

class ReturnRentalRequest extends RentalConditionsRequest
{
    protected function conditionOptions(): array
    {
        return RentalReturnService::RETURN_CONDITIONS;
    }

    public function rules(): array
    {
        return parent::rules() + [
            'damage_fee' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'damage_fee.integer' => 'Biaya kerusakan/kehilangan harus berupa angka bulat (rupiah).',
            'damage_fee.min' => 'Biaya kerusakan/kehilangan tidak boleh negatif.',
        ];
    }
}
