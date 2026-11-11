<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Comprueba las reglas de las Policies y la validacion de los Form Requests:
 * quien puede hacer cada cosa y que datos acepta el sistema.
 */
class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    private Space $space;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->student = User::factory()->student()->create();
        $this->space = Space::factory()->create(['status' => 'available']);
    }

    // ---------- Validacion (Form Requests) ----------

    public function test_el_formulario_de_espacio_rechaza_datos_invalidos(): void
    {
        $this->actingAs($this->admin)
            ->post(route('spaces.store'), [
                'name' => '',
                'building' => 'Bloque A',
                'capacity' => 0,
                'type' => 'inexistente',
                'status' => 'available',
            ])
            ->assertSessionHasErrors(['name', 'capacity', 'type']);

        $this->assertDatabaseCount('spaces', 1);
    }

    public function test_no_se_repite_el_nombre_de_un_espacio(): void
    {
        $this->actingAs($this->admin)
            ->post(route('spaces.store'), [
                'name' => $this->space->name,
                'building' => 'Bloque B',
                'capacity' => 20,
                'type' => 'classroom',
                'status' => 'available',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_los_datos_escritos_se_conservan_tras_un_error(): void
    {
        $this->actingAs($this->admin)
            ->post(route('spaces.store'), [
                'name' => 'Aula de Prueba',
                'building' => '',
                'capacity' => 25,
                'type' => 'classroom',
                'status' => 'available',
            ])
            ->assertSessionHasErrors('building');

        // Laravel reenvia los datos al formulario para que old() los pinte.
        $this->assertSame('Aula de Prueba', session()->getOldInput('name'));
        $this->assertSame(25, (int) session()->getOldInput('capacity'));
    }

    public function test_no_se_reserva_un_espacio_en_mantenimiento(): void
    {
        $enMantenimiento = Space::factory()->create(['status' => 'maintenance']);

        $this->actingAs($this->student)
            ->post(route('reservations.store'), [
                'space_id' => $enMantenimiento->id,
                'date' => now()->addDay()->toDateString(),
                'start_time' => '08:00',
                'end_time' => '10:00',
                'purpose' => 'Clase de prueba',
            ])
            ->assertSessionHasErrors('space_id');
    }

    public function test_el_rechazo_de_una_reserva_exige_motivo(): void
    {
        $reserva = Reservation::factory()->create([
            'user_id' => $this->student->id,
            'space_id' => $this->space->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('reservations.reject', $reserva), ['review_notes' => ''])
            ->assertSessionHasErrors('review_notes');

        $this->assertSame('pending', $reserva->fresh()->status);
    }

    // ---------- Permisos (Policies) ----------

    public function test_el_solicitante_no_edita_ni_elimina_espacios(): void
    {
        $this->actingAs($this->student)->get(route('spaces.edit', $this->space))->assertForbidden();
        $this->actingAs($this->student)->delete(route('spaces.destroy', $this->space))->assertForbidden();
    }

    public function test_no_se_elimina_un_espacio_con_reservas_activas(): void
    {
        Reservation::factory()->create([
            'user_id' => $this->student->id,
            'space_id' => $this->space->id,
            'status' => 'approved',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('spaces.destroy', $this->space))
            ->assertForbidden();

        $this->assertNotSoftDeleted($this->space);
    }

    public function test_no_se_elimina_un_recurso_asignado_a_un_espacio(): void
    {
        $recurso = Resource::factory()->create();
        $this->space->resources()->attach($recurso->id, ['quantity' => 2]);

        $this->actingAs($this->admin)
            ->delete(route('resources.destroy', $recurso))
            ->assertForbidden();
    }

    public function test_una_reserva_revisada_ya_no_se_edita(): void
    {
        $reserva = Reservation::factory()->create([
            'user_id' => $this->student->id,
            'space_id' => $this->space->id,
            'status' => 'approved',
        ]);

        $this->actingAs($this->student)
            ->get(route('reservations.edit', $reserva))
            ->assertForbidden();
    }

    public function test_el_solicitante_no_ve_las_reservas_ajenas(): void
    {
        $ajena = Reservation::factory()->create([
            'user_id' => User::factory()->teacher()->create()->id,
            'space_id' => $this->space->id,
        ]);

        $this->actingAs($this->student)
            ->get(route('reservations.show', $ajena))
            ->assertForbidden();
    }

    public function test_el_solicitante_cancela_su_propia_reserva(): void
    {
        $reserva = Reservation::factory()->create([
            'user_id' => $this->student->id,
            'space_id' => $this->space->id,
            'status' => 'approved',
        ]);

        $this->actingAs($this->student)
            ->patch(route('reservations.cancel', $reserva))
            ->assertRedirect();

        $this->assertSame('cancelled', $reserva->fresh()->status);
    }

    public function test_el_solicitante_no_gestiona_incidentes(): void
    {
        $incidente = Incident::factory()->create(['user_id' => $this->student->id, 'status' => 'open']);

        $this->actingAs($this->student)
            ->patch(route('incidents.resolve', $incidente), ['solution' => 'Listo'])
            ->assertForbidden();
    }

    public function test_una_cuenta_desactivada_no_entra_al_sistema(): void
    {
        $inactivo = User::factory()->student()->create(['is_active' => false]);

        $this->actingAs($inactivo)->get(route('spaces.index'))->assertForbidden();
        $this->actingAs($inactivo)->get(route('reservations.create'))->assertForbidden();
    }

    // ---------- Gestion de cuentas y roles ----------

    public function test_solo_el_administrador_entra_a_la_gestion_de_usuarios(): void
    {
        $this->actingAs($this->student)->get(route('users.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('users.index'))->assertOk();
    }

    public function test_el_administrador_crea_una_cuenta_con_su_rol(): void
    {
        $this->actingAs($this->admin)
            ->post(route('users.store'), [
                'name' => 'Nueva Docente',
                'email' => 'nueva.docente@example.com',
                'password' => 'clave-de-prueba-123',
                'password_confirmation' => 'clave-de-prueba-123',
                'role' => 'teacher',
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'nueva.docente@example.com',
            'role' => 'teacher',
            'is_active' => true,
        ]);
    }

    public function test_el_administrador_cambia_el_rol_de_una_cuenta(): void
    {
        $this->actingAs($this->admin)
            ->put(route('users.update', $this->student), [
                'name' => $this->student->name,
                'email' => $this->student->email,
                'password' => '',
                'role' => 'teacher',
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'));

        $this->assertSame('teacher', $this->student->fresh()->role);
    }

    public function test_el_administrador_desactiva_una_cuenta(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('users.toggle', $this->student))
            ->assertRedirect();

        $this->assertFalse((bool) $this->student->fresh()->is_active);
    }

    public function test_nadie_elimina_su_propia_cuenta(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('users.destroy', $this->admin))
            ->assertForbidden();
    }

    public function test_una_cuenta_con_historial_no_se_elimina(): void
    {
        Reservation::factory()->create([
            'user_id' => $this->student->id,
            'space_id' => $this->space->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('users.destroy', $this->student))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $this->student->id]);
    }
}
