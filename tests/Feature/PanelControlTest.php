<?php

namespace Tests\Feature;

use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelControlTest extends TestCase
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

    private function ticket(string $provincia, ?Sitio $sitio = null): Ticket
    {
        return Ticket::create([
            'numero_orden' => 'T-PC-' . uniqid(),
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'provincia_codigo' => $provincia,
            'sitio_id' => $sitio?->id,
        ]);
    }

    public function test_panel_no_muestra_columna_zonas_ni_tarjeta_progreso_por_zona(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $supervisor = $this->user(User::ROLE_SUPERVISOR, ['name' => 'Sup Panel']);

        $this->actingAs($admin)
            ->get(route('control.index'))
            ->assertOk()
            ->assertSee('Control por supervisor')
            ->assertSee('Sup Panel')
            ->assertDontSee('>Zonas<')
            ->assertDontSee('Progreso por zona');
    }

    public function test_metrica_tickets_del_supervisor_usa_alcance_por_provincia_y_no_por_zona(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $supervisor = $this->user(User::ROLE_SUPERVISOR, ['name' => 'Sup PorRol']);

        // El supervisor tiene asignada una zona (ya no define su alcance de tickets).
        $zona = Zona::create(['nombre' => 'ZN1', 'codigo' => 'ZN1', 'activo' => true]);
        SupervisorZona::create(['supervisor_id' => $supervisor->id, 'zona_id' => $zona->id, 'asignado_en' => now()]);
        $sitioEnSuZona = Sitio::create(['nombre' => 'S1', 'zona_id' => $zona->id, 'provincia_codigo' => 'A32']);
        $sitioOtraZona = Sitio::create(['nombre' => 'S2', 'provincia_codigo' => 'A36']);

        // A36 (provincia operativa segun config/nexo): cuentan, haya sitio o zona o no.
        $this->ticket('A36', $sitioOtraZona);
        $this->ticket('A36');
        // A32 aunque el sitio este en "su" zona: porRol no lo incluye.
        $this->ticket('A32', $sitioEnSuZona);

        $this->actingAs($admin)
            ->get(route('control.index'))
            ->assertOk()
            ->assertViewHas('porSupervisor', function ($porSupervisor) use ($supervisor) {
                $fila = collect($porSupervisor)->firstWhere('nombre', $supervisor->name);

                return $fila !== null && $fila['tickets'] === 2 && ! array_key_exists('zonas', $fila);
            });
    }

    public function test_solo_admin_puede_ver_el_panel_de_control(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tecnico)
            ->get(route('control.index'))
            ->assertForbidden();
    }
}
