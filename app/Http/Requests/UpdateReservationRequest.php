<?php

namespace App\Http\Requests;

use App\Rules\NoOverlappingReservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion de la edicion de una solicitud. Solo procede mientras la
 * reserva siga pendiente, lo cual resuelve ReservationPolicy@update.
 */
class UpdateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('reservation'));
    }

    public function rules(): array
    {
        return [
            'space_id' => ['required', Rule::exists('spaces', 'id')->where('status', 'available')],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i', new NoOverlappingReservation($this->route('reservation')->id)],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'purpose' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'space_id.exists' => 'El espacio seleccionado no esta disponible para reservar.',
            'end_time.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }
}
