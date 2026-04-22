<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class OverrideProductRequest extends FormRequest
{
    /** 開放所有已驗證使用者操作（後續加 Admin 權限檢查） */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_active'     => ['sometimes', 'boolean'],
            'override_note' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'override_note.required' => '覆蓋說明為必填',
            'override_note.max'      => '覆蓋說明不得超過 500 字',
        ];
    }
}
