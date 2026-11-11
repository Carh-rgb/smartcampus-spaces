<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion de la correccion de un reporte de incidente.
 */
class UpdateIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('incident'));
    }

    public function rules(): array
    {
        $user = $this->user();

        return [
            'reservation_id' => [
                'required',
                Rule::exists('reservations', 'id')
                    ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id)),
            ],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
        ];
    }

    public function messages(): array
    {
        return [
            'reservation_id.exists' => 'Solo puedes reportar novedades sobre tus propias reservas.',
        ];
    }
}
