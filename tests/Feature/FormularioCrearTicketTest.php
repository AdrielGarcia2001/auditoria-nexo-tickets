<?php

namespace Tests\Feature;

use App\Livewire\ListaTickets;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
            'provincia_nombre' => 'FORMOSA',
            'prioridad' => '24 horas',
            'sitio_id' => $sitioId,
        ];
    }

    public function test_crear_muestra_solo_los_datos_adicionales_permitidos(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        Sitio::create(['nombre' => 'Sitio Propio Unico', 'zona_id' => $propia->id]);
        $supervisor = $this->supervisorConZona($propia);

        $this->actingAs($supervisor)
            ->get(route('tickets.crear'))
            ->assertOk()
            // Permanecen visibles en «Datos adicionales (opcionales)».
            ->assertSee('MDA')
            ->assertSee('Calle')
            ->assertDontSee('for="anio"')
            ->assertDontSee('Año')
            ->assertSee('Comentarios (resolución)')
            // Retirados de la interfaz.
            ->assertDontSee('Grupo planificador')
            ->assertDontSee('Estatus')
            ->assertDontSee('Estado (Excel)')
            ->assertDontSee('Lo resolvió')
            ->assertDontSee('Fecha resolución')
            ->assertDontSee('Área de empresa')
            ->assertDontSee('Comentarios extra')
            ->assertDontSee('for="sitio_id"')
            ->assertDontSee('Sitio Propio Unico')
            ->assertDontSee('Sitio de tu zona (obligatorio).');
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

    public function test_administrador_crea_sin_sitio_y_sin_campos_retirados(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get(route('tickets.crear'))
            ->assertOk()
            ->assertDontSee('for="sitio_id"');

        $this->actingAs($admin)
            ->post(route('tickets.crear.store'), $this->datosTicket('T-FORM-ADMIN'))
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'numero_orden' => 'T-FORM-ADMIN',
            'sitio_id' => null,
            'lo_resolvio' => null,
            'fecha_resolucion' => null,
        ]);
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

    public function test_envio_supervisor_sin_sitio_crea_y_con_sitio_ajeno_sigue_rechazado(): void
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        $sitioAjeno = Sitio::create(['nombre' => 'Sitio Ajeno', 'zona_id' => $ajena->id]);
        $supervisor = $this->supervisorConZona($propia);

        // Sin sitio: permitido, queda null (el campo ya no se muestra).
        $this->actingAs($supervisor)
            ->post(route('tickets.crear.store'), $this->datosTicket('T-FORM-SIN'))
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'numero_orden' => 'T-FORM-SIN',
            'sitio_id' => null,
        ]);

        // Con sitio ajeno informado (manipulacion): sigue rechazado.
        $this->actingAs($supervisor)
            ->post(route('tickets.crear.store'), $this->datosTicket('T-FORM-AJENO', $sitioAjeno->id))
            ->assertForbidden();

        $this->assertDatabaseMissing('tickets', ['numero_orden' => 'T-FORM-AJENO']);
    }

    public function test_crear_muestra_provincia_como_texto_libre_sin_codigos(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->get(route('tickets.crear'))
            ->assertOk()
            ->assertSee('for="provincia_nombre"', false)
            ->assertDontSee('FORMOSA (A36)')
            ->assertDontSee('value="A36"');
    }

    public function test_calle_esta_en_datos_del_ticket_y_no_en_adicionales(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);

        $respuesta = $this->actingAs($admin)->get(route('tickets.crear'))->assertOk();
        $html = $respuesta->getContent();

        $posDatos = strpos($html, 'Datos del ticket');
        $posCalle = strpos($html, 'for="calle"');
        $posAdicionales = strpos($html, 'Datos adicionales');

        $this->assertNotFalse($posDatos);
        $this->assertNotFalse($posCalle);
        $this->assertNotFalse($posAdicionales);
        $this->assertTrue($posDatos < $posCalle && $posCalle < $posAdicionales, 'Calle debe estar entre Datos del ticket y Datos adicionales.');
    }

    public function test_crear_guarda_provincia_desde_el_nombre_y_fecha_de_salida(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        $datos = $this->datosTicket('T-FORM-PROV');
        $datos['provincia_nombre'] = 'chaco';
        $datos['calle'] = 'Belgrano 456';
        $datos['fecha_entrada'] = '2026-04-01';
        $datos['fin_extrema'] = '2026-04-03';

        $this->actingAs($admin)
            ->post(route('tickets.crear.store'), $datos)
            ->assertRedirect();

        $this->assertDatabaseHas('tickets', [
            'numero_orden' => 'T-FORM-PROV',
            'provincia_codigo' => 'A32',
            'provincia_nombre' => 'CHACO',
            'calle' => 'Belgrano 456',
        ]);
        $this->assertSame('2026-04-03', Ticket::where('numero_orden', 'T-FORM-PROV')->firstOrFail()->fin_extrema?->toDateString());
    }

    public function test_crear_rechaza_provincia_invalida_y_salida_anterior_a_la_entrada(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);

        $datos = $this->datosTicket('T-FORM-BAD');
        $datos['provincia_nombre'] = 'NARNIA';
        $this->actingAs($admin)
            ->post(route('tickets.crear.store'), $datos)
            ->assertSessionHasErrors('provincia_nombre');
        $this->assertDatabaseMissing('tickets', ['numero_orden' => 'T-FORM-BAD']);

        $datos = $this->datosTicket('T-FORM-BAD2');
        $datos['fecha_entrada'] = '2026-04-10';
        $datos['fin_extrema'] = '2026-04-01';
        $this->actingAs($admin)
            ->post(route('tickets.crear.store'), $datos)
            ->assertSessionHasErrors('fin_extrema');
        $this->assertDatabaseMissing('tickets', ['numero_orden' => 'T-FORM-BAD2']);
    }

    public function test_filtro_por_tipo_en_listado_correctivo_y_preventivo(): void
    {
        $admin = $this->usuario(User::ROLE_ADMIN);
        Ticket::create([
            'numero_orden' => 'T-TIPO-CORR', 'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO, 'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas', 'texto_breve' => 'Correctivo buscable',
        ]);
        Ticket::create([
            'numero_orden' => 'T-TIPO-PREV', 'clase_orden' => 'FSMC',
            'estado_workflow' => Ticket::NUEVO, 'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas', 'texto_breve' => 'Preventivo buscable',
        ]);

        $componente = Livewire::actingAs($admin)->test(ListaTickets::class);

        $componente->assertSee('Correctivo')
            ->assertSee('Preventivo');

        $componente->set('filtroTipo', 'preventivo')
            ->assertViewHas('tickets', fn ($tickets) => $tickets->contains('numero_orden', 'T-TIPO-PREV')
                && ! $tickets->contains('numero_orden', 'T-TIPO-CORR'));

        $componente->set('filtroTipo', 'correctivo')
            ->assertViewHas('tickets', fn ($tickets) => $tickets->contains('numero_orden', 'T-TIPO-CORR')
                && ! $tickets->contains('numero_orden', 'T-TIPO-PREV'));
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
