<?php

namespace Tests\Feature;

use App\Livewire\DetalleTicket;
use App\Models\Sitio;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\User;
use App\Services\Tickets\FlujoTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SelectoresBajaDefinitivaTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
            'password_cambiado' => true,
        ], $extra));
    }

    private function baja(array $extra = []): User
    {
        return $this->user(User::ROLE_TECNICO, array_merge([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA,
            'area' => User::AREA_MANTENIMIENTO,
        ], $extra));
    }

    private function ticket(): Ticket
    {
        $sitio = Sitio::create(['nombre' => 'Sitio SEL', 'provincia_codigo' => 'A36']);

        return Ticket::create([
            'numero_orden' => 'T-SEL-' . uniqid(),
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitio->id,
            'provincia_codigo' => 'A36',
        ]);
    }

    public function test_selector_de_asignacion_del_admin_excluye_bajas_pero_el_historial_conserva_el_nombre(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $bajaNormal = $this->baja(['name' => 'Baja Normal']);
        $bajaLegacy = $this->baja(['name' => 'Baja Legacy', 'activo' => true]); // activo=true pero estado=baja
        $activo = $this->user(User::ROLE_TECNICO, ['name' => 'Activo Visible', 'area' => User::AREA_MANTENIMIENTO]);
        $ticket = $this->ticket();

        // La baja quedo asignada historicamente ANTES de la baja.
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $bajaNormal->id]);

        $componente = Livewire::actingAs($admin)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id]);

        // Selector de nuevas asignaciones: solo el tecnico activo.
        $componente->assertViewHas('tecnicosDisponibles', function ($disponibles) use ($bajaNormal, $bajaLegacy, $activo) {
            return $disponibles->contains('id', $activo->id)
                && ! $disponibles->contains('id', $bajaNormal->id)
                && ! $disponibles->contains('id', $bajaLegacy->id);
        });

        // Historial: el nombre de la baja sigue visible entre los asignados.
        $componente->assertSee('Baja Normal');
    }

    public function test_el_servicio_rechaza_asignar_una_baja_aunque_se_manipule_la_peticion(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $baja = $this->baja();
        $ticket = $this->ticket();

        $this->expectException(\LogicException::class);
        app(FlujoTicketService::class)->asignar($ticket, [$baja->id], $admin);
    }

    public function test_selector_de_tecnicos_fijos_del_sitio_excluye_bajas(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $baja = $this->baja(['name' => 'Baja Sitio']);
        $activo = $this->user(User::ROLE_TECNICO, ['name' => 'Activo Sitio']);
        $sitio = Sitio::create(['nombre' => 'Sitio X', 'provincia_codigo' => 'A36']);

        $this->actingAs($admin)
            ->get(route('sitios.show', $sitio))
            ->assertOk()
            ->assertViewHas('tecnicosDisponibles', fn ($d) => $d->contains('id', $activo->id) && ! $d->contains('id', $baja->id));

        // Y el POST manipulado tampoco lo asigna.
        $this->actingAs($admin)
            ->post(route('sitios.tecnicos', $sitio), ['tecnicos' => [$baja->id, $activo->id]])
            ->assertRedirect();

        $this->assertFalse($sitio->tecnicos()->whereKey($baja->id)->exists());
        $this->assertTrue($sitio->tecnicos()->whereKey($activo->id)->exists());
    }

    // Los casos de baja en el mapa en vivo viven en MapaDatosTest
    // (test_baja_definitiva_no_aparece_en_datos_ni_posiciones y legacy).
}
