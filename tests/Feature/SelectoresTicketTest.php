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

    public function test_supervisor_solo_ve_opciones_de_sus_zonas(): void
    {
        $zonaPropia = Zona::create(['nombre' => 'Zona Propia', 'codigo' => 'ZP']);
        $zonaAjena = Zona::create(['nombre' => 'Zona Ajena', 'codigo' => 'ZA']);
        $sitioPropio = Sitio::create(['nombre' => 'Sitio propio', 'zona_id' => $zonaPropia->id]);
        $sitioAjeno = Sitio::create(['nombre' => 'Sitio ajeno', 'zona_id' => $zonaAjena->id]);

        $ticketPropio = Ticket::create([
            'numero_orden' => 'T-PROPIO',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitioPropio->id,
            'estado' => 'ESTADO PROPIO',
        ]);
        Ticket::create([
            'numero_orden' => 'T-AJENO',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitioAjeno->id,
            'estado' => 'ESTADO AJENO',
        ]);

        $supervisor = User::factory()->create([
            'role' => User::ROLE_SUPERVISOR,
            'activo' => true,
            'password_cambiado' => true,
        ]);
        SupervisorZona::create([
            'supervisor_id' => $supervisor->id,
            'zona_id' => $zonaPropia->id,
        ]);

        $this->actingAs($supervisor);

        $componente = Livewire::test(DetalleTicket::class, ['ticketId' => $ticketPropio->id])
            ->call('abrirEditar');

        $opciones = $componente->get('opcionesEstado');
        $this->assertContains('ESTADO PROPIO', $opciones);
        $this->assertNotContains('ESTADO AJENO', $opciones);
    }

    public function test_guardar_con_opcion_otro_escribe_valor_libre(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-OTRO',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket para probar Otro',
            'estado' => 'REALIZADO',
        ]);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'activo' => true,
            'password_cambiado' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('abrirEditar')
            ->set('edit_estado', DetalleTicket::VALOR_OTRO)
            ->set('edit_estado_otro', 'ESTADO NUEVO')
            ->call('guardarEdicion')
            ->assertHasNoErrors();

        $this->assertSame('ESTADO NUEVO', $ticket->fresh()->estado);
    }

    public function test_opcion_otro_exige_escribir_el_valor(): void
    {
        $ticket = Ticket::create([
            'numero_orden' => 'T-OTRO-VACIO',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket para probar Otro vacio',
            'estado' => 'REALIZADO',
        ]);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'activo' => true,
            'password_cambiado' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('abrirEditar')
            ->set('edit_estado', DetalleTicket::VALOR_OTRO)
            ->set('edit_estado_otro', '')
            ->call('guardarEdicion')
            ->assertHasErrors('edit_estado_otro');

        $this->assertSame('REALIZADO', $ticket->fresh()->estado);
    }

    public function test_admin_ve_opciones_de_todas_las_zonas(): void
    {
        $zona = Zona::create(['nombre' => 'Zona General', 'codigo' => 'ZG']);
        $sitio = Sitio::create(['nombre' => 'Sitio general', 'zona_id' => $zona->id]);
        $ticket = Ticket::create([
            'numero_orden' => 'T-GENERAL',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitio->id,
            'estado' => 'ESTADO UNICO',
            'estatus' => 'ESTATUS UNICO',
        ]);

        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'activo' => true,
            'password_cambiado' => true,
        ]);

        $this->actingAs($admin);

        $componente = Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('abrirEditar');

        $this->assertContains('ESTADO UNICO', $componente->get('opcionesEstado'));
        $this->assertContains('ESTATUS UNICO', $componente->get('opcionesEstatus'));
    }
}
