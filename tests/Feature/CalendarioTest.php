<?php

namespace Tests\Feature;

use App\Models\AuditoriaTrabajo;
use App\Models\Sitio;
use App\Models\SupervisorTecnico;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarioTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        return User::factory()->create([
            'role' => $rol,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    private function ticket(string $numeroOrden, array $extra = []): Ticket
    {
        $fecha = now()->startOfMonth()->addDays(5)->toDateString();

        return Ticket::create(array_merge([
            'numero_orden' => $numeroOrden,
            'clase_orden' => 'FSMA',
            'fecha_entrada' => $fecha,
            'inicio_extrema' => $fecha,
            'prioridad' => '24 horas',
            'estado_workflow' => Ticket::NUEVO,
            'texto_breve' => 'Trabajo de calendario',
        ], $extra));
    }

    public function test_los_cuatro_roles_pueden_abrir_el_calendario(): void
    {
        foreach ([
            User::ROLE_ADMIN,
            User::ROLE_SUPERVISOR,
            User::ROLE_TECNICO,
            User::ROLE_AUDITOR,
        ] as $rol) {
            $this->actingAs($this->usuario($rol))
                ->get('/calendario?mes='.now()->format('Y-m'))
                ->assertOk()
                ->assertViewIs('calendario.index')
                ->assertSee('Calendario operativo')
                ->assertSee('Visitas / Órdenes')
                ->assertSee('Vencimientos SLA')
                ->assertSee('Auditorías');
        }
    }

    public function test_tecnico_solo_ve_eventos_de_tickets_asignados_a_el(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $otroTecnico = $this->usuario(User::ROLE_TECNICO);
        $ticketAsignado = $this->ticket('CAL-TECNICO-PROPIO');
        $ticketAjeno = $this->ticket('CAL-TECNICO-AJENO');

        $ticketAsignado->tecnicos()->attach($tecnico->id);
        $ticketAjeno->tecnicos()->attach($otroTecnico->id);

        $response = $this->actingAs($tecnico)
            ->get('/calendario?mes='.now()->format('Y-m'))
            ->assertOk();

        $codigos = collect($response->viewData('eventosPorFecha'))
            ->flatten(1)
            ->pluck('codigo');

        $this->assertTrue($codigos->contains(fn (string $codigo) => str_contains($codigo, 'CAL-TECNICO-PROPIO')));
        $this->assertFalse($codigos->contains(fn (string $codigo) => str_contains($codigo, 'CAL-TECNICO-AJENO')));
    }

    public function test_supervisor_ve_tickets_de_tecnicos_o_zonas_asignadas(): void
    {
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $zonaAsignada = Zona::create(['nombre' => 'Zona asignada', 'codigo' => 'Z-CAL-1']);
        $zonaAjena = Zona::create(['nombre' => 'Zona ajena', 'codigo' => 'Z-CAL-2']);
        $sitioAsignado = Sitio::create([
            'nombre' => 'Sitio de zona asignada',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'zona_id' => $zonaAsignada->id,
        ]);
        $sitioAjeno = Sitio::create([
            'nombre' => 'Sitio de zona ajena',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'zona_id' => $zonaAjena->id,
        ]);
        SupervisorTecnico::create([
            'supervisor_id' => $supervisor->id,
            'tecnico_id' => $tecnico->id,
        ]);
        SupervisorZona::create([
            'supervisor_id' => $supervisor->id,
            'zona_id' => $zonaAsignada->id,
        ]);

        $ticketTecnico = $this->ticket('CAL-SUP-TECNICO');
        $ticketZona = $this->ticket('CAL-SUP-ZONA', ['sitio_id' => $sitioAsignado->id]);
        $ticketAjeno = $this->ticket('CAL-SUP-AJENO', ['sitio_id' => $sitioAjeno->id]);
        $ticketTecnico->tecnicos()->attach($tecnico->id);

        $response = $this->actingAs($supervisor)
            ->get('/calendario?mes='.now()->format('Y-m'))
            ->assertOk();

        $codigos = collect($response->viewData('eventosPorFecha'))
            ->flatten(1)
            ->pluck('codigo');

        $this->assertTrue($codigos->contains(fn (string $codigo) => str_contains($codigo, 'CAL-SUP-TECNICO')));
        $this->assertTrue($codigos->contains(fn (string $codigo) => str_contains($codigo, 'CAL-SUP-ZONA')));
        $this->assertFalse($codigos->contains(fn (string $codigo) => str_contains($codigo, 'CAL-SUP-AJENO')));
    }

    public function test_auditor_ve_auditorias_y_vencimientos_sla_sin_visitas(): void
    {
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $ticket = $this->ticket('CAL-AUD-SLA');
        AuditoriaTrabajo::create([
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
            'resultado' => AuditoriaTrabajo::RESULTADO_CONFORME,
        ]);

        $response = $this->actingAs($auditor)
            ->get('/calendario?mes='.now()->format('Y-m'))
            ->assertOk();

        $eventos = collect($response->viewData('eventosPorFecha'))->flatten(1);
        $tipos = $eventos->pluck('tipo');

        $this->assertContains('auditoria', $tipos->all());
        $this->assertContains('sla', $tipos->all());
        $this->assertNotContains('visita', $tipos->all());
    }
}
