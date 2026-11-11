<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResourceRequest;
use App\Http\Requests\UpdateResourceRequest;
use App\Models\Resource;

/**
 * Catalogo de recursos tecnologicos del campus (video beam, tableros,
 * aires acondicionados, etc.). Controlador de tipo Resource.
 *
 * Permisos en ResourcePolicy; validacion en los Form Requests.
 */
class ResourceController extends Controller
{
    /**
     * GET /resources - Catalogo con el numero de espacios donde esta cada recurso.
     */
    public function index()
    {
        $this->authorize('viewAny', Resource::class);

        $resources = Resource::query()
            ->withCount('spaces')
            ->orderBy('name')
            ->get();

        return view('resources.index', compact('resources'));
    }

    /**
     * GET /resources/create - Formulario de creacion.
     */
    public function create()
    {
        $this->authorize('create', Resource::class);

        return view('resources.create', ['resource' => new Resource]);
    }

    /**
     * POST /resources - Guarda un recurso nuevo.
     */
    public function store(StoreResourceRequest $request)
    {
        $resource = Resource::create($request->validated());

        return redirect()
            ->route('resources.index')
            ->with('success', "Recurso \"{$resource->name}\" agregado al catalogo.");
    }

    /**
     * GET /resources/{resource} - Detalle del recurso y en que espacios esta.
     */
    public function show(Resource $resource)
    {
        $this->authorize('view', $resource);

        $resource->load('spaces');

        return view('resources.show', compact('resource'));
    }

    /**
     * GET /resources/{resource}/edit - Formulario de edicion.
     */
    public function edit(Resource $resource)
    {
        $this->authorize('update', $resource);

        return view('resources.edit', compact('resource'));
    }

    /**
     * PUT/PATCH /resources/{resource} - Actualiza el recurso.
     */
    public function update(UpdateResourceRequest $request, Resource $resource)
    {
        $resource->update($request->validated());

        return redirect()
            ->route('resources.index')
            ->with('success', 'Recurso actualizado.');
    }

    /**
     * DELETE /resources/{resource} - Borrado logico.
     *
     * ResourcePolicy@delete impide eliminar un recurso que siga asignado
     * a algun espacio.
     */
    public function destroy(Resource $resource)
    {
        $this->authorize('delete', $resource);

        $nombre = $resource->name;

        $resource->delete();

        return redirect()
            ->route('resources.index')
            ->with('success', "Recurso \"{$nombre}\" eliminado del catalogo.");
    }
}
