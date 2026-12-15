<?php

namespace Tests\Feature;

use App\Jobs\SincronizarFotoDrive;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\TicketFoto;
use App\Models\TicketHistorial;
use App\Models\User;
use App\Models\Zona;
use App\Services\Google\GoogleDriveService;
use App\Services\Tickets\FlujoTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class FotografiasB3Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Queue::fake();
    }

    private function usuario(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
            'password' => 'password',
        ]);
    }

    /** Escenario: zona+sitio+supervisor asignado; ticket resuelto con tecnico asignado. */
    private function escenario(): array
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $sup = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $sup->id, 'zona_id' => $zona->id]);
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        $ticket = Ticket::create([
            'numero_orden' => 'T-B3-1',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::RESUELTO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitio->id,
        ]);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        return [$ticket, $sup, $tecnico];
    }

    private function imagen(string $nombre = 'foto.jpg', int $ancho = 100, int $alto = 80): UploadedFile
    {
        return UploadedFile::fake()->image($nombre, $ancho, $alto);
    }

    public function test_tecnico_asignado_sube_una_foto_y_se_conservan_original_derivado_y_miniatura(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        $archivo = $this->imagen('mi-foto.jpg');

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$archivo])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $foto = TicketFoto::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame($tecnico->id, $foto->user_id);
        $this->assertNotNull($foto->ruta_original);
        $this->assertNotNull($foto->ruta_miniatura);
        $this->assertNotSame($foto->ruta_original, $foto->ruta);
        Storage::disk('local')->assertExists($foto->ruta_original);
        Storage::disk('local')->assertExists($foto->ruta);
        Storage::disk('local')->assertExists($foto->ruta_miniatura);
        $this->assertSame(hash('sha256', Storage::disk('local')->get($foto->ruta_original)), $foto->hash_sha256);
        $this->assertSame('image/jpeg', $foto->mime);
        $this->assertSame(100, $foto->ancho);
        $this->assertSame(80, $foto->alto);
        $this->assertSame('mi-foto.jpg', $foto->nombre_original);
        $this->assertGreaterThan(0, $foto->tamano_bytes);
        $this->assertSame('pendiente', $foto->drive_estado);
        $this->assertDatabaseHas('ticket_historial', ['ticket_id' => $ticket->id, 'accion' => 'foto', 'user_id' => $tecnico->id]);
        // Nuevo flujo: al subir NO se toca Drive todavia (queda pendiente local).
        Queue::assertNotPushed(SincronizarFotoDrive::class);
        $this->assertSame('pendiente', $foto->fresh()->drive_estado);
    }

    public function test_tecnico_asignado_sube_varias_fotos_en_el_lote(): void
    {
        [$ticket, , $tecnico] = $this->escenario();

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('a.jpg', 100, 80), $this->imagen('b.jpg', 120, 90), $this->imagen('c.jpg', 140, 100)])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $this->assertSame(3, TicketFoto::where('ticket_id', $ticket->id)->count());
    }

    public function test_mismo_archivo_mismo_tecnico_no_duplica_y_otro_tecnico_si_registra(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        $otro = $this->usuario(User::ROLE_TECNICO);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $otro->id]);

        $origen = $this->imagen('dup.jpg');
        $bytes = file_get_contents($origen->getRealPath());
        $nuevoDesdeBytes = function (string $contenido, string $nombre) {
            $f = UploadedFile::fake()->create($nombre, (int) ceil(strlen($contenido) / 1024), 'image/jpeg');
            file_put_contents($f->getRealPath(), $contenido);

            return $f;
        };

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$nuevoDesdeBytes($bytes, 'dup.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$nuevoDesdeBytes($bytes, 'dup.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $this->assertSame(1, TicketFoto::where('ticket_id', $ticket->id)->count());
        $this->assertSame(1, TicketHistorial::where('ticket_id', $ticket->id)->where('accion', 'foto')->count());

        Livewire::actingAs($otro)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$nuevoDesdeBytes($bytes, 'dup.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $this->assertSame(2, TicketFoto::where('ticket_id', $ticket->id)->count());
    }

    public function test_quitar_seleccion_pendiente_no_crea_registros(): void
    {
        [$ticket, , $tecnico] = $this->escenario();

        $componente = Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('a.jpg'), $this->imagen('b.jpg')])
            ->call('quitarPendiente', 'galeria', 0);

        $this->assertCount(1, $componente->get('fotos'));
        $this->assertSame(0, TicketFoto::count());

        $componente
            ->set('fotoCamara', $this->imagen('cam.jpg'))
            ->call('quitarPendiente', 'camara', 0)
            ->assertSet('fotoCamara', null);

        $this->assertSame(0, TicketFoto::count());
    }

    public function test_foto_de_camara_se_incorpora_al_lote(): void
    {
        [$ticket, , $tecnico] = $this->escenario();

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotoCamara', $this->imagen('captura.jpg'))
            ->call('subirFotos')
            ->assertHasNoErrors();

        $this->assertSame(1, TicketFoto::where('ticket_id', $ticket->id)->count());
    }

    public function test_archivo_corrupto_y_no_imagen_son_rechazados(): void
    {
        [$ticket, , $tecnico] = $this->escenario();

        $falsa = UploadedFile::fake()->create('falsa.jpg', 1, 'image/jpeg');
        file_put_contents($falsa->getRealPath(), 'esto no es una imagen');

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$falsa])
            ->call('subirFotos')
            ->assertSet('errorAccion', fn ($v) => $v !== null && $v !== '');

        $this->assertSame(0, TicketFoto::count());
    }

    public function test_limites_individual_lote_cantidad_y_total(): void
    {
        [$ticket, , $tecnico] = $this->escenario();

        // Individual > 10 MB (tamano reportado)
        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('grande.jpg')->size(11000)])
            ->call('subirFotos');
        $this->assertSame(0, TicketFoto::count());

        // Lote > 10 archivos
        $muchas = [];
        for ($i = 0; $i < 11; $i++) {
            $muchas[] = $this->imagen("f{$i}.jpg");
        }
        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', $muchas)
            ->call('subirFotos')
            ->assertSet('errorAccion', fn ($v) => str_contains((string) $v, '10 fotografías'));
        $this->assertSame(0, TicketFoto::count());

        // Lote > 60 MB total (7 x 9 MB reportados)
        $pesadas = [];
        for ($i = 0; $i < 7; $i++) {
            $pesadas[] = $this->imagen("p{$i}.jpg")->size(9216);
        }
        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', $pesadas)
            ->call('subirFotos')
            ->assertSet('errorAccion', fn ($v) => str_contains((string) $v, '60 MB'));
        $this->assertSame(0, TicketFoto::count());
    }

    public function test_imagen_mayor_a_25_megapixeles_es_rechazada_sin_decodificar(): void
    {
        [$ticket, , $tecnico] = $this->escenario();

        // JPEG chico con dimensiones declaradas enormes en el header SOF0:
        // getimagesize las lee sin decodificar el cuerpo.
        $mini = $this->imagen('mini.jpg', 10, 10);
        $bytes = file_get_contents($mini->getRealPath());
        $pos = strpos($bytes, "\xFF\xC0");
        $this->assertNotFalse($pos);
        // SOF0: FF C0 | len(2) | precision(1) | alto(2) | ancho(2)
        $bytes[$pos + 5] = chr(3000 >> 8); $bytes[$pos + 6] = chr(3000 & 0xFF);
        $bytes[$pos + 7] = chr(10000 >> 8); $bytes[$pos + 8] = chr(10000 & 0xFF);
        $huge = UploadedFile::fake()->create('huge.jpg', (int) ceil(strlen($bytes) / 1024) ?: 1, 'image/jpeg');
        file_put_contents($huge->getRealPath(), $bytes);
        $info = getimagesize($huge->getRealPath());
        $this->assertSame([10000, 3000], [(int) $info[0], (int) $info[1]]);

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$huge])
            ->call('subirFotos')
            ->assertSet('resultadoLote', fn ($v) => str_contains((string) ($v[0]['mensaje'] ?? ''), '25 megapíxeles'));

        $this->assertSame(0, TicketFoto::count());
    }

    public function test_supervisor_y_auditor_no_pueden_subir_fotos_pero_admin_si(): void
    {
        [$ticket, $sup, $tecnico] = $this->escenario();
        $admin = $this->usuario(User::ROLE_ADMIN);
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $noAsignado = $this->usuario(User::ROLE_TECNICO);

        // Supervisor y auditor NO pueden subir fotografias.
        foreach ([$sup, $auditor] as $actor) {
            Livewire::actingAs($actor)
                ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
                ->set('fotos', [$this->imagen('x.jpg')])
                ->call('subirFotos')
                ->assertForbidden();
        }

        // El administrador SÍ puede subir fotografias (nuevo permiso otorgado).
        Livewire::actingAs($admin)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('x.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $this->assertSame(1, TicketFoto::where('ticket_id', $ticket->id)->count());
        $this->assertSame($admin->id, TicketFoto::first()->user_id);

        // Tecnico no asignado tampoco puede ver el ticket.
        $this->actingAs($noAsignado)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();
    }

    private function subirUna(Ticket $ticket, User $tecnico): TicketFoto
    {
        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('propia.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        return TicketFoto::where('ticket_id', $ticket->id)->firstOrFail();
    }

    public function test_tecnico_elimina_su_foto_y_queda_registro_historico(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        $foto = $this->subirUna($ticket, $tecnico);
        $rutas = [$foto->ruta_original, $foto->ruta, $foto->ruta_miniatura];

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        $eliminada = $foto->fresh();
        $this->assertNotNull($eliminada->deleted_at);
        $this->assertSame($tecnico->id, $eliminada->deleted_by);
        foreach ($rutas as $ruta) {
            Storage::disk('local')->assertMissing($ruta);
        }
        $this->assertDatabaseHas('ticket_historial', [
            'ticket_id' => $ticket->id,
            'accion' => 'foto_eliminada',
            'user_id' => $tecnico->id,
        ]);
        // La galeria operativa ya no la incluye
        $this->assertSame(0, $ticket->fotos()->count());
    }

    public function test_no_puede_eliminar_foto_ajena_ni_si_ya_no_esta_asignado(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        $foto = $this->subirUna($ticket, $tecnico);
        $otro = $this->usuario(User::ROLE_TECNICO);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $otro->id]);
        $noAsignado = $this->usuario(User::ROLE_TECNICO);

        Livewire::actingAs($otro)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertForbidden();

        Livewire::actingAs($noAsignado)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->assertForbidden();

        $this->assertNull($foto->fresh()->deleted_at);
    }

    public function test_no_puede_eliminar_con_documentacion_completa_ni_con_ticket_cerrado(): void
    {
        [$ticket, $sup, $tecnico] = $this->escenario();
        $foto = $this->subirUna($ticket, $tecnico);

        app(FlujoTicketService::class)->marcarDocumentacion($ticket->fresh(), $sup, Ticket::DOC_COMPLETA);

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertForbidden();

        $this->assertNull($foto->fresh()->deleted_at);

        // Cerrado: primero devolver a pendiente (supervisor) y cerrar por admin
        $admin = $this->usuario(User::ROLE_ADMIN);
        app(FlujoTicketService::class)->cerrar($ticket->fresh(), $admin);

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertForbidden();

        $this->assertNull($foto->fresh()->deleted_at);
    }

    public function test_limpiar_eliminadas_reintenta_borrado_de_archivos_restantes(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        $foto = $this->subirUna($ticket, $tecnico);

        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        // Simular un resto de limpieza: recrear el archivo original
        Storage::disk('local')->put($foto->ruta_original, 'resto');
        $foto->forceFill(['limpieza_pendiente' => true])->save();

        $this->artisan('fotos:limpiar-eliminadas')->assertExitCode(0);

        Storage::disk('local')->assertMissing($foto->ruta_original);
        $this->assertFalse($foto->fresh()->limpieza_pendiente);
    }

    public function test_foto_historica_publica_se_sirve_solo_con_permiso_y_migra_a_privado(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        Storage::disk('public')->put('fotos-tickets/legacy.jpg', 'bytes-legacy');

        $legacy = TicketFoto::create([
            'ticket_id' => $ticket->id,
            'user_id' => $tecnico->id,
            'tipo' => 'foto',
            'ruta' => 'fotos-tickets/legacy.jpg',
        ]);

        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $noAsignado = $this->usuario(User::ROLE_TECNICO);

        $this->actingAs($auditor)
            ->get(route('fotos.archivo', [$legacy, 'derivado']))
            ->assertOk();

        $this->actingAs($noAsignado)
            ->get(route('fotos.archivo', [$legacy, 'derivado']))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('fotos.archivo', [$legacy, 'derivado']))
            ->assertRedirect(route('login'));

        // Dry-run no toca nada
        $this->artisan('fotos:migrar-a-privado --dry-run')->assertExitCode(0);
        $this->assertNull($legacy->fresh()->ruta_original);
        Storage::disk('public')->assertExists('fotos-tickets/legacy.jpg');

        // Migracion real: copia verificada y referencia actualizada; el publico queda
        $this->artisan('fotos:migrar-a-privado')->assertExitCode(0);
        $legacy->refresh();
        $this->assertNotNull($legacy->ruta_original);
        Storage::disk('local')->assertExists($legacy->ruta_original);
        $this->assertSame('bytes-legacy', Storage::disk('local')->get($legacy->ruta_original));
        Storage::disk('public')->assertExists('fotos-tickets/legacy.jpg');
        $this->assertNotNull($legacy->hash_sha256);
    }

    public function test_job_drive_sincroniza_y_respeta_eliminadas(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        $foto = $this->subirUna($ticket, $tecnico);
        Queue::assertNotPushed(SincronizarFotoDrive::class);

        $mock = $this->mock(GoogleDriveService::class);
        $mock->shouldReceive('subirFoto')->once()->andReturn('https://drive.test/foto');

        (new SincronizarFotoDrive($foto->id))->handle($mock);

        $this->assertSame('https://drive.test/foto', $foto->fresh()->drive_url);
        $this->assertSame('sincronizado', $foto->fresh()->drive_estado);

        // Una foto eliminada ya no se sube a Drive
        Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        $mockNunca = $this->mock(GoogleDriveService::class);
        $mockNunca->shouldReceive('subirFoto')->never();

        (new SincronizarFotoDrive($foto->id))->handle($mockNunca);
        $this->assertSame('eliminacion_pendiente', $foto->fresh()->drive_estado);
    }

    public function test_supervisor_puede_eliminar_foto_aun_con_documentacion_completa(): void
    {
        [$ticket, $sup, $tecnico] = $this->escenario();
        $ticket->update(['provincia_codigo' => 'A36']);
        $foto = $this->subirUna($ticket->refresh(), $tecnico);

        app(FlujoTicketService::class)->marcarDocumentacion($ticket->fresh(), $sup, Ticket::DOC_COMPLETA);

        Livewire::actingAs($sup)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        $this->assertNotNull($foto->fresh()->deleted_at);
        $this->assertDatabaseHas('ticket_historial', [
            'ticket_id' => $ticket->id, 'accion' => 'foto_eliminada', 'user_id' => $sup->id,
        ]);
    }

    public function test_admin_puede_eliminar_foto_con_ticket_cerrado(): void
    {
        [$ticket, $sup, $tecnico] = $this->escenario();
        $ticket->update(['provincia_codigo' => 'A36']);
        $foto = $this->subirUna($ticket->refresh(), $tecnico);

        app(FlujoTicketService::class)->marcarDocumentacion($ticket->fresh(), $sup, Ticket::DOC_COMPLETA);
        $admin = $this->usuario(User::ROLE_ADMIN);
        app(FlujoTicketService::class)->cerrar($ticket->fresh(), $admin);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        $this->assertNotNull($foto->fresh()->deleted_at);
    }

    public function test_marcar_completa_crea_carpeta_y_despacha_fotos_pendientes_con_token_resuelto(): void
    {
        [$ticket, $sup, $tecnico] = $this->escenario();
        $ticket->update(['provincia_codigo' => 'A36']);
        $foto = $this->subirUna($ticket->refresh(), $tecnico);
        Queue::fake(); // recongelar tras el alta: contar solo lo despachado al marcar

        $adminToken = $this->usuario(User::ROLE_ADMIN);
        $adminToken->forceFill(['google_refresh_token' => 'token-admin-x'])->save();

        $mock = $this->mock(GoogleDriveService::class);
        $mock->shouldReceive('usuarioTokenEfectivo')->andReturn($adminToken);
        $mock->shouldReceive('crearCarpetaTicket')->once()
            ->with(Mockery::type(Ticket::class), Mockery::any(), Mockery::on(fn ($u) => $u && $u->id === $adminToken->id))
            ->andReturn('https://drive.test/carpeta-flujo');

        app(FlujoTicketService::class)->marcarDocumentacion($ticket->refresh(), $sup, Ticket::DOC_COMPLETA);

        $this->assertSame('https://drive.test/carpeta-flujo', $ticket->fresh()->drive_folder_url);
        Queue::assertPushed(
            SincronizarFotoDrive::class,
            fn ($job) => $job->fotoId === $foto->id && $job->tokenUserId === $adminToken->id
        );
    }

    public function test_marcar_completa_sin_token_avisa_y_no_despacha(): void
    {
        [$ticket, $sup, $tecnico] = $this->escenario();
        $ticket->update(['provincia_codigo' => 'A36']);
        $foto = $this->subirUna($ticket->refresh(), $tecnico);
        Queue::fake();

        $mensajes = [];
        \Illuminate\Support\Facades\Log::listen(function ($event) use (&$mensajes) {
            $mensajes[] = ['nivel' => $event->level, 'mensaje' => $event->message];
        });

        app(FlujoTicketService::class)->marcarDocumentacion($ticket->refresh(), $sup, Ticket::DOC_COMPLETA);

        Queue::assertNotPushed(SincronizarFotoDrive::class);
        $this->assertSame('pendiente', $foto->fresh()->drive_estado);
        $avisos = array_filter($mensajes, fn ($m) => $m['nivel'] === 'warning' && str_contains($m['mensaje'], 'Drive'));
        $this->assertNotEmpty($avisos);
    }

    public function test_subir_foto_con_documentacion_ya_completa_despacha_sincronizacion(): void
    {
        [$ticket, $sup, $tecnico] = $this->escenario();
        $ticket->update(['provincia_codigo' => 'A36', 'drive_folder_url' => 'https://drive.test/carpeta-previa']);
        $adminToken = $this->usuario(User::ROLE_ADMIN);
        $adminToken->forceFill(['google_refresh_token' => 'token-admin-x'])->save();

        app(FlujoTicketService::class)->marcarDocumentacion($ticket->refresh(), $sup, Ticket::DOC_COMPLETA);
        Queue::fake();

        $foto = $this->subirUna($ticket->refresh(), $tecnico);

        Queue::assertPushed(
            SincronizarFotoDrive::class,
            fn ($job) => $job->fotoId === $foto->id && $job->tokenUserId === $adminToken->id
        );
    }

    public function test_nombre_carpeta_area_divide_mantenimiento_y_limpieza(): void
    {
        $servicio = app(GoogleDriveService::class);

        $mantenimiento = Ticket::create([
            'numero_orden' => 'T-AREA-MANT', 'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO, 'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas', 'origen_hoja' => 'MANT (M01PR004)',
        ]);
        $limpieza = Ticket::create([
            'numero_orden' => 'T-AREA-LIMP', 'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO, 'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas', 'origen_hoja' => 'LIMP (M01PR012)',
        ]);

        $this->assertSame('MANTENIMIENTO', $servicio->nombreCarpetaArea($mantenimiento));
        $this->assertSame('LIMPIEZA', $servicio->nombreCarpetaArea($limpieza));
    }

    public function test_servicio_resuelve_token_del_contexto_sin_sesion(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $admin->forceFill(['google_refresh_token' => 'token-secreto-x'])->save();

        $this->assertNull(auth()->user());
        $this->assertSame('token-secreto-x', app(GoogleDriveService::class)->refreshTokenEfectivo($admin));
    }

    public function test_job_sincroniza_con_token_del_resolutor_sin_sesion(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        $adminToken = $this->usuario(User::ROLE_ADMIN);
        $adminToken->forceFill(['google_refresh_token' => 'token-admin-x'])->save();
        $ticket->forceFill(['resuelto_por' => $adminToken->id])->save();

        $foto = $this->subirUna($ticket->fresh(), $tecnico);

        $mock = $this->mock(GoogleDriveService::class);
        $mock->shouldReceive('subirFoto')->once()
            ->with(
                Mockery::type(Ticket::class),
                Mockery::any(),
                Mockery::any(),
                'foto',
                Mockery::on(fn ($u) => $u && $u->id === $adminToken->id)
            )
            ->andReturn('https://drive.test/foto-token');

        auth()->logout();
        (new \App\Jobs\SincronizarFotoDrive($foto->id))->handle($mock);

        $this->assertSame('https://drive.test/foto-token', $foto->fresh()->drive_url);
        $this->assertSame('sincronizado', $foto->fresh()->drive_estado);
    }

    public function test_job_registra_warning_cuando_no_hay_token_configurado(): void
    {
        [$ticket, , $tecnico] = $this->escenario();
        $foto = $this->subirUna($ticket, $tecnico);

        $mensajes = [];
        \Illuminate\Support\Facades\Log::listen(function ($event) use (&$mensajes) {
            $mensajes[] = ['nivel' => $event->level, 'mensaje' => $event->message];
        });

        auth()->logout();
        (new \App\Jobs\SincronizarFotoDrive($foto->id))->handle(app(GoogleDriveService::class));

        $this->assertSame('error', $foto->fresh()->drive_estado);
        $avisos = array_filter($mensajes, fn ($m) => $m['nivel'] === 'warning' && str_contains($m['mensaje'], 'Drive'));
        $this->assertNotEmpty($avisos, 'Debe quedar un warning en el log cuando falta el token de Drive.');
    }

    public function test_preview_seleccionada_muestra_tacho_y_error_de_tamano_en_castellano(): void
    {
        [$ticket, , $tecnico] = $this->escenario();

        $componente = Livewire::actingAs($tecnico)
            ->test(\App\Livewire\DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('preview.jpg')])
            ->assertSee('Quitar foto seleccionada');

        // Una foto de 20 MB supera el maximo de 10 MB por archivo: el error de
        // subida de Livewire debe salir en castellano, no el generico en ingles.
        $grande = UploadedFile::fake()->image('grande.jpg', 100, 80)->size(20480);
        $componente->set('fotos', [$grande])
            ->assertHasErrors(['fotos.0' => 'El archivo supera el máximo de 10 MB.']);
    }
}
