<?php

namespace App\Http\Requests;

use App\Models\PurchaseRequest;
use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequestDeliverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'received' => ['nullable', 'array'],
            'received.*' => ['nullable', 'integer', 'min:0'],
            'expiration_dates' => ['nullable', 'array'],
            'expiration_dates.*' => ['nullable', 'date'],
        ];

        /** @var PurchaseRequest|null $purchaseRequest */
        $purchaseRequest = $this->route('purchaseRequest');

        if ($purchaseRequest) {
            $receivedInput = $this->input('received');

            foreach ($purchaseRequest->items()->with('product.category')->get() as $item) {
                if (! $item->product?->category?->requires_expiration) {
                    continue;
                }

                if ($item->missing_quantity <= 0) {
                    continue;
                }

                $qty = is_array($receivedInput)
                    ? (int) ($receivedInput[$item->id] ?? 0)
                    : $item->missing_quantity;

                if ($qty <= 0) {
                    continue;
                }

                $rules["expiration_dates.{$item->id}"] = ['required', 'date'];
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'expiration_dates.*' => 'data de validade',
        ];
    }

    public function messages(): array
    {
        return [
            'expiration_dates.*.required' => 'A data de validade é obrigatória para itens da categoria que exige validade.',
            'expiration_dates.*.date' => 'Informe uma data de validade válida.',
        ];
    }
}
