<?php

namespace Tests\Feature;

use App\Livewire\DetalleTicket;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\TicketHistorial;
use App\Models\User;
use App\Models\Zona;
use App\Services\Tickets\FlujoTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentacionResolutoresTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
            'password' => 'password',
        ]);
    }

    private function supervisorConZona(Zona $zona): User
    {
        $sup = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $sup->id, 'zona_id' => $zona->id]);

        return $sup;
    }

    private function escenario(string $workflow = Ticket::NUEVO): array
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = Ticket::create([
            'numero_orden' => 'T-DOC-1',
            'clase_orden' => 'FSMA',
            'estado_workflow' => $workflow,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket prueba',
            'sitio_id' => $sitio->id,
            'documentacion' => 'TEXTO HISTORICO EXCEL',
        ]);

        return [$zona, $sitio, $ticket];
    }

    public function test_ticket_nuevo_nace_con_documentacion_pendiente(): void
    {
        [, , $ticket] = $this->escenario();

        $this->assertSame(Ticket::DOC_PENDIENTE, $ticket->fresh()->documentacion_estado);
        $this->assertFalse($ticket->fresh()->esDocumentacionCompleta());
    }

    public function test_supervisor_marca_completa_y_devuelve_a_pendiente_con_historial(): void
    {
        [$zona, , $ticket] = $this->escenario(Ticket::RESUELTO);
        $sup = $this->supervisorConZona($zona);

        Livewire::actingAs($sup)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('marcarDocumentacion', 'completa')
            ->assertHasNoErrors();

        $ticket->refresh();
        $this->assertSame(Ticket::DOC_COMPLETA, $ticket->documentacion_estado);
        $this->assertSame($sup->id, $ticket->documentacion_marcada_por);
        $this->assertNotNull($ticket->documentacion_marcada_at);
        // El campo historico importado no se toca
        $this->assertSame('TEXTO HISTORICO EXCEL', $ticket->documentacion);

        $historial = TicketHistorial::where('ticket_id', $ticket->id)
            ->where('accion', 'documentacion')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($sup->id, $historial->user_id);
        $this->assertSame(Ticket::DOC_PENDIENTE, $historial->desde);
        $this->assertSame(Ticket::DOC_COMPLETA, $historial->hasta);
        $this->assertNotNull($historial->created_at);

        Livewire::actingAs($sup)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('marcarDocumentacion', 'pendiente')
            ->assertHasNoErrors();

        $this->assertSame(Ticket::DOC_PENDIENTE, $ticket->fresh()->documentacion_estado);
        $this->assertSame(2, TicketHistorial::where('ticket_id', $ticket->id)->where('accion', 'documentacion')->count());
    }

    public function test_supervisor_de_otra_provincia_no_puede_marcar_documentacion(): void
    {
        [$zona, , $ticket] = $this->escenario(Ticket::RESUELTO);
        $ticket->update(['provincia_codigo' => 'A44', 'provincia_nombre' => 'CORRIENTES']);
        $otra = Zona::create(['nombre' => 'Otra', 'codigo' => 'ZO']);
        $supAjena = $this->supervisorConZona($otra);

        // Ni siquiera puede ver el ticket (Gate 'view' en mount): la entrada
        // HTTP real queda rechazada y la ability de marcado tambien deniega.
        $this->actingAs($supAjena)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();

        $this->assertTrue(
            \Illuminate\Support\Facades\Gate::forUser($supAjena)->denies('markDocumentation', $ticket)
        );

        $this->assertSame(Ticket::DOC_PENDIENTE, $ticket->fresh()->documentacion_estado);
    }

    public function test_tecnico_auditor_y_admin_no_pueden_marcar_documentacion(): void
    {
        [$zona, , $ticket] = $this->escenario(Ticket::RESUELTO);
        $this->supervisorConZona($zona);

        $tecnico = $this->usuario(User::ROLE_TECNICO);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        foreach ([$tecnico, $this->usuario(User::ROLE_AUDITOR), $this->usuario(User::ROLE_ADMIN)] as $actor) {
            Livewire::actingAs($actor)
                ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
                ->call('marcarDocumentacion', 'completa')
                ->assertForbidden();
        }

        $this->assertSame(Ticket::DOC_PENDIENTE, $ticket->fresh()->documentacion_estado);
    }

    public function test_admin_no_puede_cerrar_con_documentacion_pendiente_y_el_ticket_se_conserva(): void
    {
        [$zona, , $ticket] = $this->escenario(Ticket::RESUELTO);
        $sup = $this->supervisorConZona($zona);
        $ticket->update(['resuelto_por' => $sup->id, 'resuelto_at' => now()]);
        $admin = $this->usuario(User::ROLE_ADMIN);
        $historialPrevio = TicketHistorial::where('ticket_id', $ticket->id)->count();

        $lanzo = false;
        try {
            app(FlujoTicketService::class)->cerrar($ticket->fresh(), $admin, 'cierre');
        } catch (\LogicException $e) {
            $lanzo = true;
            $this->assertStringContainsString('PENDIENTE', $e->getMessage());
        }
        $this->assertTrue($lanzo);

        $despues = $ticket->fresh();
        $this->assertSame(Ticket::RESUELTO, $despues->estado_workflow);
        $this->assertNull($despues->cerrado_por);
        $this->assertSame($historialPrevio, TicketHistorial::where('ticket_id', $ticket->id)->count());

        // Por la interfaz Livewire tampoco: el cierre queda rechazado con mensaje
        Livewire::actingAs($admin)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('cerrar')
            ->assertSet('errorAccion', fn ($v) => str_contains((string) $v, 'PENDIENTE'));

        $this->assertSame(Ticket::RESUELTO, $ticket->fresh()->estado_workflow);
    }

    public function test_admin_puede_cerrar_con_documentacion_completa(): void
    {
        [$zona, , $ticket] = $this->escenario(Ticket::RESUELTO);
        $sup = $this->supervisorConZona($zona);
        $admin = $this->usuario(User::ROLE_ADMIN);

        app(FlujoTicketService::class)->marcarDocumentacion($ticket->fresh(), $sup, Ticket::DOC_COMPLETA);
        app(FlujoTicketService::class)->cerrar($ticket->fresh(), $admin, 'cierre');

        $ticket->refresh();
        $this->assertSame(Ticket::CERRADO, $ticket->estado_workflow);
        $this->assertSame($admin->id, $ticket->cerrado_por);
        $this->assertDatabaseHas('ticket_historial', [
            'ticket_id' => $ticket->id,
            'accion' => 'cerrado',
            'user_id' => $admin->id,
        ]);
    }

    public function test_al_resolver_se_capturan_todos_los_tecnicos_asignados(): void
    {
        [$zona, , $ticket] = $this->escenario(Ticket::NUEVO);
        $sup = $this->supervisorConZona($zona);
        $t1 = $this->usuario(User::ROLE_TECNICO);
        $t1->update(['name' => 'Tecnico Uno']);
        $t2 = $this->usuario(User::ROLE_TECNICO);
        $t2->update(['name' => 'Tecnico Dos']);
        $this->travelTo(now()->startOfDay()->addHours(10));
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $t1->id]);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $t2->id]);
        $this->travelBack();

        app(FlujoTicketService::class)->resolver($ticket->fresh(), $sup, 'resuelto ok');

        $ticket->refresh();
        // resuelto_por sigue siendo el actor (supervisor), no los tecnicos
        $this->assertSame($sup->id, $ticket->resuelto_por);

        $historial = TicketHistorial::where('ticket_id', $ticket->id)->where('accion', 'resuelto')->firstOrFail();
        $resolutores = collect($historial->detalles['tecnicos_resolutores'] ?? []);
        $this->assertSame([$t1->id, $t2->id], $resolutores->pluck('id')->all());
        $this->assertSame(['Tecnico Uno', 'Tecnico Dos'], $resolutores->pluck('nombre')->all());
        $this->assertSame($sup->id, $historial->user_id);
        $this->assertNotNull($historial->created_at);
        $this->assertSame('TEXTO HISTORICO EXCEL', $ticket->documentacion);

        // Cambios posteriores (nombre y asignacion) NO alteran el snapshot
        $t1->update(['name' => 'Nombre Cambiado']);
        TicketAsignacion::where('ticket_id', $ticket->id)->where('tecnico_id', $t2->id)->delete();

        $snapshot = collect($historial->fresh()->detalles['tecnicos_resolutores'] ?? []);
        $this->assertSame(['Tecnico Uno', 'Tecnico Dos'], $snapshot->pluck('nombre')->all());
    }

    public function test_resolver_sin_tecnicos_asignados_registra_lista_vacia(): void
    {
        [$zona, , $ticket] = $this->escenario(Ticket::NUEVO);
        $sup = $this->supervisorConZona($zona);

        app(FlujoTicketService::class)->resolver($ticket->fresh(), $sup);

        $historial = TicketHistorial::where('ticket_id', $ticket->id)->where('accion', 'resuelto')->firstOrFail();
        $this->assertSame([], $historial->detalles['tecnicos_resolutores'] ?? null);
        $this->assertSame(Ticket::RESUELTO, $ticket->fresh()->estado_workflow);
    }

    public function test_resoluciones_anteriores_no_reciben_participantes_inventados(): void
    {
        [, , $ticket] = $this->escenario(Ticket::RESUELTO);

        $historial = TicketHistorial::create([
            'ticket_id' => $ticket->id,
            'user_id' => null,
            'accion' => 'resuelto',
            'desde' => 'nuevo',
            'hasta' => 'resuelto',
            'detalles' => ['carpeta_drive' => null],
        ]);

        $this->assertArrayNotHasKey('tecnicos_resolutores', $historial->fresh()->detalles ?? []);
    }

    public function test_auditor_y_supervisor_consultan_los_resolutores_historicos(): void
    {
        [$zona, , $ticket] = $this->escenario(Ticket::NUEVO);
        $sup = $this->supervisorConZona($zona);
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $tecnico->update(['name' => 'Participante Historico']);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        app(FlujoTicketService::class)->resolver($ticket->fresh(), $sup);

        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $this->actingAs($auditor)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Participante Historico');

        $this->actingAs($sup)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Participante Historico');
    }
}
