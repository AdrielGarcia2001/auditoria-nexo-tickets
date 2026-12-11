<?php

namespace Tests\Feature;

use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormularioCrearTicketTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
            'password' => 'password',
        ]);
    }

    private function supervisorConZona(Zona $zona): User
    {
        $sup = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $sup->id, 'zona_id' => $zona->id]);

        return $sup;
    }

    private function datosTicket(string $numero, ?int $sitioId = null): array
    {
        return [
            'numero_orden' => $numero,
            'clase_orden' => 'FSMA',
            'fecha_entrada' => now()->toDateString(),
            'texto_breve' => 'Ticket desde formulario',
            'ubicacion' => 'Sitio de prueba',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'prioridad' => '24 horas',
            'sitio_id' => $sitioId,
        ];
    }

    public function test_supervisor_solo_visualiza_sitios_de_sus_zonas(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        Sitio::create(['nombre' => 'Sitio Propio Unico', 'zona_id' => $propia->id]);
        Sitio::create(['nombre' => 'Sitio Ajeno Unico', 'zona_id' => $ajena->id]);
        Sitio::create(['nombre' => 'Sitio Sin Zona Unico']);

        $supervisor = $this->supervisorConZona($propia);

        $this->actingAs($supervisor)
            ->get(route('tickets.crear'))
            ->assertOk()
            ->assertViewHas('sitios', function ($sitios) {
                return $sitios->pluck('nombre')->all() === ['Sitio Propio Unico'];
            })
            ->assertSee('Sitio Propio Unico')
            ->assertDontSee('Sitio Ajeno Unico')
            ->assertDontSee('Sitio Sin Zona Unico')
            ->assertDontSee('— sin sitio —')
            ->assertSee('Sitio de tu zona (obligatorio).');
    }

    public function test_supervisor_sin_zonas_no_visualiza_ningun_sitio(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        Sitio::create(['nombre' => 'Sitio Lejano Unico', 'zona_id' => $zona->id]);

        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);

        $this->actingAs($supervisor)
            ->get(route('tickets.crear'))
            ->assertOk()
            ->assertViewHas('sitios', fn ($sitios) => $sitios->isEmpty())
            ->assertDontSee('Sitio Lejano Unico');
    }

    public function test_administrador_visualiza_todos_y_puede_crear_sin_sitio(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        Sitio::create(['nombre' => 'Sitio Admin Uno', 'zona_id' => $zona->id]);
        Sitio::create(['nombre' => 'Sitio Sin Zona Admin']);

        $admin = $this->usuario(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get(route('tickets.crear'))
            ->assertOk()
            ->assertSee('Sitio Admin Uno')
            ->assertSee('Sitio Sin Zona Admin')
            ->assertSee('— sin sitio —');

        $this->actingAs($admin)
            ->post(route('tickets.crear.store'), $this->datosTicket('T-FORM-ADMIN'))
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', ['numero_orden' => 'T-FORM-ADMIN']);
    }

    public function test_envio_supervisor_con_sitio_autorizado_funciona(): void
    {
        $zona = Zona::create(['nombre' => 'Zona', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio Autorizado', 'zona_id' => $zona->id]);
        $supervisor = $this->supervisorConZona($zona);

        $this->actingAs($supervisor)
            ->post(route('tickets.crear.store'), $this->datosTicket('T-FORM-OK', $sitio->id))
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'numero_orden' => 'T-FORM-OK',
            'sitio_id' => $sitio->id,
        ]);
    }

    public function test_envio_supervisor_sin_sitio_y_con_sitio_ajeno_siguen_rechazados(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        $sitioAjeno = Sitio::create(['nombre' => 'Sitio Ajeno', 'zona_id' => $ajena->id]);
        $supervisor = $this->supervisorConZona($propia);

        $this->actingAs($supervisor)
            ->post(route('tickets.crear.store'), $this->datosTicket('T-FORM-SIN'))
            ->assertForbidden();

        $this->actingAs($supervisor)
            ->post(route('tickets.crear.store'), $this->datosTicket('T-FORM-AJENO', $sitioAjeno->id))
            ->assertForbidden();

        $this->assertDatabaseMissing('tickets', ['numero_orden' => 'T-FORM-SIN']);
        $this->assertDatabaseMissing('tickets', ['numero_orden' => 'T-FORM-AJENO']);
    }

    public function test_tecnico_y_auditor_no_obtienen_acceso_al_formulario(): void
    {
        $this->actingAs($this->usuario(User::ROLE_TECNICO))
            ->get(route('tickets.crear'))
            ->assertForbidden();

        $this->actingAs($this->usuario(User::ROLE_AUDITOR))
            ->get(route('tickets.crear'))
            ->assertForbidden();
    }
}
