<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validacion del alta de una cuenta desde el panel de administracion.
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(['admin', 'teacher', 'student'])],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Las casillas no marcadas no se envian: sin esto, is_active llegaria
     * nula y la regla boolean fallaria.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Ya existe una cuenta registrada con ese correo.',
            'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
        ];
    }
}
