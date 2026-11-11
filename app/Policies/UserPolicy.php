<?php

namespace App\Policies;

use App\Models\User;

/**
 * Permisos sobre la gestion de cuentas y roles.
 * Solo el administrador del sistema administra usuarios.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin() || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * Nadie elimina su propia cuenta desde el panel de administracion,
     * para no dejar el sistema sin administrador por accidente.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->id !== $model->id;
    }

    /**
     * Activar o desactivar una cuenta, en lugar de eliminarla.
     */
    public function toggleActive(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->id !== $model->id;
    }
}
