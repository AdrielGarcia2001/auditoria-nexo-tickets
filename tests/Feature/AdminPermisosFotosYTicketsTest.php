<?php

namespace Tests\Feature;

use App\Livewire\DetalleTicket;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\TicketFoto;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPermisosFotosYTicketsTest extends TestCase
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

    private function imagen(string $nombre = 'foto.jpg', int $ancho = 100, int $alto = 80): UploadedFile
    {
        return UploadedFile::fake()->image($nombre, $ancho, $alto);
    }

    private function ticketConSitio(string $numero, ?int $sitioId = null): Ticket
    {
        return Ticket::create([
            'numero_orden' => $numero,
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket para pruebas de admin',
            'sitio_id' => $sitioId,
        ]);
    }

    // ==================== CREAR TICKETS ====================

    public function test_admin_puede_acceder_al_formulario_sin_selector_de_sitio(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        Sitio::create(['nombre' => 'Sitio Con Zona', 'zona_id' => $zona->id]);
        Sitio::create(['nombre' => 'Sitio Sin Zona']);

        $admin = $this->usuario(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get(route('tickets.crear'))
            ->assertOk()
            ->assertDontSee('Sitio Con Zona')
            ->assertDontSee('Sitio Sin Zona')
            ->assertDontSee('— sin sitio —')
            ->assertDontSee('for="sitio_id"');
    }

    public function test_admin_puede_crear_ticket_sin_sitio(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->post(route('tickets.crear.store'), [
                'numero_orden' => 'T-ADMIN-1',
                'clase_orden' => 'FSMA',
                'fecha_entrada' => now()->toDateString(),
                'texto_breve' => 'Ticket creado por admin',
                'ubicacion' => 'Lugar de prueba',
                'provincia_codigo' => 'A36',
                'provincia_nombre' => 'FORMOSA',
                'prioridad' => '24 horas',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'numero_orden' => 'T-ADMIN-1',
            'sitio_id' => null,
            'importado_por' => $admin->id,
        ]);
    }

    public function test_admin_puede_crear_ticket_con_sitio(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio Admin', 'zona_id' => $zona->id]);
        $admin = $this->usuario(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->post(route('tickets.crear.store'), [
                'numero_orden' => 'T-ADMIN-2',
                'clase_orden' => 'FSMA',
                'fecha_entrada' => now()->toDateString(),
                'texto_breve' => 'Ticket con sitio',
                'ubicacion' => 'Lugar',
                'sitio_id' => $sitio->id,
                'provincia_codigo' => 'A36',
                'provincia_nombre' => 'FORMOSA',
                'prioridad' => '24 horas',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'numero_orden' => 'T-ADMIN-2',
            'sitio_id' => $sitio->id,
        ]);
    }

    // ==================== SUBIR FOTOS COMO ADMIN ====================

    public function test_admin_puede_subir_foto_a_ticket_incluso_sin_estar_asignado_como_tecnico(): void
    {
        $ticket = $this->ticketConSitio('T-FOTO-ADMIN');
        $admin = $this->usuario(User::ROLE_ADMIN);
        $archivo = $this->imagen('admin-foto.jpg');

        Livewire::actingAs($admin)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$archivo])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $foto = TicketFoto::where('ticket_id', $ticket->id)->firstOrFail();
        $this->assertSame($admin->id, $foto->user_id);
        $this->assertSame('admin-foto.jpg', $foto->nombre_original);
        $this->assertNotNull($foto->ruta_original);
        Storage::disk('local')->assertExists($foto->ruta_original);
        $this->assertDatabaseHas('ticket_historial', [
            'ticket_id' => $ticket->id,
            'accion' => 'foto',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_puede_subir_varias_fotos_en_lote(): void
    {
        $ticket = $this->ticketConSitio('T-FOTO-LOTE');
        $admin = $this->usuario(User::ROLE_ADMIN);

        Livewire::actingAs($admin)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('a.jpg', 100, 80), $this->imagen('b.jpg', 120, 90)])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $this->assertSame(2, TicketFoto::where('ticket_id', $ticket->id)->count());
    }

    // ==================== ELIMINAR FOTOS COMO ADMIN ====================

    public function test_admin_puede_eliminar_foto_de_otro_usuario(): void
    {
        $ticket = $this->ticketConSitio('T-ELIM-ADMIN');
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        Livewire::actingAs($tecnico)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('tecnico-foto.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $foto = TicketFoto::where('ticket_id', $ticket->id)->firstOrFail();
        $rutas = [$foto->ruta_original, $foto->ruta, $foto->ruta_miniatura];

        $admin = $this->usuario(User::ROLE_ADMIN);

        Livewire::actingAs($admin)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        $eliminada = $foto->fresh();
        $this->assertNotNull($eliminada->deleted_at);
        $this->assertSame($admin->id, $eliminada->deleted_by);
        foreach ($rutas as $ruta) {
            Storage::disk('local')->assertMissing($ruta);
        }
        $this->assertDatabaseHas('ticket_historial', [
            'ticket_id' => $ticket->id,
            'accion' => 'foto_eliminada',
            'user_id' => $admin->id,
        ]);
    }

    public function test_admin_puede_eliminar_foto_cuando_documentacion_esta_pendiente_y_ticket_no_cerrado(): void
    {
        $ticket = $this->ticketConSitio('T-ELIM-PENDIENTE');
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        Livewire::actingAs($tecnico)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('foto.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $foto = TicketFoto::where('ticket_id', $ticket->id)->firstOrFail();
        $admin = $this->usuario(User::ROLE_ADMIN);

        Livewire::actingAs($admin)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        $this->assertNotNull($foto->fresh()->deleted_at);
        $this->assertSame($admin->id, $foto->fresh()->deleted_by);
    }

    public function test_admin_puede_eliminar_foto_si_ticket_esta_cerrado(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $ticket = $this->ticketConSitio('T-ELIM-CERRADO');
        $ticket->estado_workflow = Ticket::CERRADO;
        $ticket->cerrado_por = $admin->id;
        $ticket->cerrado_at = now();
        $ticket->save();

        $tecnico = $this->usuario(User::ROLE_TECNICO);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        Livewire::actingAs($tecnico)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('foto.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $foto = TicketFoto::where('ticket_id', $ticket->id)->firstOrFail();

        Livewire::actingAs($admin)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        $this->assertNotNull($foto->fresh()->deleted_at);
    }

    public function test_admin_puede_eliminar_foto_si_documentacion_esta_completa(): void
    {
        $ticket = $this->ticketConSitio('T-ELIM-DOC');
        $tecnico = $this->usuario(User::ROLE_TECNICO);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tecnico->id]);

        Livewire::actingAs($tecnico)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('fotos', [$this->imagen('foto.jpg')])
            ->call('subirFotos')
            ->assertHasNoErrors();

        $foto = TicketFoto::where('ticket_id', $ticket->id)->firstOrFail();

        // Documentacion marcada como COMPLETA
        $ticket->documentacion_estado = Ticket::DOC_COMPLETA;
        $ticket->save();

        $admin = $this->usuario(User::ROLE_ADMIN);

        Livewire::actingAs($admin)
            ->test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->call('eliminarFoto', $foto->id)
            ->assertHasNoErrors();

        $this->assertNotNull($foto->fresh()->deleted_at);
    }
}
