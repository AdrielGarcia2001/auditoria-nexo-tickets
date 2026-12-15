<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\User;
use App\Notifications\TicketEventoNotificacion;
use App\Services\Tickets\FlujoTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true, 'password_cambiado' => true]);
    }

    private function supervisor(): User
    {
        return User::factory()->create(['role' => User::ROLE_SUPERVISOR, 'activo' => true, 'password_cambiado' => true]);
    }

    private function tecnico(): User
    {
        return User::factory()->create(['role' => User::ROLE_TECNICO, 'area' => User::AREA_MANTENIMIENTO, 'activo' => true, 'password_cambiado' => true]);
    }

    private function ticketNuevo(): Ticket
    {
        return Ticket::create([
            'numero_orden' => 'T-1',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
        ]);
    }

    public function test_supervisor_resuelve_ticket_nuevo(): void
    {
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();

        app(FlujoTicketService::class)->resolver($ticket, $sup, 'resuelto ok');

        $ticket->refresh();
        $this->assertSame(Ticket::RESUELTO, $ticket->estado_workflow);
        $this->assertSame($sup->id, $ticket->resuelto_por);
    }

    public function test_no_se_puede_resolver_ticket_resuelto(): void
    {
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();
        app(FlujoTicketService::class)->resolver($ticket, $sup);

        $this->expectException(\LogicException::class);
        app(FlujoTicketService::class)->resolver($ticket->refresh(), $sup);
    }

    public function test_admin_cierra_ticket_resuelto(): void
    {
        $admin = $this->admin();
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();
        app(FlujoTicketService::class)->resolver($ticket, $sup);
        // El cierre exige documentacion fotografica COMPLETA (marca el supervisor)
        app(FlujoTicketService::class)->marcarDocumentacion($ticket->refresh(), $sup, Ticket::DOC_COMPLETA);

        app(FlujoTicketService::class)->cerrar($ticket->refresh(), $admin, 'cierre');

        $ticket->refresh();
        $this->assertSame(Ticket::CERRADO, $ticket->estado_workflow);
        $this->assertSame($admin->id, $ticket->cerrado_por);
    }

    public function test_preventivo_cierra_sin_documentacion_completa(): void
    {
        $admin = $this->admin();
        $sup = $this->supervisor();
        $ticket = Ticket::create([
            'numero_orden' => 'T-PREV-1',
            'clase_orden' => 'FSMC',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
        ]);
        $this->assertSame('preventivo', $ticket->tipo);

        app(FlujoTicketService::class)->resolver($ticket, $sup);

        // Sin fotos ni documentacion COMPLETA: en preventivo no se exige.
        app(FlujoTicketService::class)->cerrar($ticket->refresh(), $admin);

        $this->assertSame(Ticket::CERRADO, $ticket->refresh()->estado_workflow);
    }

    public function test_correctivo_sigue_exigiendo_documentacion_completa_para_cerrar(): void
    {
        $admin = $this->admin();
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo(); // FSMA = correctivo
        $this->assertSame('correctivo', $ticket->tipo);

        app(FlujoTicketService::class)->resolver($ticket, $sup);

        $this->expectException(\LogicException::class);
        app(FlujoTicketService::class)->cerrar($ticket->refresh(), $admin);
    }

    public function test_correctivo_admin_y_supervisor_resuelven_pero_no_cierran_sin_documentacion(): void
    {
        $admin = $this->admin();
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo(); // FSMA = correctivo, sin fotos ni marca

        // Resolver no exige documentacion (vigente para ambos roles).
        app(FlujoTicketService::class)->resolver($ticket, $sup);
        $this->assertSame(Ticket::RESUELTO, $ticket->refresh()->estado_workflow);

        // Cerrar si la exige: ni el admin puede saltearla en un correctivo.
        try {
            app(FlujoTicketService::class)->cerrar($ticket->refresh(), $admin);
            $this->fail('Se esperaba LogicException por documentacion pendiente.');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('PENDIENTE', $e->getMessage());
        }
        $this->assertSame(Ticket::RESUELTO, $ticket->refresh()->estado_workflow);

        // Con la marca COMPLETA del supervisor, el admin si puede cerrar.
        app(FlujoTicketService::class)->marcarDocumentacion($ticket->refresh(), $sup, Ticket::DOC_COMPLETA);
        app(FlujoTicketService::class)->cerrar($ticket->refresh(), $admin);
        $this->assertSame(Ticket::CERRADO, $ticket->refresh()->estado_workflow);
    }

    public function test_supervisor_puede_reabrir_resuelto_de_su_provincia_y_resetea_documentacion(): void
    {
        $admin = $this->admin();
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();
        $ticket->update(['provincia_codigo' => 'A36']);
        app(FlujoTicketService::class)->resolver($ticket, $sup);
        app(FlujoTicketService::class)->marcarDocumentacion($ticket->refresh(), $sup, Ticket::DOC_COMPLETA);
        $this->assertSame(Ticket::DOC_COMPLETA, $ticket->refresh()->documentacion_estado);

        app(FlujoTicketService::class)->reabrir($ticket->refresh(), $sup, false, 'Falta un trabajo complementario');

        $ticket->refresh();
        $this->assertSame(Ticket::NUEVO, $ticket->estado_workflow);
        $this->assertTrue($ticket->reabierto);
        $this->assertSame(Ticket::DOC_PENDIENTE, $ticket->documentacion_estado);
        $this->assertNull($ticket->documentacion_marcada_por);
        $this->assertDatabaseHas('ticket_historial', [
            'ticket_id' => $ticket->id,
            'accion' => 'reabierto',
            'user_id' => $sup->id,
        ]);
    }

    public function test_supervisor_no_puede_reabrir_ticket_de_otra_provincia(): void
    {
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();
        $ticket->update(['provincia_codigo' => 'A32', 'provincia_nombre' => 'CHACO']);
        app(FlujoTicketService::class)->resolver($ticket, $sup);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        app(FlujoTicketService::class)->reabrir($ticket->refresh(), $sup, false, 'motivo');
    }

    public function test_reabrir_exige_motivo(): void
    {
        $admin = $this->admin();
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();
        app(FlujoTicketService::class)->resolver($ticket, $sup);

        $this->expectException(\LogicException::class);
        app(FlujoTicketService::class)->reabrir($ticket->refresh(), $admin, false, '   ');
    }

    public function test_asignar_notifica_solo_a_los_tecnicos_nuevos_y_desasignar_a_los_quitados(): void
    {
        Notification::fake();
        $sup = $this->supervisor();
        $t1 = $this->tecnico();
        $t2 = $this->tecnico();
        $ticket = $this->ticketNuevo();

        app(FlujoTicketService::class)->asignar($ticket, [$t1->id], $sup);

        Notification::assertSentTo($t1, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'asignacion' && $n->data['ticket_id'] === $ticket->id);
        Notification::assertNotSentTo($t2, TicketEventoNotificacion::class);

        // Reasignar agregando al segundo: el primero NO recibe otra vez.
        app(FlujoTicketService::class)->asignar($ticket->refresh(), [$t1->id, $t2->id], $sup);
        Notification::assertSentToTimes($t1, TicketEventoNotificacion::class, 1);
        Notification::assertSentToTimes($t2, TicketEventoNotificacion::class, 1);

        app(FlujoTicketService::class)->desasignar($ticket->refresh(), $sup);
        Notification::assertSentTo($t1, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'desasignacion');
        Notification::assertSentTo($t2, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'desasignacion');
    }

    public function test_marcar_completa_avisa_a_admins_y_devolver_pendiente_avisa_a_tecnicos(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $sup = $this->supervisor();
        $tec = $this->tecnico();
        $ticket = $this->ticketNuevo();
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tec->id]);
        app(FlujoTicketService::class)->resolver($ticket, $sup);

        app(FlujoTicketService::class)->marcarDocumentacion($ticket->refresh(), $sup, Ticket::DOC_COMPLETA);
        Notification::assertSentTo($admin, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'listo_cerrar');

        Notification::fake();
        app(FlujoTicketService::class)->marcarDocumentacion($ticket->refresh(), $sup, Ticket::DOC_PENDIENTE);
        Notification::assertSentTo($tec, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'documentacion_devuelta');
    }

    public function test_resolver_con_documentacion_ya_completa_avisa_a_admins(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();

        app(FlujoTicketService::class)->marcarDocumentacion($ticket, $sup, Ticket::DOC_COMPLETA);
        Notification::assertNotSentTo($admin, TicketEventoNotificacion::class);

        app(FlujoTicketService::class)->resolver($ticket->refresh(), $sup);
        Notification::assertSentTo($admin, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'listo_cerrar');
    }

    public function test_reabrir_notifica_a_tecnicos_y_a_otros_admins(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $otroAdmin = $this->admin();
        $sup = $this->supervisor();
        $tec = $this->tecnico();
        $ticket = $this->ticketNuevo();
        $ticket->update(['provincia_codigo' => 'A36']);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tec->id]);
        app(FlujoTicketService::class)->resolver($ticket, $sup);
        Notification::fake();

        app(FlujoTicketService::class)->reabrir($ticket->refresh(), $sup, false, 'Falta terminar el trabajo');

        Notification::assertSentTo($tec, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'reapertura');
        Notification::assertSentTo($admin, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'reapertura');
    }

    public function test_solo_admin_puede_cerrar(): void
    {
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();
        app(FlujoTicketService::class)->resolver($ticket, $sup);

        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        app(FlujoTicketService::class)->cerrar($ticket->refresh(), $sup);
    }

    public function test_admin_reabre_y_convierte_a_correctivo(): void
    {
        $admin = $this->admin();
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();
        $ticket->tipo = 'preventivo';
        $ticket->save();
        app(FlujoTicketService::class)->resolver($ticket, $sup);

        app(FlujoTicketService::class)->reabrir($ticket->refresh(), $admin, true, 'motivo');

        $ticket->refresh();
        $this->assertSame(Ticket::NUEVO, $ticket->estado_workflow);
        $this->assertTrue($ticket->reabierto);
        $this->assertSame('correctivo', $ticket->tipo);
    }

    public function test_limite_tecnicos_limpieza(): void
    {
        $sup = $this->supervisor();
        $limpio = Ticket::create([
            'numero_orden' => 'L-1',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'origen_hoja' => 'LIMP (M01PR012)',
        ]);
        $t1 = $this->tecnico();
        $t2 = $this->tecnico();

        $this->expectException(\LogicException::class);
        app(FlujoTicketService::class)->asignar($limpio, [$t1->id, $t2->id], $sup);
    }

    public function test_roles_helpers(): void
    {
        $admin = $this->admin();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->puedeGestionar());
        $this->assertTrue($admin->puedeCerrar());

        $tec = $this->tecnico();
        $this->assertTrue($tec->isTecnico());
        $this->assertFalse($tec->puedeGestionar());
        $this->assertFalse($tec->puedeCerrar());
    }

    public function test_resolver_registra_lo_resolvio_y_fecha_resolucion(): void
    {
        $sup = $this->supervisor();
        $admin = $this->admin();
        $ticket = $this->ticketNuevo();
        $tecnico = User::factory()->create([
            'name' => 'Juan Tecnico',
            'role' => User::ROLE_TECNICO,
            'area' => User::AREA_MANTENIMIENTO,
            'activo' => true,
            'password_cambiado' => true,
        ]);
        app(FlujoTicketService::class)->asignar($ticket, [$tecnico->id], $sup);

        app(FlujoTicketService::class)->resolver($ticket->refresh(), $sup);

        $ticket->refresh();
        // El responsable registrado es el tecnico asignado, no el supervisor.
        $this->assertSame('Juan Tecnico', $ticket->lo_resolvio);
        $this->assertSame(now()->toDateString(), $ticket->fecha_resolucion->toDateString());
        $this->assertSame($sup->id, $ticket->resuelto_por);

        app(FlujoTicketService::class)->reabrir($ticket, $admin, false, 'Reapertura de prueba');

        $ticket->refresh();
        $this->assertNull($ticket->lo_resolvio);
        $this->assertNull($ticket->fecha_resolucion);
    }

    public function test_resolver_sin_tecnicos_no_estampa_al_supervisor(): void
    {
        $sup = $this->supervisor();
        $ticket = $this->ticketNuevo();

        app(FlujoTicketService::class)->resolver($ticket, $sup);

        $ticket->refresh();
        $this->assertNull($ticket->lo_resolvio);
        $this->assertSame(now()->toDateString(), $ticket->fecha_resolucion->toDateString());
    }
}
