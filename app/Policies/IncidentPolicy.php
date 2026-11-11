<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\User;

/**
 * Permisos sobre los incidentes reportados.
 *
 * Quien reporta puede corregir su reporte mientras no este resuelto;
 * la gestion (asignar responsable y cerrar) es del administrador.
 */
class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Incident $incident): bool
    {
        return $user->isAdmin() || $incident->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function update(User $user, Incident $incident): bool
    {
        return $incident->status !== 'resolved'
            && ($user->isAdmin() || $incident->user_id === $user->id);
    }

    public function delete(User $user, Incident $incident): bool
    {
        return $user->isAdmin() || $incident->user_id === $user->id;
    }

    /**
     * Asignar responsable y registrar la solucion.
     */
    public function manage(User $user, Incident $incident): bool
    {
        return $user->isAdmin() && $incident->status !== 'resolved';
    }
}
