<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Rules\NoOverlappingReservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validacion de una nueva solicitud de reserva.
 *
 * Ademas de las reglas de cada campo, aplica la regla de negocio del
 * proyecto: el espacio no puede tener otra reserva activa en esa franja.
 */
class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Reservation::class);
    }

    public function rules(): array
    {
        return [
            'space_id' => ['required', Rule::exists('spaces', 'id')->where('status', 'available')],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i', new NoOverlappingReservation],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'purpose' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'space_id.exists' => 'El espacio seleccionado no esta disponible para reservar.',
            'date.after_or_equal' => 'No se pueden registrar reservas en fechas pasadas.',
            'end_time.after' => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }
}
