<?php

namespace App\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'selected_color' => ['nullable', 'string', 'max:30'],
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
