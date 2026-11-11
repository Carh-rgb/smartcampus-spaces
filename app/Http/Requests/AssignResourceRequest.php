<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validacion de la asignacion de un recurso a un espacio, es decir, de
 * la fila que se escribe en la tabla pivote resource_space.
 */
class AssignResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageResources', $this->route('space'));
    }

    public function rules(): array
    {
        return [
            'resource_id' => ['required', 'exists:resources,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.min' => 'La cantidad debe ser al menos 1.',
        ];
    }
}
