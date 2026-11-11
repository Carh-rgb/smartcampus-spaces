<?php

namespace App\Policies;

use App\Models\Resource;
use App\Models\User;

/**
 * Permisos sobre el catalogo de recursos tecnologicos.
 */
class ResourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Resource $resource): bool
    {
        return $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Resource $resource): bool
    {
        return $user->isAdmin();
    }

    /**
     * Un recurso asignado a algun espacio no se elimina del catalogo.
     */
    public function delete(User $user, Resource $resource): bool
    {
        return $user->isAdmin() && $resource->spaces()->doesntExist();
    }
}
