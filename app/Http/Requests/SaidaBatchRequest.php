<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaidaBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('items', '[]');
        $items = is_string($raw) ? json_decode($raw, true) : $raw;

        if (is_array($items)) {
            $this->merge(['items' => $items]);
        }

        $user = $this->user();

        // Não administradores sempre registram a saída com o próprio funcionário vinculado.
        if ($user !== null && ! $user->is_admin) {
            $this->merge(['employee_id' => $user->employee_id]);
        }
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.barcode' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'cost_center_id' => ['required', 'exists:cost_centers,id'],
            'employee_id' => ['required', 'exists:employees,id'],
        ];
    }

    public function messages(): array
    {
        $messages = [
            'items.required' => 'Adicione pelo menos um item à lista.',
            'items.min' => 'Adicione pelo menos um item à lista.',
        ];

        $user = $this->user();

        if ($user !== null && ! $user->is_admin && $user->employee_id === null) {
            $messages['employee_id.required'] = 'Seu usuário não está vinculado a um funcionário. Fale com o administrador para registrar saídas.';
        }

        return $messages;
    }
}
