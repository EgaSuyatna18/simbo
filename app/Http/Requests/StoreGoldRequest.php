<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoldRequest extends FormRequest
{
    /**
     * Akses sudah dijaga middleware EnsureUnlocked.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'price' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'weight' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'unit' => ['required', Rule::in(['gram', 'kilogram', 'ounce'])],
            'merek' => ['required', 'string', 'max:255'],
            'keterangan' => ['required', 'string', 'max:65535'],
            'tanggal_beli' => ['required', 'date'],
        ];
    }
}
