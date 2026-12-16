<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware peran di routes
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'type' => ['required', Rule::in(array_keys(config('rental.payment_types')))],
            'method' => ['required', Rule::in(array_keys(config('rental.payment_methods')))],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->has('amount')) {
                return;
            }

            $rental = $this->route('rental');
            $remaining = max(0, $rental->total_price - $rental->paidTotal());

            if ($remaining <= 0) {
                $v->errors()->add('amount', 'Tagihan sudah lunas, tidak ada pembayaran yang perlu dicatat.');
            } elseif ((int) $this->input('amount') > $remaining) {
                $v->errors()->add(
                    'amount',
                    'Jumlah pembayaran melebihi sisa tagihan (Rp '.number_format($remaining, 0, ',', '.').').'
                );
            }
        });
    }

    public function attributes(): array
    {
        return ['amount' => 'jumlah pembayaran', 'type' => 'jenis pembayaran', 'method' => 'metode pembayaran'];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Jumlah pembayaran wajib diisi.',
            'amount.integer' => 'Jumlah pembayaran harus berupa angka bulat (rupiah).',
            'amount.min' => 'Jumlah pembayaran harus lebih dari 0.',
            'type.required' => 'Jenis pembayaran wajib dipilih.',
            'type.in' => 'Jenis pembayaran tidak valid.',
            'method.required' => 'Metode pembayaran wajib dipilih.',
            'method.in' => 'Metode pembayaran tidak valid.',
        ];
    }
}
