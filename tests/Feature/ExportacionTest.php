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

    private function textoDelXlsxDescargado($response): string
    {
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

        return $texto;
    }

    public function test_exportacion_supervisor_solo_formosa_y_admin_todas(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id, 'provincia_codigo' => 'A36', 'provincia_nombre' => 'FORMOSA']);
        $formosa = $this->ticket($sitio, 'T-EXP-A36');
        $chaco = $this->ticket($sitio, 'T-EXP-A32');
        $chaco->update(['provincia_codigo' => 'A32', 'provincia_nombre' => 'CHACO']);
        $corrientes = $this->ticket($sitio, 'T-EXP-A33');
        $corrientes->update(['provincia_codigo' => 'A33', 'provincia_nombre' => 'CORRIENTES']);

        // Supervisor: el Excel solo trae Formosa.
        $textoSupervisor = $this->textoDelXlsxDescargado(
            $this->actingAs($this->user(User::ROLE_SUPERVISOR))->get(route('tickets.exportar'))->assertOk()
        );
        $this->assertStringContainsString('T-EXP-A36', $textoSupervisor);
        $this->assertStringNotContainsString('T-EXP-A32', $textoSupervisor);
        $this->assertStringNotContainsString('T-EXP-A33', $textoSupervisor);

        // Administrador: todas las provincias.
        $textoAdmin = $this->textoDelXlsxDescargado(
            $this->actingAs($this->user(User::ROLE_ADMIN))->get(route('tickets.exportar'))->assertOk()
        );
        $this->assertStringContainsString('T-EXP-A36', $textoAdmin);
        $this->assertStringContainsString('T-EXP-A32', $textoAdmin);
        $this->assertStringContainsString('T-EXP-A33', $textoAdmin);
    }

    public function test_exportacion_conserva_lo_resolvio_y_fecha_resolucion(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $ticket = $this->ticket($sitio, 'T-EXP-RES');
        $ticket->update([
            'lo_resolvio' => 'Juan Tecnico',
            'fecha_resolucion' => '2026-01-15',
        ]);

        $response = $this->actingAs($this->user(User::ROLE_ADMIN))
            ->get(route('tickets.exportar'));
        $response->assertOk();

        $ruta = tempnam(sys_get_temp_dir(), 'exp_').'.xlsx';
        file_put_contents($ruta, $response->streamedContent());

        // El .xlsx es un ZIP: las cadenas viven en sharedStrings.xml (o en la
        // hoja si fueran inline). Se lee el contenedor directamente.
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($ruta));
        $texto = '';
        foreach (['xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml'] as $entrada) {
            $contenidoEntrada = $zip->getFromName($entrada);
            if ($contenidoEntrada !== false) {
                $texto .= $contenidoEntrada;
            }
        }
        $zip->close();
        @unlink($ruta);
        $this->assertStringContainsString('Lo resolvió', $texto);
        $this->assertStringContainsString('Fecha resolución', $texto);
        $this->assertStringContainsString('Juan Tecnico', $texto);
        $this->assertStringContainsString('2026-01-15', $texto);
    }

    public function test_exportar_con_filtro_tipo_solo_incluye_ese_tipo(): void
    {
        $zona = Zona::create(['nombre' => 'ZN', 'codigo' => 'ZN']);
        $sitio = Sitio::create(['nombre' => 'Sitio', 'zona_id' => $zona->id]);
        $prev = $this->ticket($sitio, 'T-EXP-PREV');
        $prev->update(['clase_orden' => 'FSMC', 'tipo' => 'preventivo']);
        $this->ticket($sitio, 'T-EXP-CORR');

        $response = $this->actingAs($this->user(User::ROLE_ADMIN))
            ->get(route('tickets.exportar', ['tipo' => 'preventivo']));
        $response->assertOk();

        $ruta = tempnam(sys_get_temp_dir(), 'exp_').'.xlsx';
        file_put_contents($ruta, $response->streamedContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($ruta));
        $texto = '';
        foreach (['xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml'] as $entrada) {
            $contenidoEntrada = $zip->getFromName($entrada);
            if ($contenidoEntrada !== false) {
                $texto .= $contenidoEntrada;
            }
        }
        $zip->close();
        @unlink($ruta);

        $this->assertStringContainsString('T-EXP-PREV', $texto);
        $this->assertStringNotContainsString('T-EXP-CORR', $texto);
    }
}
