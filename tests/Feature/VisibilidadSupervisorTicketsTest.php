<?php

namespace Tests\Feature;

use App\Livewire\ListaTickets;
use App\Models\Sitio;
use App\Models\SupervisorZona;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zona;
use App\Services\Importacion\ImportadorTickets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class VisibilidadSupervisorTicketsTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'activo' => true,
            'password_cambiado' => true,
        ], $extra));
    }

    private function ticket(array $datos): Ticket
    {
        return Ticket::create(array_merge([
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket de visibilidad',
            'provincia_codigo' => 'A36',
            'provincia_nombre' => 'FORMOSA',
        ], $datos));
    }

    /**
     * Escenario: zona propia con un sitio A36 (deriva la provincia autorizada),
     * zona ajena con sitio A44, y tickets de ambos ambitos.
     *
     * @return array{0: User, 1: User, 2: User, 3: array<string, Ticket>}
     */
    private function escenario(): array
    {
        $propia = Zona::create(['nombre' => 'Propia', 'codigo' => 'ZP']);
        $ajena = Zona::create(['nombre' => 'Ajena', 'codigo' => 'ZA']);
        $sitioPropio = Sitio::create(['nombre' => 'Sitio Formosa', 'zona_id' => $propia->id, 'provincia_codigo' => 'A36', 'provincia_nombre' => 'FORMOSA']);
        $sitioAjena = Sitio::create(['nombre' => 'Sitio Corrientes', 'zona_id' => $ajena->id, 'provincia_codigo' => 'A44', 'provincia_nombre' => 'CORRIENTES']);
        $sitioSinZona = Sitio::create(['nombre' => 'Sitio Sin Zona', 'provincia_codigo' => 'A36', 'provincia_nombre' => 'FORMOSA']);

        $admin = $this->usuario(User::ROLE_ADMIN);
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        SupervisorZona::create(['supervisor_id' => $supervisor->id, 'zona_id' => $propia->id]);

        $tickets = [
            // Creado por el propio supervisor, sin sitio ni tecnicos.
            'propio' => $this->ticket([
                'numero_orden' => 'T-VIS-PROPIO',
                'importado_por' => $supervisor->id,
            ]),
            // Creado por otro usuario (admin), misma provincia.
            'deOtro' => $this->ticket([
                'numero_orden' => 'T-VIS-OTRO',
                'importado_por' => $admin->id,
            ]),
            // Importado por el administrador, sitio sin zona, opcionales vacios.
            'importado' => $this->ticket([
                'numero_orden' => 'T-VIS-IMPORTADO',
                'importado_por' => $admin->id,
                'sitio_id' => $sitioSinZona->id,
                'calle' => null,
                'anio' => null,
                'mda' => null,
            ]),
            // Otra provincia.
            'otraProvincia' => $this->ticket([
                'numero_orden' => 'T-VIS-AJENO',
                'importado_por' => $admin->id,
                'sitio_id' => $sitioAjena->id,
                'provincia_codigo' => 'A44',
                'provincia_nombre' => 'CORRIENTES',
            ]),
        ];

        return [$admin, $supervisor, $sitioPropio, $tickets];
    }

    public function test_supervisor_ve_su_provincia_sin_importar_quien_creo(): void
    {
        [, $supervisor, , $tickets] = $this->escenario();

        $this->actingAs($supervisor);

        Livewire::test(ListaTickets::class)
            ->assertSee('T-VIS-PROPIO')
            ->assertSee('T-VIS-OTRO')
            ->assertSee('T-VIS-IMPORTADO')
            ->assertDontSee('T-VIS-AJENO');

        foreach (['propio', 'deOtro', 'importado'] as $clave) {
            $this->get(route('tickets.show', $tickets[$clave]))->assertOk();
        }
    }

    public function test_supervisor_no_accede_a_otra_provincia_por_url_ni_manipulacion(): void
    {
        [, $supervisor, , $tickets] = $this->escenario();

        $this->actingAs($supervisor);

        $this->get(route('tickets.show', $tickets['otraProvincia']))->assertForbidden();

        // Check-in GPS contra un ticket ajeno: la policy bloquea en servidor.
        $this->post('/gps/check-in', [
            'lat' => -26.18,
            'lng' => -58.17,
            'ticket_id' => $tickets['otraProvincia']->id,
        ])->assertForbidden();
    }

    public function test_dashboard_y_contadores_coinciden_con_el_listado(): void
    {
        [, $supervisor] = $this->escenario();

        $response = $this->actingAs($supervisor)->get(route('dashboard'))->assertOk();

        // Solo los 3 tickets A36 visibles cuentan como nuevos.
        $this->assertSame(3, $response->viewData('stats')['nuevos']);

        $visibles = Ticket::porRol($supervisor)->orderBy('numero_orden')->pluck('numero_orden')->all();
        $this->assertSame(['T-VIS-IMPORTADO', 'T-VIS-OTRO', 'T-VIS-PROPIO'], $visibles);
    }

    public function test_exportacion_del_supervisor_respeta_la_provincia(): void
    {
        [, $supervisor] = $this->escenario();

        $response = $this->actingAs($supervisor)->get(route('tickets.exportar'))->assertOk();

        $ruta = tempnam(sys_get_temp_dir(), 'exp_').'.xlsx';
        file_put_contents($ruta, $response->streamedContent());

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($ruta));
        $texto = '';
        foreach (['xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml'] as $entrada) {
            $contenido = $zip->getFromName($entrada);
            if ($contenido !== false) {
                $texto .= $contenido;
            }
        }
        $zip->close();
        @unlink($ruta);

        $this->assertStringContainsString('T-VIS-PROPIO', $texto);
        $this->assertStringContainsString('T-VIS-IMPORTADO', $texto);
        $this->assertStringNotContainsString('T-VIS-AJENO', $texto);
    }

    public function test_admin_y_auditor_conservan_visibilidad_global_y_tecnico_aislamiento(): void
    {
        [$admin, $supervisor, , $tickets] = $this->escenario();
        $auditor = $this->usuario(User::ROLE_AUDITOR);
        $tecnico = $this->usuario(User::ROLE_TECNICO, ['area' => 'mantenimiento']);
        $tickets['deOtro']->tecnicos()->attach($tecnico->id);

        $this->actingAs($admin)
            ->get(route('tickets.show', $tickets['otraProvincia']))
            ->assertOk();

        $this->actingAs($auditor)
            ->get(route('tickets.show', $tickets['otraProvincia']))
            ->assertOk();

        // Tecnico: solo el suyo asignado dentro de la provincia.
        $this->actingAs($tecnico);
        Livewire::test(ListaTickets::class)
            ->assertSee('T-VIS-OTRO')
            ->assertDontSee('T-VIS-PROPIO')
            ->assertDontSee('T-VIS-AJENO');

        $this->get(route('tickets.show', $tickets['deOtro']))->assertOk();
        $this->get(route('tickets.show', $tickets['propio']))->assertForbidden();
    }

    public function test_supervisor_no_ve_otra_provincia_aunque_la_haya_creado_o_importado(): void
    {
        [, $supervisor, , $tickets] = $this->escenario();

        // Otra provincia, importado por el propio supervisor (con sitio ajeno)
        // y creado por el (sin sitio): ninguna excepcion por autor importa.
        $importadoAjena = $this->ticket([
            'numero_orden' => 'T-VIS-AJENA-IMPOR',
            'importado_por' => $supervisor->id,
            'provincia_codigo' => 'A44',
            'provincia_nombre' => 'CORRIENTES',
        ]);
        $creadoAjena = $this->ticket([
            'numero_orden' => 'T-VIS-AJENA-CREADO',
            'importado_por' => $supervisor->id,
            'provincia_codigo' => 'A44',
            'provincia_nombre' => 'CORRIENTES',
        ]);

        $visibles = Ticket::porRol($supervisor)->pluck('numero_orden')->all();
        $this->assertNotContains('T-VIS-AJENA-IMPOR', $visibles);
        $this->assertNotContains('T-VIS-AJENA-CREADO', $visibles);
        $this->assertContains('T-VIS-PROPIO', $visibles);

        $this->actingAs($supervisor);
        $this->get(route('tickets.show', $importadoAjena))->assertForbidden();
        $this->get(route('tickets.show', $creadoAjena))->assertForbidden();

        // Las delegaciones de view() tampoco abren gestion fuera de la provincia.
        $this->assertFalse(Gate::forUser($supervisor)->allows('update', $importadoAjena));
        $this->assertFalse(Gate::forUser($supervisor)->allows('markDocumentation', $importadoAjena));
        $this->assertFalse(Gate::forUser($supervisor)->allows('viewAuditorias', $importadoAjena));
        $this->assertFalse(Gate::forUser($supervisor)->allows('view', $creadoAjena));

        // Y dentro de su provincia, importado por el o por el admin: visible.
        $this->assertTrue(Gate::forUser($supervisor)->allows('view', $tickets['propio']));
        $this->assertTrue(Gate::forUser($supervisor)->allows('view', $tickets['importado']));
    }

    public function test_supervisor_sin_zonas_ve_solo_formosa_por_configuracion(): void
    {
        // Sin ninguna zona asignada: la autorizacion sale de config/nexo.php.
        $supervisor = $this->usuario(User::ROLE_SUPERVISOR);
        $admin = $this->usuario(User::ROLE_ADMIN);
        $formosa = $this->ticket([
            'numero_orden' => 'T-VIS-FORMOSA',
            'importado_por' => $admin->id,
        ]);
        $chaco = $this->ticket([
            'numero_orden' => 'T-VIS-CHACO',
            'importado_por' => $admin->id,
            'provincia_codigo' => 'A32',
            'provincia_nombre' => 'CHACO',
        ]);

        $this->assertSame(['A36'], $supervisor->provinciasAutorizadas());

        $this->actingAs($supervisor);
        $this->get(route('tickets.show', $formosa))->assertOk();
        $this->get(route('tickets.show', $chaco))->assertForbidden();
        $this->assertSame(['T-VIS-FORMOSA'], Ticket::porRol($supervisor)->pluck('numero_orden')->all());
    }

    public function test_importacion_del_supervisor_respeta_su_provincia(): void
    {
        [, $supervisor, , $tickets] = $this->escenario();
        $importador = app(ImportadorTickets::class);

        $filaAjena = [
            'numero_orden' => 'T-VIS-IMP-AJENA',
            'clase_orden' => 'FSMA',
            'fecha_entrada' => '2026-01-10',
            'texto_breve' => 'Fila de otra provincia',
            'ubicacion' => 'Lugar ajeno',
            'provincia' => 'A33',
            'prioridad' => '24 horas',
        ];
        $resultado = $importador->importar([$filaAjena], $supervisor, 'FORMULARIO');
        $this->assertSame(0, $resultado['importados']);
        $this->assertCount(1, $resultado['fallidos']);
        $this->assertDatabaseMissing('tickets', ['numero_orden' => 'T-VIS-IMP-AJENA']);

        $filaPropia = $filaAjena;
        $filaPropia['numero_orden'] = 'T-VIS-IMP-PROPIA';
        $filaPropia['provincia'] = 'A36';
        $resultado = $importador->importar([$filaPropia], $supervisor, 'FORMULARIO');
        $this->assertSame(1, $resultado['importados']);
        $this->assertDatabaseHas('tickets', ['numero_orden' => 'T-VIS-IMP-PROPIA', 'provincia_codigo' => 'A36']);

        // Y tampoco puede modificar por importacion un ticket ajeno existente.
        $this->expectException(\DomainException::class);
        $importador->aplicarCambios($tickets['otraProvincia'], ['texto_breve' => 'Cambio manipulado'], $supervisor, 'FORMULARIO');
    }
}
