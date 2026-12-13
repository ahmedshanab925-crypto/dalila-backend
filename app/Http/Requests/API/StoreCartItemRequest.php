<?php

namespace App\Http\Requests\API;

use Illuminate\Foundation\Http\FormRequest;

class StoreCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'selected_color' => ['nullable', 'string', 'max:30'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ];
    }
}
