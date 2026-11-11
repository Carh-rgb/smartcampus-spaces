<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

/**
 * Permisos sobre las solicitudes de reserva.
 *
 * El solicitante manda sobre lo suyo mientras la reserva siga pendiente;
 * el administrador decide (aprueba o rechaza) y puede intervenir cualquiera.
 */
class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin() || $reservation->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    /**
     * Una solicitud ya revisada no se edita: queda como constancia de
     * lo que el administrador aprobo o rechazo.
     */
    public function update(User $user, Reservation $reservation): bool
    {
        return $reservation->status === 'pending'
            && ($user->isAdmin() || $reservation->user_id === $user->id);
    }

    public function delete(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin() || $reservation->user_id === $user->id;
    }

    /**
     * Aprobar o rechazar: solo el administrador y solo si sigue pendiente.
     */
    public function review(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin() && $reservation->status === 'pending';
    }

    /**
     * Cancelar libera el espacio. Puede hacerlo el solicitante o el
     * administrador, salvo que la reserva ya este rechazada o cancelada.
     */
    public function cancel(User $user, Reservation $reservation): bool
    {
        return in_array($reservation->status, ['pending', 'approved'], true)
            && ($user->isAdmin() || $reservation->user_id === $user->id);
    }
}
