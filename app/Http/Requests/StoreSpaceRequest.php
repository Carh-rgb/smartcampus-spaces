<?php

namespace App\Http\Requests;

use App\Models\Space;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion del formulario de creacion de un espacio.
 *
 * El metodo authorize() delega en SpacePolicy, de modo que el permiso y
 * las reglas de datos viajan juntos y el controlador queda limpio.
 */
class StoreSpaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Space::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('spaces', 'name')],
            'building' => ['required', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'type' => ['required', Rule::in(['classroom', 'lab', 'auditorium', 'meeting_room'])],
            'status' => ['required', Rule::in(['available', 'maintenance', 'inactive'])],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Mensajes propios para las reglas que al usuario le cuesta interpretar.
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe un espacio registrado con ese nombre.',
        ];
    }
}
