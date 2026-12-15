<?php

namespace Tests\Feature;

use App\Models\RegistroGps;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapaDatosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
        ], $extra));
    }

    private function ticket(array $datos): Ticket
    {
        return Ticket::create(array_merge([
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket del tablero',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ], $datos));
    }

    private function gps(User $user, string $tipo, float $lat, float $lng, ?Ticket $ticket = null, ?string $cuando = null): RegistroGps
    {
        return RegistroGps::create([
            'user_id' => $user->id,
            'ticket_id' => $ticket?->id,
            'tipo' => $tipo,
            'lat' => $lat,
            'lng' => $lng,
            'registrado_at' => $cuando ? \Illuminate\Support\Carbon::parse($cuando) : now(),
        ]);
    }

    public function test_admin_ve_cuadrilla_conductor_y_acompanante_y_rutas(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        $admin = $this->usuario(User::ROLE_ADMIN);
        $sitio = Sitio::create([
            'nombre' => 'Sitio Central',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'lat' => -26.18,
            'lng' => -58.17,
        ]);
        $conductor = $this->usuario(User::ROLE_TECNICO, ['name' => 'Conductor Uno', 'area' => 'mantenimiento']);
        $acompanante = $this->usuario(User::ROLE_TECNICO, ['name' => 'Acompanante Uno', 'area' => 'mantenimiento']);

        $ticket = $this->ticket(['numero_orden' => 'T-MAPA-1', 'sitio_id' => $sitio->id, 'mda' => 'MDA-1', 'calle' => 'Calle Una']);
        $ticket->tecnicos()->attach($conductor->id, ['asignado_por' => $admin->id]);
        $ticket->tecnicos()->attach($acompanante->id, ['asignado_por' => $admin->id]);

        $this->gps($conductor, 'check_in', -26.18, -58.17, $ticket, now()->subHour());
        $this->gps($conductor, 'tracking', -26.19, -58.18, $ticket, now()->subMinutes(30));

        $resp = $this->actingAs($admin)->getJson(route('mapa.datos'))->assertOk();

        $cuadrillas = $resp->json('cuadrillas');
        $this->assertCount(1, $cuadrillas);
        $c = $cuadrillas[0];
        $this->assertSame('Conductor Uno', $c['conductor']['nombre']);
        $this->assertSame('Acompanante Uno', $c['acompanante']['nombre']);
        $this->assertSame([[-26.18, -58.17]], $c['ruta_planificada']);
        $this->assertCount(2, $c['ruta_real']);
        $this->assertSame('T-MAPA-1', $c['paradas'][0]['numero_orden']);
        $this->assertNotNull($c['inicio']);
    }

    public function test_supervisor_solo_ve_cuadrillas_de_su_provincia_a36(): void
    {
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $admin = $this->usuario(User::ROLE_ADMIN);
        $conductor = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $formosa = $this->ticket(['numero_orden' => 'T-MAPA-FORMOSA']);
        $formosa->tecnicos()->attach($conductor->id, ['asignado_por' => $admin->id]);

        $chaco = $this->ticket([
            'numero_orden' => 'T-MAPA-CHACO',
            'provincia_codigo' => 'A32',
            'provincia_nombre' => 'CHACO',
            'importado_por' => $supervisor->id,
        ]);
        $chaco->tecnicos()->attach($conductor->id, ['asignado_por' => $admin->id]);

        $numeros = collect($this->actingAs($supervisor)->getJson(route('mapa.datos'))->assertOk()->json('cuadrillas'))
            ->flatMap(fn ($c) => array_column($c['paradas'], 'numero_orden'))
            ->all();

        $this->assertContains('T-MAPA-FORMOSA', $numeros);
        $this->assertNotContains('T-MAPA-CHACO', $numeros);
    }

    public function test_auditor_consulta_el_tablero_solo_lectura(): void
    {
        $auditor = $this->usuario(User::ROLE_AUDITOR);

        $this->actingAs($auditor)->getJson(route('mapa.datos'))->assertOk();

        // Sin permiso de registro GPS (create sigue denegado para auditor).
        $this->actingAs($auditor)->postJson('/gps/tracking', [
            'lat' => -26.18,
            'lng' => -58.17,
        ])->assertForbidden();
    }

    public function test_tecnico_no_accede_a_los_datos_del_tablero(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $this->actingAs($tecnico)->getJson(route('mapa.datos'))->assertForbidden();
    }

    public function test_capturado_at_se_conserva_y_duplicados_no_se_replican(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $capturado = now()->subMinutes(10)->toIso8601String();

        $this->actingAs($tecnico)->postJson('/gps/tracking', [
            'lat' => -26.18,
            'lng' => -58.17,
            'capturado_at' => $capturado,
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertSame(1, RegistroGps::where('user_id', $tecnico->id)->count());
        $this->assertSame(
            \Illuminate\Support\Carbon::parse($capturado)->toDateTimeString(),
            RegistroGps::first()->registrado_at->toDateTimeString()
        );

        // Re-sincronizacion offline del mismo punto: duplicado ignorado.
        $this->actingAs($tecnico)->postJson('/gps/tracking', [
            'lat' => -26.18,
            'lng' => -58.17,
            'capturado_at' => $capturado,
        ])->assertOk()->assertJson(['ok' => true, 'duplicado' => true]);

        $this->assertSame(1, RegistroGps::where('user_id', $tecnico->id)->count());
    }
}
