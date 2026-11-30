<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExecuteCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:10000']];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Введите PHP-код.',
            'code.string' => 'Код должен быть текстом.',
            'code.max' => 'Код не должен превышать 10 000 символов.',
        ];
    }
}
