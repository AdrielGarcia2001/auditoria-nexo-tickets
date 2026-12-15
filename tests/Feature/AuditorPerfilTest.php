<?php

namespace Tests\Feature;

use App\Livewire\DetalleTicket;
use App\Models\AuditoriaTrabajo;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\TicketFoto;
use App\Models\TicketHistorial;
use App\Models\TicketAsignacion;
use App\Models\User;
use App\Models\Zona;
use App\Notifications\ObservacionTicketAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AuditorPerfilTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
            'password' => 'password',
        ], $extra));
    }

    private function ticket(Sitio $sitio, string $numero, string $workflow = Ticket::RESUELTO): Ticket
    {
        return Ticket::create([
            'numero_orden' => $numero,
            'clase_orden' => 'FSMA',
            'estado_workflow' => $workflow,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket de prueba',
            'sitio_id' => $sitio->id,
        ]);
    }

    public function test_auditor_puede_ingresar_y_tiene_rol_reconocido(): void
    {
        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $this->assertTrue($auditor->isAuditor());
        $this->assertSame('Auditor', $auditor->perfilLabel());
        $this->assertFalse($auditor->puedeGestionar());
        $this->assertFalse($auditor->puedeCerrar());

        $this->post(route('login.post'), [
            'email' => $auditor->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($auditor);
    }

    public function test_auditor_consulta_todos_los_tickets_sin_limite_de_zona(): void
    {
        $zonaA = Zona::create(['nombre' => 'Zona A', 'codigo' => 'ZA']);
        $zonaB = Zona::create(['nombre' => 'Zona B', 'codigo' => 'ZB']);
        $sitioA = Sitio::create(['nombre' => 'Sitio A', 'zona_id' => $zonaA->id]);
        $sitioB = Sitio::create(['nombre' => 'Sitio B', 'zona_id' => $zonaB->id]);
        $sinZona = Sitio::create(['nombre' => 'Sitio sin zona']);

        $this->ticket($sitioA, 'T-AUD-ZA');
        $this->ticket($sitioB, 'T-AUD-ZB');
        $this->ticket($sinZona, 'T-AUD-SZ');

        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $this->actingAs($auditor)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('T-AUD-ZA')
            ->assertSee('T-AUD-ZB')
            ->assertSee('T-AUD-SZ');

        $this->assertSame(3, Ticket::porRol($auditor)->count());
    }

    public function test_auditor_ve_detalle_historial_y_fotografias(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-DET');
        $tecnico = $this->usuario(User::ROLE_TECNICO);

        TicketHistorial::create([
            'ticket_id' => $ticket->id,
            'user_id' => $tecnico->id,
            'accion' => 'resuelto',
            'desde' => 'nuevo',
            'hasta' => 'resuelto',
        ]);
        TicketFoto::create([
            'ticket_id' => $ticket->id,
            'user_id' => $tecnico->id,
            'tipo' => 'foto',
            'ruta' => 'fotos-tickets/test.jpg',
            'tomada_at' => now(),
        ]);

        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $this->actingAs($auditor)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('resuelto')
            ->assertSee($tecnico->name);
    }

    public function test_rol_desconocido_no_recibe_tickets_en_listado(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $this->ticket($sitio, 'T-SECRETO-123');

        $raro = $this->usuario('rol_raro');

        $this->assertSame(0, Ticket::porRol($raro)->count());

        $this->actingAs($raro)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertDontSee('T-SECRETO-123');
    }

    public function test_auditor_no_puede_crear_editar_asignar_resolver_cerrar_ni_reabrir(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-ACC', Ticket::NUEVO);
        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $this->actingAs($auditor)
            ->get(route('tickets.crear'))
            ->assertForbidden();

        $this->actingAs($auditor)
            ->post(route('tickets.crear.store'), [
                'numero_orden' => 'T-AUD-NUEVO',
                'clase_orden' => 'FSMA',
                'fecha_entrada' => now()->toDateString(),
                'texto_breve' => 'Intento prohibido',
                'ubicacion' => 'Sitio',
                'provincia_codigo' => 'A36',
                'provincia_nombre' => 'FORMOSA',
                'prioridad' => '24 horas',
                'sitio_id' => $sitio->id,
            ])
            ->assertForbidden();

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('abrirEditar')
            ->assertForbidden();

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('guardarAsignacion')
            ->assertForbidden();

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('resolver')
            ->assertForbidden();

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('cerrar')
            ->assertForbidden();

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('reabrir')
            ->assertForbidden();

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('agregarComentario')
            ->assertForbidden();

        $this->assertSame(Ticket::NUEVO, $ticket->fresh()->estado_workflow);
    }

    public function test_auditor_no_puede_importar_exportar_ni_administrar_pero_puede_ver_gps(): void
    {
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);

        $this->actingAs($auditor)->get(route('importar.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('tickets.exportar'))->assertForbidden();
        $this->actingAs($auditor)->get(route('gastos.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('usuarios.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('usuarios.zonas', $supervisor))->assertForbidden();
        $this->actingAs($auditor)->get(route('gps.posiciones'))->assertOk();
    }

    public function test_auditor_registra_auditoria_valida_sin_tocar_el_ticket(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-REG');
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $antes = $ticket->only(['estado_workflow', 'tipo', 'resuelto_por', 'resuelto_at', 'cerrado_por']);

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('auditoriaResultado', AuditoriaTrabajo::RESULTADO_CON_OBSERVACIONES)
            ->set('auditoriaObservaciones', 'Se constató cableado suelto en el gabinete.')
            ->set('auditoriaNotificar', false)
            ->call('registrarAuditoria')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('auditoria_trabajos', [
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
            'resultado' => AuditoriaTrabajo::RESULTADO_CON_OBSERVACIONES,
            'observaciones' => 'Se constató cableado suelto en el gabinete.',
        ]);

        $this->assertSame($antes, $ticket->fresh()->only(array_keys($antes)));
    }

    public function test_auditor_no_puede_suplantar_al_autor_de_la_auditoria(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-SPOOF');
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $otro = $this->usuario(User::ROLE_AUDITOR);

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('auditoriaResultado', AuditoriaTrabajo::RESULTADO_CONFORME)
            ->set('auditoriaObservaciones', '')
            ->call('registrarAuditoria', ['auditor_id' => $otro->id])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('auditoria_trabajos', [
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
        ]);
        $this->assertDatabaseMissing('auditoria_trabajos', ['auditor_id' => $otro->id]);
    }

    public function test_resultados_fuera_de_catalogo_y_sin_observaciones_son_rechazados(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-INV');
        $auditor = $this->usuario(User::ROLE_AUDITOR);

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('auditoriaResultado', 'INVENTADO')
            ->set('auditoriaObservaciones', 'detalle')
            ->call('registrarAuditoria')
            ->assertHasErrors('auditoriaResultado');

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('auditoriaResultado', AuditoriaTrabajo::RESULTADO_FALTA_EVIDENCIA)
            ->set('auditoriaObservaciones', '')
            ->call('registrarAuditoria')
            ->assertHasErrors('auditoriaObservaciones');

        $this->assertSame(0, AuditoriaTrabajo::count());
    }

    public function test_auditoria_es_inmutable_y_una_nueva_revision_conserva_la_anterior(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-INM');
        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $primera = AuditoriaTrabajo::create([
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
            'resultado' => AuditoriaTrabajo::RESULTADO_CONFORME,
            'observaciones' => null,
        ]);

        $lanzoEdicion = false;
        try {
            $primera->update(['observaciones' => 'modificado']);
        } catch (\LogicException) {
            $lanzoEdicion = true;
        }
        $this->assertTrue($lanzoEdicion);
        $this->assertNull($primera->fresh()->observaciones);

        $lanzoBorrado = false;
        try {
            $primera->delete();
        } catch (\LogicException) {
            $lanzoBorrado = true;
        }
        $this->assertTrue($lanzoBorrado);
        $this->assertNotNull($primera->fresh());

        AuditoriaTrabajo::create([
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
            'resultado' => AuditoriaTrabajo::RESULTADO_CON_OBSERVACIONES,
            'observaciones' => 'Segunda revision.',
        ]);

        $this->assertSame(2, $ticket->auditorias()->count());
    }

    public function test_observacion_notifica_solo_al_supervisor_de_la_zona(): void
    {
        Notification::fake();

        $zona = Zona::create(['nombre' => 'Zona propia', 'codigo' => 'ZP']);
        $otraZona = Zona::create(['nombre' => 'Zona ajena', 'codigo' => 'ZA']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-NOT');

        $supZona = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $supZona->id, 'zona_id' => $zona->id]);
        $supAjena = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $supAjena->id, 'zona_id' => $otraZona->id]);

        $auditor = $this->usuario(User::ROLE_AUDITOR);

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('auditoriaResultado', AuditoriaTrabajo::RESULTADO_TRABAJO_INCOMPLETO)
            ->set('auditoriaObservaciones', 'Falta terminar la instalacion del gabinete.')
            ->set('auditoriaNotificar', true)
            ->call('registrarAuditoria')
            ->assertHasNoErrors();

        Notification::assertSentTo($supZona, ObservacionTicketAuditoria::class);
        Notification::assertNotSentTo($supAjena, ObservacionTicketAuditoria::class);
        $this->assertSame(Ticket::RESUELTO, $ticket->fresh()->estado_workflow);
    }

    public function test_conforme_no_notifica_y_sin_supervisor_no_se_inventa_destinatario(): void
    {
        Notification::fake();

        $zona = Zona::create(['nombre' => 'Zona sin sup', 'codigo' => 'ZS']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-NONOT');
        $auditor = $this->usuario(User::ROLE_AUDITOR);

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('auditoriaResultado', AuditoriaTrabajo::RESULTADO_CONFORME)
            ->set('auditoriaObservaciones', '')
            ->set('auditoriaNotificar', true)
            ->call('registrarAuditoria')
            ->assertHasNoErrors();

        Livewire::actingAs($auditor)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('auditoriaResultado', AuditoriaTrabajo::RESULTADO_CON_OBSERVACIONES)
            ->set('auditoriaObservaciones', 'Observacion sin supervisor de zona.')
            ->set('auditoriaNotificar', true)
            ->call('registrarAuditoria')
            ->assertHasNoErrors();

        Notification::assertNothingSent();
        $this->assertSame(2, AuditoriaTrabajo::count());
    }

    public function test_supervisor_marca_su_notificacion_y_el_auditor_no_puede_tocar_la_ajena(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-LEER');

        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $supervisor->id, 'zona_id' => $zona->id]);
        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $auditoria = AuditoriaTrabajo::create([
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
            'resultado' => AuditoriaTrabajo::RESULTADO_CON_OBSERVACIONES,
            'observaciones' => 'Revisar terminacion.',
        ]);
        $supervisor->notify(new ObservacionTicketAuditoria($auditoria));
        $id = $supervisor->notifications()->firstOrFail()->id;

        $this->actingAs($auditor)
            ->post(route('notificaciones.leer', $id))
            ->assertNotFound();

        $this->actingAs($supervisor)
            ->post(route('notificaciones.leer', $id))
            ->assertRedirect();

        $this->assertNotNull($supervisor->notifications()->findOrFail($id)->read_at);
    }

    public function test_listado_de_auditorias_solo_para_admin_y_auditor(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-LIST');
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $supervisor->id, 'zona_id' => $zona->id]);
        $tecnico = $this->usuario(User::ROLE_TECNICO);

        AuditoriaTrabajo::create([
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
            'resultado' => AuditoriaTrabajo::RESULTADO_CONFORME,
            'observaciones' => null,
        ]);

        $this->actingAs($auditor)
            ->get(route('auditorias.index'))
            ->assertOk()
            ->assertSee('T-AUD-LIST');

        $this->actingAs($supervisor)
            ->get(route('auditorias.index'))
            ->assertForbidden();

        $this->actingAs($tecnico)
            ->get(route('auditorias.index'))
            ->assertForbidden();
    }

    public function test_supervisor_de_la_zona_ve_las_auditorias_en_el_detalle_y_el_tecnico_no(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-AUD-VIS');
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $supervisor->id, 'zona_id' => $zona->id]);
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        AuditoriaTrabajo::create([
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
            'resultado' => AuditoriaTrabajo::RESULTADO_CON_OBSERVACIONES,
            'observaciones' => 'Texto confidencial de auditoria.',
        ]);

        $this->actingAs($supervisor)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Texto confidencial de auditoria.');

        $this->actingAs($tecnico)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('Texto confidencial de auditoria.');
    }

    public function test_admin_puede_crear_usuario_auditor_desde_la_gestion_existente(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Auditor Uno',
                'email' => 'auditor1@nexo.test',
                'role' => User::ROLE_AUDITOR,
            ])
            ->assertRedirect();

        $creado = User::where('email', 'auditor1@nexo.test')->firstOrFail();
        $this->assertSame(User::ROLE_AUDITOR, $creado->role);
        $this->assertSame('Auditor', $creado->perfilLabel());
    }
}
