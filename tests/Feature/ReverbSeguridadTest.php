<?php

namespace Tests\Feature;

use App\Events\NuevaPosicionGps;
use App\Models\SupervisorTecnico;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionProperty;
use Tests\TestCase;

class ReverbSeguridadTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role, bool $activo = true): User
    {
        return User::factory()->create([
            'role' => $role,
            'activo' => $activo,
            'password_cambiado' => true,
        ]);
    }

    /** Closures realmente registradas por routes/channels.php en el driver activo. */
    private function canalesRegistrados(): array
    {
        $manager = app(BroadcastManager::class);
        $driver = $manager->driver();

        $propiedad = new ReflectionProperty($driver, 'channels');
        $propiedad->setAccessible(true);

        return $propiedad->getValue($driver);
    }

    private function nombresCanales(NuevaPosicionGps $evento): array
    {
        return array_map(fn ($canal) => $canal->name, $evento->broadcastOn());
    }

    public function test_evento_gps_solo_usa_canales_privados(): void
    {
        $evento = new NuevaPosicionGps(userId: 1, nombre: 'Técnico Test', lat: -26.18, lng: -58.17);

        foreach ($evento->broadcastOn() as $canal) {
            $this->assertInstanceOf(PrivateChannel::class, $canal);
        }
    }

    public function test_evento_gps_se_publica_en_admin_propio_y_supervisor_asignado(): void
    {
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $supAsignado = $this->usuario(User::ROLE_SUPERVISOR);
        $supAjeno = $this->usuario(User::ROLE_SUPERVISOR);

        SupervisorTecnico::create([
            'supervisor_id' => $supAsignado->id,
            'tecnico_id' => $tecnico->id,
        ]);

        $evento = new NuevaPosicionGps(userId: $tecnico->id, nombre: 'Técnico Test', lat: -26.18, lng: -58.17);
        $nombres = $this->nombresCanales($evento);

        $this->assertContains('private-mapa.vivo.admin', $nombres);
        $this->assertContains('private-mapa.vivo.user.'.$tecnico->id, $nombres);
        $this->assertContains('private-mapa.vivo.supervisor.'.$supAsignado->id, $nombres);
        $this->assertNotContains('private-mapa.vivo.supervisor.'.$supAjeno->id, $nombres);
    }

    public function test_evento_gps_conserva_datos_necesarios(): void
    {
        $evento = new NuevaPosicionGps(
            userId: 42,
            nombre: 'Juan Pérez',
            area: 'mantenimiento',
            lat: -26.18,
            lng: -58.17,
            ticketId: 7,
            tipo: 'check_in',
            registradoAt: '2026-12-10T10:00:00Z',
        );

        $payload = $evento->broadcastWith();

        $this->assertSame(42, $payload['user_id']);
        $this->assertSame('Juan Pérez', $payload['nombre']);
        $this->assertSame('mantenimiento', $payload['area']);
        $this->assertSame(-26.18, $payload['lat']);
        $this->assertSame(-58.17, $payload['lng']);
        $this->assertSame(7, $payload['ticket_id']);
        $this->assertSame('check_in', $payload['tipo']);
        $this->assertSame('2026-12-10T10:00:00Z', $payload['registrado_at']);
        $this->assertSame('posicion.nueva', $evento->broadcastAs());
    }

    public function test_config_reverb_no_permite_origen_comodin(): void
    {
        $config = require base_path('config/reverb.php');
        $origenes = $config['apps']['apps'][0]['allowed_origins'] ?? [];

        $this->assertNotEmpty($origenes);
        $this->assertNotContains('*', $origenes);
        // Reverb compara solo el HOST del Origin: esquema/puerto en la entrada
        // nunca coincide y el WS es rechazado (4009 Origin not allowed).
        foreach ($origenes as $origen) {
            $this->assertStringNotContainsString('://', $origen, "allowed_origins debe ser host pelado: {$origen}");
            $this->assertStringNotContainsString(':', $origen, "allowed_origins sin puerto: {$origen}");
        }
        $this->assertContains('127.0.0.1', $origenes);
    }

    public function test_no_autenticado_no_puede_suscribirse_a_ningun_canal_mapa(): void
    {
        $canales = $this->canalesRegistrados();

        $this->assertFalse($canales['mapa.vivo.admin'](null));
        $this->assertFalse($canales['mapa.vivo.user.{id}'](null, 1));
        $this->assertFalse($canales['mapa.vivo.supervisor.{id}'](null, 1));
    }

    public function test_solo_admin_activo_puede_suscribirse_al_canal_global(): void
    {
        $canales = $this->canalesRegistrados();
        $callback = $canales['mapa.vivo.admin'];

        $this->assertTrue($callback($this->usuario(User::ROLE_ADMIN)));
        $this->assertFalse($callback($this->usuario(User::ROLE_ADMIN, activo: false)));
        $this->assertFalse($callback($this->usuario(User::ROLE_SUPERVISOR)));
        $this->assertFalse($callback($this->usuario(User::ROLE_TECNICO)));
    }

    public function test_tecnico_solo_puede_suscribirse_a_su_canal_propio(): void
    {
        $canales = $this->canalesRegistrados();
        $callback = $canales['mapa.vivo.user.{id}'];

        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $otro = $this->usuario(User::ROLE_TECNICO);

        $this->assertTrue($callback($tecnico, $tecnico->id));
        $this->assertFalse($callback($tecnico, $otro->id));
        $this->assertFalse($callback($otro, $tecnico->id));
    }

    public function test_supervisor_solo_puede_suscribirse_a_su_propio_canal(): void
    {
        $canales = $this->canalesRegistrados();
        $callback = $canales['mapa.vivo.supervisor.{id}'];

        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $otroSupervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $tecnico = $this->usuario(User::ROLE_TECNICO);

        $this->assertTrue($callback($supervisor, $supervisor->id));
        $this->assertFalse($callback($supervisor, $otroSupervisor->id));
        $this->assertFalse($callback($tecnico, $tecnico->id));
    }

    public function test_canal_usuario_solo_permite_al_titular(): void
    {
        $canales = $this->canalesRegistrados();
        $callback = $canales['App.Models.User.{id}'];

        $usuario1 = $this->usuario(User::ROLE_ADMIN);
        $usuario2 = $this->usuario(User::ROLE_SUPERVISOR);

        $this->assertTrue($callback($usuario1, $usuario1->id));
        $this->assertFalse($callback($usuario1, $usuario2->id));
        $this->assertFalse($callback($usuario2, $usuario1->id));
    }

    public function test_vista_mapa_usa_suscripciones_privadas(): void
    {
        $blade = file_get_contents(resource_path('views/mapa/index.blade.php'));

        $this->assertStringContainsString('Echo.private(', $blade);
        $this->assertStringNotContainsString("Echo.channel('mapa.vivo')", $blade);
    }

    public function test_notificacion_observacion_es_broadcast_sincrono_con_payload_para_el_badge(): void
    {
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $ticket = \App\Models\Ticket::create([
            'numero_orden' => 'T-NOTIF-1',
            'clase_orden' => 'FSMA',
            'estado_workflow' => \App\Models\Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
        ]);
        $auditoria = \App\Models\AuditoriaTrabajo::create([
            'ticket_id' => $ticket->id,
            'auditor_id' => $auditor->id,
            'resultado' => 'con_observaciones',
            'observaciones' => 'Falta foto del antes',
        ]);
        $notificacion = new \App\Notifications\ObservacionTicketAuditoria($auditoria);

        $this->assertInstanceOf(\Illuminate\Contracts\Broadcasting\ShouldBroadcastNow::class, $notificacion);
        $this->assertContains('database', $notificacion->via($auditor));
        $this->assertContains('broadcast', $notificacion->via($auditor));

        $mensaje = $notificacion->toBroadcast($auditor);
        $this->assertSame(0, $mensaje->data['unread'] ?? null);
        $this->assertArrayHasKey('resumen', $mensaje->data);
    }

    public function test_evento_gps_es_broadcast_sincrono_con_payload_de_coordenadas(): void
    {
        $evento = new NuevaPosicionGps(
            userId: 7,
            nombre: 'Tecnico Vivo',
            area: 'mantenimiento',
            lat: -26.1650,
            lng: -58.1550,
            ticketId: 42,
            tipo: 'tracking',
            registradoAt: '2026-12-15T14:00:00-03:00',
        );

        // Sin pasar por la cola: debe emitir en el mismo request del POST GPS.
        $this->assertInstanceOf(\Illuminate\Contracts\Broadcasting\ShouldBroadcastNow::class, $evento);

        $payload = $evento->broadcastWith();
        $this->assertSame(7, $payload['user_id']);
        $this->assertSame(-26.1650, $payload['lat']);
        $this->assertSame(-58.1550, $payload['lng']);
        $this->assertSame('2026-12-15T14:00:00-03:00', $payload['registrado_at']);
        $this->assertSame(42, $payload['ticket_id']);
    }
}
