<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignResourceRequest;
use App\Models\Resource;
use App\Models\Space;

/**
 * Asignacion de recursos a un espacio: es la tabla pivote resource_space
 * manejada desde la ficha del espacio. Ruta anidada spaces/{space}/resources.
 *
 * El permiso lo decide SpacePolicy@manageResources.
 */
class SpaceResourceController extends Controller
{
    /**
     * POST /spaces/{space}/resources - Asigna un recurso con su cantidad.
     */
    public function store(AssignResourceRequest $request, Space $space)
    {
        $validated = $request->validated();

        // syncWithoutDetaching respeta el unique(resource_id, space_id)
        // de la migracion: si ya estaba asignado, solo cambia la cantidad.
        $space->resources()->syncWithoutDetaching([
            $validated['resource_id'] => ['quantity' => $validated['quantity']],
        ]);

        $recurso = Resource::find($validated['resource_id']);

        return back()->with('success', "Recurso \"{$recurso->name}\" asignado al espacio.");
    }

    /**
     * DELETE /spaces/{space}/resources/{resource} - Quita la asignacion.
     */
    public function destroy(Space $space, Resource $resource)
    {
        $this->authorize('manageResources', $space);

        $space->resources()->detach($resource->id);

        return back()->with('success', "Recurso \"{$resource->name}\" retirado del espacio.");
    }
}
