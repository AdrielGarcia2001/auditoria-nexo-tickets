<?php

namespace Tests\Feature;

use App\Livewire\DetalleTicket;
use App\Models\ArticuloInventario;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InsumosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        return User::factory()->create([
            'role' => $rol,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    public function test_admin_crea_insumo_con_precio(): void
    {
        $this->actingAs($this->usuario(User::ROLE_ADMIN))
            ->post(route('gastos.insumos.store'), [
                'nombre_articulo' => 'Cinta aisladora',
                'codigo' => 'CIN-01',
                'precio_unitario' => '1500.50',
                'stock_actual' => 10,
                'stock_minimo' => 2,
            ])->assertRedirect();

        $this->assertDatabaseHas('articulos_inventario', [
            'nombre_articulo' => 'Cinta aisladora',
            'codigo' => 'CIN-01',
            'stock_actual' => 10,
        ]);
        $this->assertSame(
            '1500.50',
            (string) ArticuloInventario::where('codigo', 'CIN-01')->first()->precio_unitario
        );
    }

    public function test_valida_precio_y_codigo_duplicado(): void
    {
        ArticuloInventario::create([
            'nombre_articulo' => 'Existente',
            'codigo' => 'DUP-1',
            'precio_unitario' => 100,
            'stock_actual' => 1,
        ]);

        $this->actingAs($this->usuario(User::ROLE_ADMIN))
            ->post(route('gastos.insumos.store'), [
                'nombre_articulo' => 'Nuevo',
                'codigo' => 'DUP-1',
                'precio_unitario' => '',
            ])->assertSessionHasErrors(['codigo', 'precio_unitario']);
    }

    public function test_tecnico_no_puede_crear_insumos(): void
    {
        $this->actingAs($this->usuario(User::ROLE_TECNICO))
            ->post(route('gastos.insumos.store'), [
                'nombre_articulo' => 'Insumo',
                'precio_unitario' => 10,
            ])->assertForbidden();
    }

    public function test_no_registra_consumible_sin_stock_suficiente(): void
    {
        $articulo = ArticuloInventario::create([
            'nombre_articulo' => 'Escaso',
            'codigo' => 'ESC-1',
            'precio_unitario' => 100,
            'stock_actual' => 2,
            'stock_minimo' => 1,
        ]);
        $zona = Zona::create(['nombre' => 'Zona prueba', 'codigo' => 'ZP']);
        $sitio = Sitio::create(['nombre' => 'Sitio prueba', 'zona_id' => $zona->id]);
        $ticket = Ticket::create([
            'numero_orden' => 'T-STOCK',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'sitio_id' => $sitio->id,
        ]);
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create([
            'supervisor_id' => $supervisor->id,
            'zona_id' => $zona->id,
        ]);

        $this->actingAs($supervisor);

        Livewire::test(DetalleTicket::class, ['ticketId' => $ticket->id])
            ->set('articuloId', $articulo->id)
            ->set('cantidad', 5)
            ->call('registrarConsumible')
            ->assertHasErrors('cantidad');

        $this->assertSame(2, $articulo->fresh()->stock_actual);
        $this->assertDatabaseMissing('consumibles_ticket', ['articulo_id' => $articulo->id]);
    }
}
