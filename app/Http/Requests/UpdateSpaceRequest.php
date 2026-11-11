<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion del formulario de edicion de un espacio. Las reglas son las
 * mismas que al crear, salvo la de nombre unico, que debe ignorar el
 * propio registro que se esta editando.
 */
class UpdateSpaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('space'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('spaces', 'name')->ignore($this->route('space'))],
            'building' => ['required', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'type' => ['required', Rule::in(['classroom', 'lab', 'auditorium', 'meeting_room'])],
            'status' => ['required', Rule::in(['available', 'maintenance', 'inactive'])],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe otro espacio registrado con ese nombre.',
        ];
    }
}
