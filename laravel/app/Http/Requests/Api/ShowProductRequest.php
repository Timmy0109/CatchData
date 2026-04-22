<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ShowProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'go_date'     => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'go_date_end' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:go_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'go_date.date_format'        => '出發日期格式必須為 YYYY-MM-DD',
            'go_date_end.date_format'    => '結束日期格式必須為 YYYY-MM-DD',
            'go_date_end.after_or_equal' => '結束日期不可早於起始日期',
        ];
    }
}
