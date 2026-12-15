<?php

namespace Tests\Feature;

use App\Livewire\ImportadorExcel;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

/**
 * Flujo real de "Importar Excel": subir el .xlsx, elegir hojas, cargar la
 * vista previa con el botón explícito y confirmar la importación.
 */
class ImportadorExcelFlujoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    /**
     * Genera un .xlsx real con las hojas indicadas.
     *
     * @param  array<string, array<int, array<int, mixed>>>  $hojas  nombre => filas
     */
    private function crearXlsx(array $hojas): string
    {
        $ruta = sys_get_temp_dir().DIRECTORY_SEPARATOR.'snx_'.uniqid('import_', true).'.xlsx';

        $writer = new XlsxWriter(new XlsxOptions());
        $writer->openToFile($ruta);

        foreach ($hojas as $nombre => $filas) {
            $writer->addNewSheetAndMakeItCurrent()->setName($nombre);
            foreach ($filas as $fila) {
                $writer->addRow(Row::fromValues($fila));
            }
        }

        $writer->close();

        return $ruta;
    }

    private function archivoXlsx(array $hojas): UploadedFile
    {
        $ruta = $this->crearXlsx($hojas);
        $archivo = UploadedFile::fake()->createWithContent(
            'A36-FORMOSA. Tickets. Año 2023.xlsx',
            (string) file_get_contents($ruta),
        );

        @unlink($ruta);

        return $archivo;
    }

    /** @return array<string, array<int, array<int, mixed>>> */
    private function libroEjemplo(): array
    {
        return [
            'Referencias' => [
                ['Provincia', 'Código'],
                ['Formosa', 'A36'],
            ],
            'Tks Correctivos' => [
                ['N° Orden', 'Clase Orden', 'Fecha Entrada', 'Ubicación', 'Estado'],
                ['T-1001', 'FSMA', '2023-05-01', 'Sitio Norte', 'REALIZADO'],
            ],
            'Tks Preventivos' => [
                ['N° Orden', 'Clase Orden', 'Fecha Entrada', 'Ubicación', 'Estado'],
                ['T-1002', 'FSMA', '2023-05-02', 'Sitio Sur', 'PENDIENTE'],
                ['T-1003', 'FSMA', '2023-05-03', 'Sitio Este', 'PENDIENTE'],
            ],
        ];
    }

    public function test_subir_xlsx_no_falla_por_hoja_inexistente_y_preselecciona_las_hojas_de_tickets(): void
    {
        $admin = $this->admin();

        $componente = Livewire::actingAs($admin)
            ->test(ImportadorExcel::class)
            ->upload('archivo', [$this->archivoXlsx($this->libroEjemplo())]);

        // Antes se guardaban los índices de la constante (0,1,2…) en vez de los
        // nombres de hoja, y el preview explotaba con "La hoja '1' no existe".
        $componente->assertHasNoErrors('archivo');

        $this->assertArrayHasKey('Tks Correctivos', $componente->get('hojas'));
        $this->assertArrayHasKey('Tks Preventivos', $componente->get('hojas'));
        $this->assertArrayHasKey('Referencias', $componente->get('hojas'));

        $seleccionadas = $componente->get('hojasSeleccionadas');
        sort($seleccionadas);
        $this->assertSame(['Tks Correctivos', 'Tks Preventivos'], $seleccionadas);

        // El preview quedó cargado automáticamente con las hojas válidas.
        $this->assertNotSame([], $componente->get('columnas'));
        $this->assertSame(3, $componente->get('totalFilas'));
        $this->assertGreaterThan(0, $componente->get('filasMostradas'));

        $componente->assertSee('Cargar vista previa de hojas seleccionadas');
    }

    public function test_boton_cargar_vista_previa_procesa_solo_las_hojas_marcadas(): void
    {
        $admin = $this->admin();

        $componente = Livewire::actingAs($admin)
            ->test(ImportadorExcel::class)
            ->upload('archivo', [$this->archivoXlsx($this->libroEjemplo())])
            ->set('hojasSeleccionadas', ['Tks Preventivos'])
            ->call('cargarPreview')
            ->assertHasNoErrors('archivo');

        $this->assertSame(2, $componente->get('totalFilas'));
        $this->assertSame(['Tks Preventivos'], $componente->get('hojasSeleccionadas'));

        $componente->assertSee('Confirmar e importar');
    }

    public function test_boton_de_preview_sin_hojas_marcadas_avisa_al_usuario(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ImportadorExcel::class)
            ->upload('archivo', [$this->archivoXlsx($this->libroEjemplo())])
            ->set('hojasSeleccionadas', [])
            ->call('cargarPreview')
            ->assertHasErrors('archivo');
    }

    public function test_seleccion_con_valores_invalidos_no_rompe_el_preview(): void
    {
        $admin = $this->admin();

        // Estado heredado de la versión rota: índices numéricos como '1'.
        Livewire::actingAs($admin)
            ->test(ImportadorExcel::class)
            ->upload('archivo', [$this->archivoXlsx($this->libroEjemplo())])
            ->set('hojasSeleccionadas', ['1'])
            ->call('cargarPreview')
            ->assertHasErrors('archivo');
    }

    public function test_importar_confirmado_crea_los_tickets_de_las_hojas_marcadas(): void
    {
        $admin = $this->admin();

        $componente = Livewire::actingAs($admin)
            ->test(ImportadorExcel::class)
            ->upload('archivo', [$this->archivoXlsx($this->libroEjemplo())])
            ->set('hojasSeleccionadas', ['Tks Correctivos', 'Tks Preventivos'])
            ->call('cargarPreview')
            ->assertHasNoErrors('archivo')
            ->call('importar')
            ->assertHasNoErrors('archivo');

        $this->assertSame(3, Ticket::count());
        $this->assertDatabaseHas('tickets', ['numero_orden' => 'T-1001', 'ubicacion' => 'Sitio Norte']);
        $this->assertDatabaseHas('tickets', ['numero_orden' => 'T-1002', 'ubicacion' => 'Sitio Sur']);
        $this->assertDatabaseHas('tickets', ['numero_orden' => 'T-1003', 'ubicacion' => 'Sitio Este']);

        $resultado = $componente->get('resultado');
        $this->assertIsArray($resultado);
        $this->assertSame(3, $resultado['importados']);
        $this->assertSame([], $resultado['fallidos']);
        $this->assertNull($componente->get('tokenPreview'));

        // "Importar otra hoja" debe poder reiniciar sin errores tras importar.
        $componente->call('reiniciar')->assertHasNoErrors('archivo');
        $this->assertSame([], $componente->get('hojas'));
    }
}
