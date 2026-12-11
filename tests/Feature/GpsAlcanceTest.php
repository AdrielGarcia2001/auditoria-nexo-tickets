<?php

namespace Tests\Feature;

use App\Models\RegistroGps;
use App\Models\Sitio;
use App\Models\SupervisorTecnico;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GpsAlcanceTest extends TestCase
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

    private function posicion(User $user): void
    {
        RegistroGps::create([
            'user_id' => $user->id,
            'tipo' => 'tracking',
            'lat' => -26.18,
            'lng' => -58.17,
            'registrado_at' => now(),
        ]);
    }

    public function test_tecnico_solo_ve_su_posicion_en_el_mapa(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);
        $otro = $this->user(User::ROLE_TECNICO);
        $this->posicion($tecnico);
        $this->posicion($otro);

        $respuesta = $this->actingAs($tecnico)->get(route('gps.posiciones'))->assertOk();
        $respuesta->assertJsonCount(1);
        $respuesta->assertJsonFragment(['user_id' => $tecnico->id]);
        $respuesta->assertJsonMissing(['user_id' => $otro->id]);
    }

    public function test_supervisor_solo_ve_posiciones_de_sus_tecnicos(): void
    {
        $supervisor = $this->user(User::ROLE_SUPERVISOR);
        $propio = $this->user(User::ROLE_TECNICO);
        $ajeno = $this->user(User::ROLE_TECNICO);
        SupervisorTecnico::create([
            'supervisor_id' => $supervisor->id,
            'tecnico_id' => $propio->id,
        ]);
        $this->posicion($propio);
        $this->posicion($ajeno);

        $respuesta = $this->actingAs($supervisor)->get(route('gps.posiciones'))->assertOk();
        $respuesta->assertJsonCount(1);
        $respuesta->assertJsonFragment(['user_id' => $propio->id]);
        $respuesta->assertJsonMissing(['user_id' => $ajeno->id]);
    }

    public function test_tecnico_no_puede_consultar_recorrido_ajeno(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);
        $otro = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tecnico)
            ->get(route('gps.recorrido', $otro))
            ->assertForbidden();

        $this->actingAs($tecnico)
            ->get(route('gps.recorrido', $tecnico))
            ->assertOk();
    }

    public function test_admin_puede_consultar_recorrido_de_cualquiera(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $tecnico = $this->user(User::ROLE_TECNICO);

        $this->actingAs($admin)
            ->get(route('gps.recorrido', $tecnico))
            ->assertOk();
    }

    public function test_tecnico_no_puede_checkin_en_ticket_no_asignado(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = Ticket::create([
            'numero_orden' => 'T-GPS',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitio->id,
        ]);
        $tecnico = $this->user(User::ROLE_TECNICO);

        $datos = ['lat' => -26.18, 'lng' => -58.17];

        $this->actingAs($tecnico)
            ->postJson(route('gps.checkin'), $datos + ['ticket_id' => $ticket->id])
            ->assertForbidden();

        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        $this->actingAs($tecnico)
            ->postJson(route('gps.checkin'), $datos + ['ticket_id' => $ticket->id])
            ->assertOk();
    }
}
