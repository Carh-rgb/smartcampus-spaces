<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion de la gestion de un incidente por parte del administrador:
 * asignar un responsable o registrar la solucion aplicada.
 *
 * Las dos acciones comparten permiso (IncidentPolicy@manage) y se
 * distinguen por la ruta, de modo que cada una exige solo su campo.
 */
class ManageIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('incident'));
    }

    public function rules(): array
    {
        if ($this->routeIs('incidents.assign')) {
            return [
                'assigned_to' => ['required', Rule::exists('users', 'id')->where('role', 'admin')],
            ];
        }

        return [
            'solution' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'assigned_to.exists' => 'El responsable debe ser un administrador del sistema.',
            'solution.required' => 'Describe la solucion aplicada antes de cerrar el incidente.',
        ];
    }
}
