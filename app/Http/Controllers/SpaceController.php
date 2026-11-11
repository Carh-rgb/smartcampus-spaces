<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpaceRequest;
use App\Http\Requests\UpdateSpaceRequest;
use App\Models\Resource;
use App\Models\Space;
use Illuminate\Http\Request;

/**
 * Gestion de los espacios fisicos del campus (aulas, laboratorios,
 * auditorios y salas de reunion). Controlador de tipo Resource: sus
 * siete metodos corresponden a las siete rutas de Route::resource.
 *
 * Los permisos los resuelve SpacePolicy: cada accion llama a
 * $this->authorize(...) con su regla, y las acciones que reciben datos
 * delegan tanto el permiso como la validacion en su Form Request.
 */
class SpaceController extends Controller
{
    /**
     * GET /spaces - Listado de espacios con sus recursos asignados.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Space::class);

        $spaces = Space::query()
            ->with('resources')
            ->when($request->filled('building'), fn ($query) => $query->where('building', $request->building))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->orderBy('building')
            ->orderBy('name')
            ->get();

        $buildings = Space::query()->distinct()->orderBy('building')->pluck('building');

        return view('spaces.index', compact('spaces', 'buildings'));
    }

    /**
     * GET /spaces/create - Formulario de creacion.
     */
    public function create()
    {
        $this->authorize('create', Space::class);

        return view('spaces.create', ['space' => new Space]);
    }

    /**
     * POST /spaces - Guarda un espacio nuevo.
     */
    public function store(StoreSpaceRequest $request)
    {
        $space = Space::create($request->validated());

        return redirect()
            ->route('spaces.show', $space)
            ->with('success', "Espacio \"{$space->name}\" creado correctamente.");
    }

    /**
     * GET /spaces/{space} - Ficha del espacio: recursos y proximas reservas.
     */
    public function show(Space $space)
    {
        $this->authorize('view', $space);

        $space->load([
            'resources',
            'reservations' => fn ($query) => $query->with('user')->orderBy('date')->orderBy('start_time'),
        ]);

        // Recursos que todavia no estan asignados a este espacio.
        $availableResources = Resource::query()
            ->whereNotIn('id', $space->resources->pluck('id'))
            ->orderBy('name')
            ->get();

        return view('spaces.show', compact('space', 'availableResources'));
    }

    /**
     * GET /spaces/{space}/edit - Formulario de edicion.
     */
    public function edit(Space $space)
    {
        $this->authorize('update', $space);

        return view('spaces.edit', compact('space'));
    }

    /**
     * PUT/PATCH /spaces/{space} - Actualiza el espacio.
     */
    public function update(UpdateSpaceRequest $request, Space $space)
    {
        $space->update($request->validated());

        return redirect()
            ->route('spaces.show', $space)
            ->with('success', 'Espacio actualizado correctamente.');
    }

    /**
     * DELETE /spaces/{space} - Borrado logico.
     *
     * SpacePolicy@delete ya impide eliminar un espacio con reservas
     * activas, por eso aqui no hace falta volver a comprobarlo.
     */
    public function destroy(Space $space)
    {
        $this->authorize('delete', $space);

        $nombre = $space->name;

        $space->delete();

        return redirect()
            ->route('spaces.index')
            ->with('success', "Espacio \"{$nombre}\" eliminado.");
    }
}
