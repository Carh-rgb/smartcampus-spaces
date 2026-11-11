<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewReservationRequest;
use App\Http\Requests\StoreReservationRequest;
use App\Http\Requests\UpdateReservationRequest;
use App\Models\Reservation;
use App\Models\Space;
use Illuminate\Http\Request;

/**
 * Solicitudes de uso de un espacio. Ademas de las siete rutas de
 * Route::resource, expone acciones de estado (aprobar, rechazar,
 * cancelar) mapeadas al verbo PATCH.
 *
 * Quien puede hacer que lo decide ReservationPolicy; el cruce de
 * horarios lo valida la regla NoOverlappingReservation desde los
 * Form Requests.
 */
class ReservationController extends Controller
{
    /**
     * GET /reservations - El administrador ve todas; el solicitante, las suyas.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Reservation::class);

        $user = auth()->user();

        $reservations = Reservation::query()
            ->with(['user', 'space', 'approver'])
            ->unless($user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->orderByDesc('date')
            ->orderBy('start_time')
            ->get();

        return view('reservations.index', compact('reservations'));
    }

    /**
     * GET /reservations/create - Formulario de solicitud.
     */
    public function create()
    {
        $this->authorize('create', Reservation::class);

        return view('reservations.create', [
            'reservation' => new Reservation,
            'spaces' => $this->availableSpaces(),
        ]);
    }

    /**
     * POST /reservations - Registra la solicitud en estado pendiente.
     */
    public function store(StoreReservationRequest $request)
    {
        $reservation = Reservation::create($request->validated() + [
            'user_id' => auth()->id(),
            'status' => 'pending',
        ]);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'Solicitud enviada. Queda pendiente de aprobacion.');
    }

    /**
     * GET /reservations/{reservation} - Detalle con sus incidentes.
     */
    public function show(Reservation $reservation)
    {
        $this->authorize('view', $reservation);

        $reservation->load(['user', 'space', 'approver', 'incidents.user']);

        return view('reservations.show', compact('reservation'));
    }

    /**
     * GET /reservations/{reservation}/edit - Solo mientras siga pendiente.
     */
    public function edit(Reservation $reservation)
    {
        $this->authorize('update', $reservation);

        return view('reservations.edit', [
            'reservation' => $reservation,
            'spaces' => $this->availableSpaces(),
        ]);
    }

    /**
     * PUT/PATCH /reservations/{reservation} - Actualiza la solicitud.
     */
    public function update(UpdateReservationRequest $request, Reservation $reservation)
    {
        $reservation->update($request->validated());

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'Solicitud actualizada.');
    }

    /**
     * DELETE /reservations/{reservation} - Borrado logico de la solicitud.
     */
    public function destroy(Reservation $reservation)
    {
        $this->authorize('delete', $reservation);

        $reservation->delete();

        return redirect()
            ->route('reservations.index')
            ->with('success', 'Solicitud eliminada.');
    }

    /**
     * PATCH /reservations/{reservation}/approve - Decision del administrador.
     */
    public function approve(ReviewReservationRequest $request, Reservation $reservation)
    {
        $reservation->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $request->validated('review_notes'),
        ]);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'Reserva aprobada. El espacio queda asignado.');
    }

    /**
     * PATCH /reservations/{reservation}/reject - Decision del administrador.
     */
    public function reject(ReviewReservationRequest $request, Reservation $reservation)
    {
        $reservation->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $request->validated('review_notes'),
        ]);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'Reserva rechazada. Se notifico el motivo al solicitante.');
    }

    /**
     * PATCH /reservations/{reservation}/cancel - El solicitante libera el espacio.
     */
    public function cancel(Reservation $reservation)
    {
        $this->authorize('cancel', $reservation);

        $reservation->update(['status' => 'cancelled']);

        return back()->with('success', 'Reserva cancelada. El espacio queda libre.');
    }

    /**
     * Espacios que se pueden reservar (los que estan en mantenimiento no).
     */
    private function availableSpaces()
    {
        return Space::query()
            ->where('status', 'available')
            ->orderBy('building')
            ->orderBy('name')
            ->get();
    }
}
