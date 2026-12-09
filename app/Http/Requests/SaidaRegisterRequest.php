<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaidaRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        // Não administradores sempre registram a saída com o próprio funcionário vinculado.
        if ($user !== null && ! $user->is_admin) {
            $this->merge(['employee_id' => $user->employee_id]);
        }
    }

    public function rules(): array
    {
        return [
            'barcode' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'cost_center_id' => ['required', 'exists:cost_centers,id'],
            'employee_id' => ['required', 'exists:employees,id'],
        ];
    }

    public function messages(): array
    {
        $user = $this->user();

        if ($user !== null && ! $user->is_admin && $user->employee_id === null) {
            return [
                'employee_id.required' => 'Seu usuário não está vinculado a um funcionário. Fale com o administrador para registrar saídas.',
            ];
        }

        return [];
    }
}
