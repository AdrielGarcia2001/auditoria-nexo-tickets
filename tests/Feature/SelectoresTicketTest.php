<?php

namespace Tests\Feature;

use App\Livewire\DetalleTicket;
use App\Livewire\ListaTickets;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SelectoresTicketTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    public function test_editar_preserva_estado_estatus_lo_resolvio_fecha_y_sitio(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = Ticket::create([
            'numero_orden' => 'T-PRESERVA',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::RESUELTO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Texto original',
            'sitio_id' => $sitio->id,
            'estado' => 'REALIZADO',
            'estatus' => 'CERRADO OK',
            'lo_resolvio' => 'Juan Tecnico',
            'fecha_resolucion' => '2026-01-15',
            'anio' => 2026,
        ]);

        $this->actingAs($this->admin());

        Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('abrirEditar')
            ->assertDontSee('Lo resolvió')
            ->assertDontSee('Estado (Excel)')
            ->assertDontSee('Estatus')
            ->set('edit_texto_breve', 'Texto editado')
            ->call('guardarEdicion')
            ->assertHasNoErrors();

        $fresco = $ticket->fresh();
        $this->assertSame('Texto editado', $fresco->texto_breve);
        $this->assertSame('REALIZADO', $fresco->estado);
        $this->assertSame('CERRADO OK', $fresco->estatus);
        $this->assertSame('Juan Tecnico', $fresco->lo_resolvio);
        $this->assertSame('2026-01-15', $fresco->fecha_resolucion->toDateString());
        $this->assertSame(2026, $fresco->anio);
        $this->assertSame($sitio->id, $fresco->sitio_id);
    }

    public function test_detalle_datos_del_excel_sin_campos_retirados(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-EXCEL-VISTA',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::RESUELTO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'grupo_planificador' => 'GP-OCULTO',
            'estatus' => 'ESTATUS-OCULTO',
            'estado' => 'ESTADO-OCULTO',
            'area_empresa' => 'AREA-OCULTA',
            'lo_resolvio' => 'Juan Tecnico',
            'fecha_resolucion' => '2026-01-15',
            'anio' => 2026,
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Datos del Excel')
            ->assertSee('LO RESOLVIÓ')
            ->assertSee('Juan Tecnico')
            ->assertSee('FECHA DE RESOLUCIÓN')
            ->assertSee('15/01/2026')
            ->assertSee('AÑO')
            ->assertDontSee('GRUPO PLANIFICADOR')
            ->assertDontSee('GP-OCULTO')
            ->assertDontSee('ESTATUS-OCULTO')
            ->assertDontSee('ESTADO-OCULTO')
            ->assertDontSee('AREA-OCULTA')
            ->assertDontSee('ÁREA DE EMPRESA');
    }

    public function test_supervisor_solo_edita_tickets_de_su_provincia(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        $sitioAjeno = Sitio::create(['nombre' => 'Sitio ajeno', 'zona_id' => $ajena->id, 'provincia_codigo' => 'A44', 'provincia_nombre' => 'CORRIENTES']);
        $ticketAjeno = Ticket::create([
            'numero_orden' => 'T-AJENO-EDIT',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitioAjeno->id,
            'provincia_codigo' => 'A44',
            'provincia_nombre' => 'CORRIENTES',
            'estado' => 'ESTADO AJENO',
        ]);

        $supervisor = User::factory()->create([
            'role' => User::ROLE_SUPERVISOR,
            'activo' => true,
            'password_cambiado' => true,
        ]);
        SupervisorZona::create(['supervisor_id' => $supervisor->id, 'zona_id' => $propia->id]);

        $this->actingAs($supervisor);

        // Ni siquiera puede ver el ticket ajeno (view exige update para editar).
        $this->get(route('tickets.show', $ticketAjeno))->assertForbidden();

        $this->assertSame('ESTADO AJENO', $ticketAjeno->fresh()->estado);
    }

    public function test_detalle_muestra_clase_legible_y_oculta_campos_vacios(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-CLASE-LEGIBLE',
            'clase_orden' => 'FSMC',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Revision programada',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('>Preventivo</dd>', false)
            ->assertDontSee('>FSMC</dd>', false)
            ->assertDontSee('LO RESOLVIÓ')
            ->assertDontSee('FECHA DE RESOLUCIÓN')
            ->assertDontSee('>RESOLUCIÓN</dt>', false)
            ->assertDontSee('>AÑO</dt>', false)
            ->assertDontSee('>MDA</dt>', false)
            ->assertDontSee('HOJA / FILA');
    }

    public function test_detalle_muestra_bloque_resolucion_cuando_hay_datos_reales(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-CLASE-LEGIBLE-2',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Falla electrica',
            'ubicacion' => 'Clorinda',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'lo_resolvio' => 'Maria Tecnica',
            'fecha_resolucion' => '2026-02-02',
            'comentarios' => 'Se reparo el tablero.',
            'anio' => 2022,
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('>Correctivo</dd>', false)
            ->assertDontSee('>FSMA</dd>', false)
            ->assertSee('LO RESOLVIÓ')
            ->assertSee('Maria Tecnica')
            ->assertSee('FECHA DE RESOLUCIÓN')
            ->assertSee('02/02/2026')
            ->assertSee('>AÑO</dt>', false)
            ->assertSee('2022')
            ->assertSee('Se reparo el tablero.');
    }

    public function test_detalle_muestra_provincia_solo_con_el_nombre_sin_codigo(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-PROV-NOMBRE',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Provincia limpia',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('>FORMOSA</dd>', false)
            ->assertDontSee('A36 · FORMOSA');
    }

    public function test_ticket_resuelto_muestra_cerrar_y_reabrir_para_admin(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-REABRIR-VISIBLE',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::RESUELTO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Resuelto con botones',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Cerrar ticket')
            ->assertSee('Reabrir</button>', false);
    }

    public function test_ticket_nuevo_muestra_resolver_y_reasignar_para_admin(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-NUEVO-ACCIONES',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Nuevo con acciones',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Resolver ticket')
            ->assertSee('Asignar técnicos')
            ->assertSee('Editar datos');
    }

    public function test_detalle_preventivo_muestra_documentacion_opcional_y_correctivo_no(): void
    {
        $preventivo = Ticket::create([
            'numero_orden' => 'T-DOC-OPCIONAL',
            'clase_orden' => 'FSMC',
            'estado_workflow' => Ticket::RESUELTO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Preventivo con doc opcional',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $preventivo))
            ->assertOk()
            ->assertSee('Documentación fotográfica')
            ->assertSee('(opcional)');

        $correctivo = Ticket::create([
            'numero_orden' => 'T-DOC-OBLIGATORIA',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::RESUELTO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Correctivo con doc obligatoria',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $correctivo))
            ->assertOk()
            ->assertSee('Documentación fotográfica')
            ->assertDontSee('(opcional)');
    }

    public function test_detalle_y_listado_muestran_sla_no_cumplido_en_cerrado_tarde(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-SLA-TARDE',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::CERRADO,
            'fecha_entrada' => '2026-01-01',
            'prioridad' => '24 horas',
            'texto_breve' => 'Cerrado fuera de plazo',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'sla_vencimiento' => '2026-01-02 23:59:59',
            'resuelto_at' => '2026-01-05 10:00:00',
            'cerrado_at' => '2026-01-06 10:00:00',
            'fecha_resolucion' => '2026-01-05',
        ]);

        $this->actingAs($this->admin());

        $this->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee('SLA vencido (no se cumplió)');

        Livewire::test(ListaTickets::class)
            ->assertSee('T-SLA-TARDE')
            ->assertSee('vencido (no se cumplió)');
    }

    public function test_ticket_resuelto_a_tiempo_no_muestra_sla_incumplido(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-SLA-OK',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::RESUELTO,
            'fecha_entrada' => '2026-01-09',
            'prioridad' => '24 horas',
            'texto_breve' => 'Resuelto a tiempo',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'resuelto_at' => '2026-01-10 10:00:00',
            'fecha_resolucion' => '2026-01-10',
        ]);

        $this->actingAs($this->admin())
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertDontSee('no se cumplió');
    }

    public function test_modal_edita_clase_fechas_y_provincia(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-EDIT-MODAL',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => '2026-01-10',
            'fin_extrema' => '2026-01-20',
            'prioridad' => '24 horas',
            'texto_breve' => 'Modal completo',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ]);

        $this->actingAs($this->admin());

        Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('abrirEditar')
            ->assertSee('Preventivo')
            ->assertSee('Correctivo')
            ->set('edit_clase_orden', 'FSMC')
            ->set('edit_fecha_entrada', '2026-03-01')
            ->set('edit_fin_extrema', '2026-03-10')
            ->set('edit_provincia_codigo', 'A32')
            ->call('guardarEdicion')
            ->assertHasNoErrors();

        $fresco = $ticket->fresh();
        $this->assertSame('FSMC', $fresco->clase_orden);
        $this->assertSame('preventivo', $fresco->tipo);
        $this->assertSame('2026-03-01', $fresco->fecha_entrada->toDateString());
        $this->assertSame('2026-03-10', $fresco->fin_extrema?->toDateString());
        $this->assertSame('A32', $fresco->provincia_codigo);
        $this->assertSame('CHACO', $fresco->provincia_nombre);
    }

    public function test_modal_valida_fin_extrema_posterior_a_fecha_entrada(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-EDIT-FECHAS',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => '2026-03-01',
            'prioridad' => '24 horas',
            'texto_breve' => 'Fechas',
            'ubicacion' => 'Formosa',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ]);

        $this->actingAs($this->admin());

        Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('abrirEditar')
            ->set('edit_fecha_entrada', '2026-03-10')
            ->set('edit_fin_extrema', '2026-03-01')
            ->call('guardarEdicion')
            ->assertHasErrors('edit_fin_extrema');
    }
}
