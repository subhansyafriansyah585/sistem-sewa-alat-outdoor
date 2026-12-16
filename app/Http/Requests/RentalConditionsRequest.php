<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Dasar untuk form yang mencatat kondisi tiap item penyewaan
 * (pengambilan dan pengembalian). Turunan menentukan pilihan kondisinya.
 */
abstract class RentalConditionsRequest extends FormRequest
{
    /** @return array<string, string> kode kondisi => label */
    abstract protected function conditionOptions(): array;

    public function authorize(): bool
    {
        return true; // akses dijaga middleware peran di routes
    }

    public function rules(): array
    {
        return [
            'conditions' => ['nullable', 'array'],
            'conditions.*' => ['required', Rule::in(array_keys($this->conditionOptions()))],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->has('conditions') || $v->errors()->has('conditions.*')) {
                return;
            }

            $expected = $this->route('rental')->items()->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
            $given = collect(array_keys($this->input('conditions', [])))->map(fn ($id) => (string) $id)->sort()->values()->all();

            if ($expected !== $given) {
                $v->errors()->add('conditions', 'Kondisi semua alat pada penyewaan ini wajib diisi.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'conditions.array' => 'Format kondisi alat tidak valid.',
            'conditions.*.required' => 'Kondisi alat wajib diisi.',
            'conditions.*.in' => 'Kondisi alat tidak valid.',
        ];
    }
}
