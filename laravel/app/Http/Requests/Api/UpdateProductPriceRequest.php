<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price'           => ['sometimes', 'integer', 'min:1'],
            'seats_available' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'price.integer'           => '價格必須為整數',
            'price.min'               => '價格不得小於 1',
            'seats_available.integer' => '座位數必須為整數',
            'seats_available.min'     => '座位數不得為負數',
        ];
    }
}
