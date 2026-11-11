<?php

namespace App\Http\Controllers;

use App\Http\Requests\ManageIncidentRequest;
use App\Http\Requests\StoreIncidentRequest;
use App\Http\Requests\UpdateIncidentRequest;
use App\Models\Incident;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Novedades reportadas sobre una reserva ya realizada. Ademas del CRUD
 * expone la asignacion y el cierre del incidente (verbo PATCH).
 *
 * Permisos en IncidentPolicy; validacion en los Form Requests.
 */
class IncidentController extends Controller
{
    /**
     * GET /incidents - El administrador ve todos; el solicitante, los suyos.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Incident::class);

        $user = auth()->user();

        $incidents = Incident::query()
            ->with(['reservation.space', 'user', 'assignee'])
            ->unless($user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderByDesc('reported_at')
            ->get();

        return view('incidents.index', compact('incidents'));
    }

    /**
     * GET /incidents/create - Formulario de reporte.
     */
    public function create(Request $request)
    {
        $this->authorize('create', Incident::class);

        return view('incidents.create', [
            'incident' => new Incident,
            'reservations' => $this->reportableReservations(),
            'selected' => $request->integer('reservation_id'),
        ]);
    }

    /**
     * POST /incidents - Registra la novedad sobre la reserva elegida.
     */
    public function store(StoreIncidentRequest $request)
    {
        $incident = Incident::create($request->validated() + [
            'user_id' => auth()->id(),
            'status' => 'open',
            'reported_at' => now(),
        ]);

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Incidente reportado. Queda abierto para su revision.');
    }

    /**
     * GET /incidents/{incident} - Detalle del incidente.
     */
    public function show(Incident $incident)
    {
        $this->authorize('view', $incident);

        $incident->load(['reservation.space', 'user', 'assignee']);

        return view('incidents.show', [
            'incident' => $incident,
            'admins' => User::where('role', 'admin')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * GET /incidents/{incident}/edit - Formulario de edicion del reporte.
     */
    public function edit(Incident $incident)
    {
        $this->authorize('update', $incident);

        return view('incidents.edit', [
            'incident' => $incident,
            'reservations' => $this->reportableReservations(),
        ]);
    }

    /**
     * PUT/PATCH /incidents/{incident} - Actualiza el reporte.
     */
    public function update(UpdateIncidentRequest $request, Incident $incident)
    {
        $incident->update($request->validated());

        return redirect()
            ->route('incidents.show', $incident)
            ->with('success', 'Reporte actualizado.');
    }

    /**
     * DELETE /incidents/{incident} - Borrado logico del reporte.
     */
    public function destroy(Incident $incident)
    {
        $this->authorize('delete', $incident);

        $incident->delete();

        return redirect()
            ->route('incidents.index')
            ->with('success', 'Reporte eliminado.');
    }

    /**
     * PATCH /incidents/{incident}/assign - El administrador asigna el caso.
     */
    public function assign(ManageIncidentRequest $request, Incident $incident)
    {
        $incident->update([
            'assigned_to' => $request->validated('assigned_to'),
            'status' => 'in_progress',
        ]);

        return back()->with('success', 'Incidente asignado. Queda en proceso.');
    }

    /**
     * PATCH /incidents/{incident}/resolve - Cierre con la solucion aplicada.
     */
    public function resolve(ManageIncidentRequest $request, Incident $incident)
    {
        $incident->update([
            'solution' => $request->validated('solution'),
            'status' => 'resolved',
            'resolved_at' => now(),
            'assigned_to' => $incident->assigned_to ?? auth()->id(),
        ]);

        return back()->with('success', 'Incidente resuelto y cerrado.');
    }

    /**
     * Reservas sobre las que el usuario puede reportar una novedad.
     */
    private function reportableReservations()
    {
        $user = auth()->user();

        return Reservation::query()
            ->with('space')
            ->unless($user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->whereIn('status', ['approved', 'cancelled'])
            ->orderByDesc('date')
            ->get();
    }
}
