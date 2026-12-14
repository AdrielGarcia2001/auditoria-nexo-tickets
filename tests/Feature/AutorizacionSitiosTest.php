<?php

namespace Tests\Feature;

use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutorizacionSitiosTest extends TestCase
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

    private function supervisorConZona(Zona $zona): User
    {
        $supervisor = $this->user(User::ROLE_SUPERVISOR);
        SupervisorZona::create([
            'supervisor_id' => $supervisor->id,
            'zona_id' => $zona->id,
        ]);

        return $supervisor;
    }

    private function datosTicket(string $numero, ?int $sitioId = null): array
    {
        return [
            'numero_orden' => $numero,
            'clase_orden' => 'FSMA',
            'fecha_entrada' => now()->toDateString(),
            'texto_breve' => 'Ticket de prueba',
            'ubicacion' => 'Sitio de prueba',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'prioridad' => '24 horas',
            'sitio_id' => $sitioId,
        ];
    }

    public function test_supervisor_solo_ve_y_modifica_sitios_de_su_zona(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        $sitioPropio = Sitio::create(['nombre' => 'Propio', 'zona_id' => $propia->id]);
        $sitioAjeno = Sitio::create(['nombre' => 'Ajeno', 'zona_id' => $ajena->id]);
        $supervisor = $this->supervisorConZona($propia);

        $this->actingAs($supervisor);
        $this->get(route('sitios.show', $sitioPropio))->assertOk();
        $this->get(route('sitios.show', $sitioAjeno))->assertForbidden();
        $this->post(route('sitios.tecnicos', $sitioAjeno), ['tecnicos' => []])->assertForbidden();
        $this->post(route('sitios.contrato', $sitioAjeno), ['nombre' => 'Contrato'])->assertForbidden();
    }

    public function test_admin_puede_modificar_cualquier_sitio(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);

        $this->actingAs($this->user(User::ROLE_ADMIN))
            ->post(route('sitios.contrato', $sitio), ['nombre' => 'Contrato'])
            ->assertRedirect();
    }

    public function test_tecnico_no_puede_entrar_en_sitios(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);

        $this->actingAs($this->user(User::ROLE_TECNICO))
            ->get(route('sitios.show', $sitio))
            ->assertForbidden();
    }

    public function test_supervisor_crea_ticket_solo_en_su_zona(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        $sitioPropio = Sitio::create(['nombre' => 'Propio', 'zona_id' => $propia->id]);
        $sitioAjeno = Sitio::create(['nombre' => 'Ajeno', 'zona_id' => $ajena->id]);
        $supervisor = $this->supervisorConZona($propia);

        $this->actingAs($supervisor);
        $this->post(route('tickets.crear.store'), $this->datosTicket('T-PROPIO', $sitioPropio->id))
            ->assertRedirect();
        $this->post(route('tickets.crear.store'), $this->datosTicket('T-AJENO', $sitioAjeno->id))
            ->assertForbidden();
        // Sin sitio: permitido (el campo ya no se muestra en el formulario).
        $this->post(route('tickets.crear.store'), $this->datosTicket('T-SIN-SITIO'))
            ->assertRedirect();
        $this->assertDatabaseHas('tickets', ['numero_orden' => 'T-SIN-SITIO', 'sitio_id' => null]);
    }

    public function test_admin_puede_crear_ticket_sin_sitio(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN))
            ->post(route('tickets.crear.store'), $this->datosTicket('T-ADMIN'))
            ->assertRedirect();
    }

    public function test_admin_puede_crear_sitio_en_cualquier_provincia(): void
    {
        Sitio::create(['nombre' => 'Existente', 'provincia_codigo' => 'A36', 'provincia_nombre' => 'FORMOSA']);

        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get(route('sitios.crear'))
            ->assertOk()
            ->assertSee('FORMOSA');

        $this->actingAs($admin)
            ->post(route('sitios.store'), [
                'nombre' => 'Sitio Nuevo',
                'calle' => 'Calle 1',
                'provincia_codigo' => 'A36',
            ])
            ->assertRedirect(route('sitios.show', Sitio::where('nombre', 'Sitio Nuevo')->firstOrFail()));

        $this->assertDatabaseHas('sitios', [
            'nombre' => 'Sitio Nuevo',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
            'zona_id' => null,
        ]);
    }

    public function test_supervisor_puede_crear_sitio_solo_en_su_provincia(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        Sitio::create(['nombre' => 'En Propia', 'zona_id' => $propia->id, 'provincia_codigo' => 'A36', 'provincia_nombre' => 'FORMOSA']);
        Sitio::create(['nombre' => 'En Ajena', 'zona_id' => $ajena->id, 'provincia_codigo' => 'A44', 'provincia_nombre' => 'CORRIENTES']);
        $supervisor = $this->supervisorConZona($propia);

        $this->actingAs($supervisor)
            ->get(route('sitios.crear'))
            ->assertOk()
            ->assertSee('FORMOSA')
            ->assertDontSee('CORRIENTES');

        // Manipulacion: pedir la provincia ajena aunque exista en el sistema.
        $this->actingAs($supervisor)
            ->post(route('sitios.store'), [
                'nombre' => 'Sitio Manipulado',
                'provincia_codigo' => 'A44',
            ])
            ->assertSessionHasErrors('provincia_codigo');

        $this->assertDatabaseMissing('sitios', ['nombre' => 'Sitio Manipulado']);

        // En su provincia si puede.
        $this->actingAs($supervisor)
            ->post(route('sitios.store'), [
                'nombre' => 'Sitio Propio',
                'provincia_codigo' => 'A36',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sitios', ['nombre' => 'Sitio Propio', 'provincia_codigo' => 'A36']);
    }

    public function test_tecnicos_y_auditor_no_pueden_crear_sitios(): void
    {
        Sitio::create(['nombre' => 'Existente', 'provincia_codigo' => 'A36', 'provincia_nombre' => 'FORMOSA']);

        $cuadrilla = User::factory()->create([
            'role' => User::ROLE_TECNICO, 'area' => 'mantenimiento',
            'activo' => true, 'password_cambiado' => true,
        ]);
        $limpieza = User::factory()->create([
            'role' => User::ROLE_TECNICO, 'area' => 'limpieza',
            'activo' => true, 'password_cambiado' => true,
        ]);

        foreach ([$cuadrilla, $limpieza, $this->user(User::ROLE_AUDITOR)] as $usuario) {
            $this->actingAs($usuario)
                ->get(route('sitios.crear'))
                ->assertForbidden();

            $this->actingAs($usuario)
                ->post(route('sitios.store'), [
                    'nombre' => 'Sitio Prohibido',
                    'provincia_codigo' => 'A36',
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseMissing('sitios', ['nombre' => 'Sitio Prohibido']);
    }
}
