<?php

namespace Tests\Feature;

use App\Livewire\DetalleTicket;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AutorizacionTicketsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    private function ticket(Sitio $sitio, string $numero): Ticket
    {
        return Ticket::create([
            'numero_orden' => $numero,
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket de prueba',
            'sitio_id' => $sitio->id,
        ]);
    }

    private function supervisorConZona(Zona $zona): User
    {
        $supervisor = $this->user(User::ROLE_SUPERVISOR);
        SupervisorZona::create([
            'supervisor_id' => $supervisor->id,
            'zona_id' => $zona->id,
        ]);

        return $supervisor;
    }

    public function test_admin_puede_ver_cualquier_ticket(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-ADMIN');

        $this->actingAs($this->user(User::ROLE_ADMIN))
            ->get(route('tickets.show', $ticket))
            ->assertOk();
    }

    public function test_tecnico_solo_ve_tickets_asignados(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $asignado = $this->ticket($sitio, 'T-ASIG');
        $ajeno = $this->ticket($sitio, 'T-AJENO');
        $tecnico = $this->user(User::ROLE_TECNICO);
        TicketAsignacion::create([
            'ticket_id' => $asignado->id,
            'tecnico_id' => $tecnico->id,
        ]);

        $this->actingAs($tecnico);
        $this->get(route('tickets.show', $asignado))->assertOk();
        $this->get(route('tickets.show', $ajeno))->assertForbidden();
    }

    public function test_tecnico_no_puede_editar_ticket_ajeno_por_livewire(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-LW');
        $tecnico = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tecnico);

        Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->assertForbidden();
    }

    public function test_supervisor_ve_ticket_de_su_provincia_y_no_el_de_otra(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        $sitioPropio = Sitio::create(['nombre' => 'Sitio propio', 'zona_id' => $propia->id, 'provincia_codigo' => 'A36', 'provincia_nombre' => 'FORMOSA']);
        $sitioAjeno = Sitio::create(['nombre' => 'Sitio ajeno', 'zona_id' => $ajena->id, 'provincia_codigo' => 'A44', 'provincia_nombre' => 'CORRIENTES']);
        $ticketPropio = $this->ticket($sitioPropio, 'T-PROPIO');
        $ticketAjeno = $this->ticket($sitioAjeno, 'T-AJENO');
        $ticketAjeno->update(['provincia_codigo' => 'A44', 'provincia_nombre' => 'CORRIENTES']);
        $supervisor = $this->supervisorConZona($propia);

        $this->actingAs($supervisor);
        $this->get(route('tickets.show', $ticketPropio))->assertOk();
        $this->get(route('tickets.show', $ticketAjeno))->assertForbidden();
    }

    public function test_rol_desconocido_no_ve_tickets(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-ROL');

        // 'auditor' ya es un rol legitimo con lectura global; el rol
        // desconocido de ejemplo pasa a ser 'rol_raro'.
        $this->actingAs($this->user('rol_raro'))
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_supervisor_no_puede_cerrar_por_livewire(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-Cierre');
        $ticket->estado_workflow = Ticket::RESUELTO;
        $ticket->save();
        $supervisor = $this->supervisorConZona($zona);

        $this->actingAs($supervisor);

        Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('cerrar')
            ->assertForbidden();
    }
}
