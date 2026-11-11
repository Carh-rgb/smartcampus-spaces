<?php

namespace App\Policies;

use App\Models\Space;
use App\Models\User;

/**
 * Permisos sobre los espacios del campus. Laravel descubre esta Policy
 * automaticamente por el nombre: modelo Space -> SpacePolicy.
 *
 * Consultar esta disponible para cualquier usuario autenticado; administrar
 * el inventario de espacios es exclusivo del administrador.
 */
class SpacePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Space $space): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Space $space): bool
    {
        return $user->isAdmin();
    }

    /**
     * Un espacio con reservas activas no se elimina: primero hay que
     * resolverlas. La comprobacion vive aqui para que la vista pueda
     * ocultar el boton con @can en vez de mostrarlo y luego fallar.
     */
    public function delete(User $user, Space $space): bool
    {
        return $user->isAdmin()
            && $space->reservations()->whereIn('status', ['pending', 'approved'])->doesntExist();
    }

    /**
     * Asignar o retirar recursos del espacio (tabla pivote resource_space).
     */
    public function manageResources(User $user, Space $space): bool
    {
        return $user->isAdmin();
    }
}
