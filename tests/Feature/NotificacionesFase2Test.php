<?php

namespace Tests\Feature;

use App\Jobs\SincronizarFotoDrive;
use App\Models\Invitacion;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\TicketFoto;
use App\Models\User;
use App\Notifications\TicketEventoNotificacion;
use App\Services\Google\GoogleDriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificacionesFase2Test extends TestCase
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

    private function ticketConSla(string $numero, string $provincia, string $sla): Ticket
    {
        $ticket = Ticket::create([
            'numero_orden' => $numero,
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->subDays(3)->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Con SLA ' . $numero,
            'provincia_codigo' => $provincia,
            'provincia_nombre' => $provincia === 'A36' ? 'FORMOSA' : 'CHACO',
        ]);
        // El hook recalcula el SLA al guardar: se fija directo en DB para el escenario.
        DB::table('tickets')->where('id', $ticket->id)->update(['sla_vencimiento' => $sla]);

        return $ticket->fresh();
    }

    public function test_sla_vencido_notifica_a_admin_supervisor_de_provincia_y_tecnico(): void
    {
        Notification::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        $supervisor = $this->user(User::ROLE_SUPERVISOR);
        $tecnico = $this->user(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $ticket = $this->ticketConSla('T-F2-VENCIDO', 'A36', now()->subDay()->toDateTimeString());
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        $this->artisan('sla:alertar')->assertExitCode(0);

        foreach ([$admin, $supervisor, $tecnico] as $destinatario) {
            Notification::assertSentTo($destinatario, TicketEventoNotificacion::class,
                fn ($n) => $n->data['tipo'] === 'sla_vencido' && $n->data['ticket_id'] === $ticket->id);
        }

        // Dedupe: una segunda corrida no repite la notificacion.
        $this->artisan('sla:alertar')->assertExitCode(0);
        Notification::assertSentToTimes($admin, TicketEventoNotificacion::class, 1);
    }

    public function test_sla_por_vencer_no_avisa_al_admin(): void
    {
        Notification::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        $supervisor = $this->user(User::ROLE_SUPERVISOR);
        $tecnico = $this->user(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $ticket = $this->ticketConSla('T-F2-PORVENCER', 'A36', now()->addHours(5)->toDateTimeString());
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        $this->artisan('sla:alertar')->assertExitCode(0);

        Notification::assertSentTo($supervisor, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'sla_por_vencer');
        Notification::assertSentTo($tecnico, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'sla_por_vencer');
        Notification::assertNotSentTo($admin, TicketEventoNotificacion::class);
    }

    public function test_sla_vencido_no_avisa_a_supervisor_de_otra_provincia(): void
    {
        Notification::fake();
        $supervisor = $this->user(User::ROLE_SUPERVISOR); // operativo solo A36 (config/nexo)
        $tecnico = $this->user(User::ROLE_TECNICO, ['area' => 'mantenimiento']);

        $ticket = $this->ticketConSla('T-F2-CHACO', 'A32', now()->subDay()->toDateTimeString());
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        $this->artisan('sla:alertar')->assertExitCode(0);

        Notification::assertNotSentTo($supervisor, TicketEventoNotificacion::class);
        Notification::assertSentTo($tecnico, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'sla_vencido');
    }

    public function test_foto_con_error_de_drive_avisa_a_admins(): void
    {
        Notification::fake();
        Storage::fake('local');
        \Illuminate\Support\Facades\Queue::fake();

        $admin = $this->user(User::ROLE_ADMIN);
        $tecnico = $this->user(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $ticket = $this->ticketConSla('T-F2-DRIVE', 'A36', now()->addDay()->toDateTimeString());
        Storage::disk('local')->put('fotos-tickets/' . $ticket->id . '/derivados/x.jpg', 'bytes');
        $foto = TicketFoto::create([
            'ticket_id' => $ticket->id,
            'user_id' => $tecnico->id,
            'tipo' => 'foto',
            'ruta' => 'fotos-tickets/' . $ticket->id . '/derivados/x.jpg',
            'ruta_original' => 'fotos-tickets/' . $ticket->id . '/originales/x.jpg',
            'ruta_miniatura' => 'fotos-tickets/' . $ticket->id . '/miniaturas/x.jpg',
            'hash_sha256' => hash('sha256', 'bytes'),
            'mime' => 'image/jpeg',
            'tamano_bytes' => 5,
            'nombre_original' => 'x.jpg',
            'drive_estado' => 'pendiente',
            'tomada_at' => now(),
        ]);

        $mock = $this->mock(GoogleDriveService::class);
        $mock->shouldReceive('subirFoto')->once()->andReturnNull();

        (new SincronizarFotoDrive($foto->id, $admin->id))->handle($mock);

        $this->assertSame('error', $foto->fresh()->drive_estado);
        Notification::assertSentTo($admin, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'drive_error' && $n->data['ticket_id'] === $ticket->id);
    }

    public function test_invitaciones_vencidas_avisan_a_admins_una_sola_vez(): void
    {
        Notification::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        $pendiente = $this->user(User::ROLE_TECNICO, [
            'activo' => false,
            'estado_cuenta' => User::ESTADO_PENDIENTE,
            'password_cambiado' => false,
        ]);
        $invitacion = Invitacion::create([
            'usuario_id' => $pendiente->id,
            'email' => $pendiente->email,
            'token_hash' => hash('sha256', 'token-test'),
            'expira_en' => now()->subDay(),
            'estado' => Invitacion::ESTADO_ENVIADA,
            'generado_por' => $admin->id,
            'reenvios' => 0,
        ]);

        $this->artisan('sla:alertar')->assertExitCode(0);

        $this->assertSame(Invitacion::ESTADO_VENCIDA, $invitacion->fresh()->estado);
        Notification::assertSentTo($admin, TicketEventoNotificacion::class,
            fn ($n) => $n->data['tipo'] === 'invitaciones_vencidas');

        $this->artisan('sla:alertar')->assertExitCode(0);
        Notification::assertSentToTimes($admin, TicketEventoNotificacion::class, 1);
    }
}
