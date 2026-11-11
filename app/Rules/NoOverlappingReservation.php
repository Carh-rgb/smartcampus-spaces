<?php

namespace App\Rules;

use App\Models\Reservation;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Impide que dos reservas activas se crucen en el mismo espacio.
 *
 * Es la regla de negocio que origina el proyecto, por eso vive en su
 * propia clase y no dentro de un controlador: la usan tanto la creacion
 * como la edicion de una reserva.
 *
 * Ignora las reservas rechazadas y canceladas, que si deben liberar la
 * franja horaria, y se apoya en el indice (space_id, date, start_time)
 * creado en la migracion.
 */
class NoOverlappingReservation implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    protected array $data = [];

    /**
     * @param  int|null  $ignoreId  Reserva que se esta editando, para no compararla consigo misma.
     */
    public function __construct(protected ?int $ignoreId = null) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $spaceId = $this->data['space_id'] ?? null;
        $date = $this->data['date'] ?? null;
        $endTime = $this->data['end_time'] ?? null;

        // Si falta algun dato, su propia regla ya reporta el error.
        if (! $spaceId || ! $date || ! $endTime) {
            return;
        }

        $existe = Reservation::query()
            ->where('space_id', $spaceId)
            ->whereDate('date', $date)
            ->whereIn('status', ['pending', 'approved'])
            ->when($this->ignoreId, fn ($query) => $query->whereKeyNot($this->ignoreId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $value)
            ->exists();

        if ($existe) {
            $fail('El espacio ya tiene una reserva activa que se cruza con ese horario.');
        }
    }
}
