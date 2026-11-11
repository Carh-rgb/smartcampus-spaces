<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validacion de la decision del administrador sobre una reserva.
 *
 * Al aprobar, la observacion es opcional; al rechazar es obligatoria,
 * para que el solicitante sepa por que se le nego el espacio.
 */
class ReviewReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('reservation'));
    }

    public function rules(): array
    {
        $obligatoria = $this->routeIs('reservations.reject');

        return [
            'review_notes' => [$obligatoria ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'review_notes.required' => 'Debes indicar el motivo del rechazo.',
        ];
    }
}
