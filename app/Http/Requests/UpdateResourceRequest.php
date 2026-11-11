<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion de la edicion de un recurso del catalogo.
 */
class UpdateResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('resource'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('resources', 'name')->ignore($this->route('resource'))],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['operational', 'maintenance', 'out_of_service'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe otro recurso con ese nombre.',
        ];
    }
}
