<?php

namespace Tests\Feature;

use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportacionTest extends TestCase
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

    private function ticket(Sitio $sitio, string $numero): Ticket
    {
        return Ticket::create([
            'numero_orden' => $numero,
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitio->id,
        ]);
    }

    public function test_admin_puede_exportar(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $this->ticket($sitio, 'T-EXP');

        $response = $this->actingAs($this->user(User::ROLE_ADMIN))
            ->get(route('tickets.exportar'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_tecnico_no_puede_exportar(): void
    {
        $this->actingAs($this->user(User::ROLE_TECNICO))
            ->get(route('tickets.exportar'))
            ->assertForbidden();
    }

    public function test_rol_desconocido_no_puede_exportar(): void
    {
        $this->actingAs($this->user('auditor'))
            ->get(route('tickets.exportar'))
            ->assertForbidden();
    }

    public function test_supervisor_con_zona_puede_exportar_y_no_expone_credenciales(): void
    {
        $zona = Zona::create(['nombre' => 'ZP', 'codigo' => 'ZP']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $this->ticket($sitio, 'T-ZP');
        $supervisor = $this->user(User::ROLE_SUPERVISOR);
        SupervisorZona::create([
            'supervisor_id' => $supervisor->id,
            'zona_id' => $zona->id,
        ]);

        $response = $this->actingAs($supervisor)->get(route('tickets.exportar'));

        $response->assertOk();
        $contenido = (string) $response->getContent();
        $this->assertStringNotContainsString('GOOGLE_', $contenido);
        $this->assertStringNotContainsString('REFRESH_TOKEN', $contenido);
    }
}
