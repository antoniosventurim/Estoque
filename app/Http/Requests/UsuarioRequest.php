<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isAdmin = (bool) $this->user()?->is_admin;

        if ($isAdmin) {
            $this->merge(['is_admin' => $this->boolean('is_admin')]);
        }

        if ($this->has('is_active')) {
            $this->merge(['is_active' => $this->boolean('is_active')]);
        }

        // Apenas administradores podem atribuir o perfil Administrador.
        $roles = $this->input('roles', []);
        if (is_array($roles)) {
            $this->merge([
                'roles' => $isAdmin
                    ? array_values($roles)
                    : array_values(array_filter($roles, fn ($role) => $role !== 'Administrador')),
            ]);
        }
    }

    public function rules(): array
    {
        $passwordRules = $this->isUpdating()
            ? ['nullable', 'confirmed', 'min:8']
            : ['required', 'confirmed', 'min:8'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$this->route('user')?->id],
            'password' => $passwordRules,
            'is_admin' => ['nullable', 'boolean'],
            'is_active' => [
                'sometimes',
                'boolean',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === false && $this->route('user')?->id === auth()->id()) {
                        $fail('Você não pode desativar o próprio usuário.');
                    }
                },
            ],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'employee_id' => [
                'nullable',
                'integer',
                'exists:employees,id',
                Rule::unique('users', 'employee_id')->ignore($this->route('user')?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_id.unique' => 'Este funcionário já está vinculado a outro usuário.',
            'employee_id.exists' => 'O funcionário selecionado não existe.',
        ];
    }

    public function validated($key = null, $default = null): array
    {
        $data = parent::validated($key, $default);

        if (! $this->user()?->is_admin) {
            unset($data['is_admin']);
        }

        if ($this->isUpdating() && empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }

    private function isUpdating(): bool
    {
        return $this->route('user') !== null;
    }
}
