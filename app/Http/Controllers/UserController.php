<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Gestion de cuentas y roles. Solo accesible para el administrador:
 * la ruta esta protegida por el middleware role:admin y, ademas, cada
 * accion pasa por UserPolicy.
 *
 * Una cuenta con historial no se elimina, se desactiva: asi se conservan
 * sus reservas e incidentes sin que pueda volver a entrar al sistema.
 */
class UserController extends Controller
{
    /**
     * GET /users - Listado de cuentas con su rol y su actividad.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->withCount(['reservations', 'incidents'])
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->role))
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    /**
     * GET /users/create - Formulario de alta.
     */
    public function create()
    {
        $this->authorize('create', User::class);

        return view('users.create', ['user' => new User(['role' => 'student', 'is_active' => true])]);
    }

    /**
     * POST /users - Crea la cuenta.
     */
    public function store(StoreUserRequest $request)
    {
        // El modelo User castea 'password' como hashed: no hace falta
        // cifrarla aqui, Eloquent lo hace al guardar.
        $user = User::create($request->validated() + ['email_verified_at' => now()]);

        return redirect()
            ->route('users.index')
            ->with('success', "Cuenta de \"{$user->name}\" creada correctamente.");
    }

    /**
     * GET /users/{user}/edit - Formulario de edicion.
     */
    public function edit(User $user)
    {
        $this->authorize('update', $user);

        return view('users.edit', compact('user'));
    }

    /**
     * PUT/PATCH /users/{user} - Actualiza los datos y el rol.
     */
    public function update(UpdateUserRequest $request, User $user)
    {
        $datos = $request->validated();

        // La contrasena solo se cambia si el administrador escribio una.
        if (blank($datos['password'] ?? null)) {
            unset($datos['password']);
        }

        $user->update($datos);

        return redirect()
            ->route('users.index')
            ->with('success', "Cuenta de \"{$user->name}\" actualizada.");
    }

    /**
     * DELETE /users/{user} - Elimina la cuenta si no tiene historial.
     */
    public function destroy(User $user)
    {
        $this->authorize('delete', $user);

        $historial = $user->reservations()->count() + $user->incidents()->count();

        if ($historial > 0) {
            return redirect()
                ->route('users.index')
                ->with('error', "No se puede eliminar a \"{$user->name}\": tiene {$historial} registro(s) asociados. Desactiva la cuenta en su lugar.");
        }

        $nombre = $user->name;

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "Cuenta de \"{$nombre}\" eliminada.");
    }

    /**
     * PATCH /users/{user}/toggle - Activa o desactiva la cuenta.
     */
    public function toggle(User $user)
    {
        $this->authorize('toggleActive', $user);

        $user->update(['is_active' => ! $user->is_active]);

        $estado = $user->is_active ? 'activada' : 'desactivada';

        return back()->with('success', "Cuenta de \"{$user->name}\" {$estado}.");
    }
}
