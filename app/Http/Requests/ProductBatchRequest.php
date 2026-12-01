<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
            'expiration_date' => ['required', 'date'],
        ];
    }

    public function attributes(): array
    {
        return [
            'quantity' => 'quantidade',
            'expiration_date' => 'data de validade',
        ];
    }
}
