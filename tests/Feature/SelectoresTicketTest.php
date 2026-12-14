<?php

namespace Tests\Feature;

use App\Livewire\DetalleTicket;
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
}
