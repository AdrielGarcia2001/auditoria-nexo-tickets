<?php

namespace Tests\Feature;

use App\Models\ArticuloInventario;
use App\Models\ConsumibleTicket;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GastosAlcanceTest extends TestCase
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

    private function consumible(Ticket $ticket, string $codigo): void
    {
        $registrador = $this->user(User::ROLE_ADMIN);
        $articulo = ArticuloInventario::create([
            'nombre_articulo' => 'Insumo '.$codigo,
            'codigo' => $codigo,
            'precio_unitario' => 100,
            'stock_actual' => 10,
        ]);
        ConsumibleTicket::create([
            'ticket_id' => $ticket->id,
            'articulo_id' => $articulo->id,
            'cantidad_utilizada' => 1,
            'precio_unitario_momento' => 100,
            'registrado_por' => $registrador->id,
            'consumido_at' => now(),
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

    public function test_supervisor_solo_ve_gastos_de_sus_tickets(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        $sitioPropio = Sitio::create(['nombre' => 'Propio', 'zona_id' => $propia->id, 'provincia_codigo' => 'A36', 'provincia_nombre' => 'FORMOSA']);
        $sitioAjeno = Sitio::create(['nombre' => 'Ajeno', 'zona_id' => $ajena->id, 'provincia_codigo' => 'A44', 'provincia_nombre' => 'CORRIENTES']);
        $this->consumible($this->ticket($sitioPropio, 'T-GP'), 'GP-1');
        $ticketAjeno = $this->ticket($sitioAjeno, 'T-GA');
        $ticketAjeno->update(['provincia_codigo' => 'A44', 'provincia_nombre' => 'CORRIENTES']);
        $this->consumible($ticketAjeno, 'GA-1');
        $supervisor = $this->user(User::ROLE_SUPERVISOR);
        SupervisorZona::create([
            'supervisor_id' => $supervisor->id,
            'zona_id' => $propia->id,
        ]);

        $this->actingAs($supervisor)
            ->get(route('gastos.index'))
            ->assertOk()
            ->assertViewHas('porArticulo', function ($porArticulo) {
                return array_keys($porArticulo) === ['Insumo GP-1']
                    || (count($porArticulo) === 1 && $porArticulo[array_key_first($porArticulo)]['nombre'] === 'Insumo GP-1');
            });
    }

    public function test_admin_ve_todos_los_gastos(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $this->consumible($this->ticket($sitio, 'T-GA'), 'GA-2');

        $this->actingAs($this->user(User::ROLE_ADMIN))
            ->get(route('gastos.index'))
            ->assertOk()
            ->assertViewHas('porArticulo', function ($porArticulo) {
                return count($porArticulo) === 1;
            });
    }

    public function test_tecnico_no_puede_consultar_gastos(): void
    {
        $this->actingAs($this->user(User::ROLE_TECNICO))
            ->get(route('gastos.index'))
            ->assertForbidden();
    }
}
