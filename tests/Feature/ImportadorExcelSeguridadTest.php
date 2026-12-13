<?php

namespace Tests\Feature;

use App\Livewire\ImportadorExcel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ImportadorExcelSeguridadTest extends TestCase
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

    /** Crea un archivo de preview JSON en storage con el propietario dado. */
    private function crearPreviewArchivo(string $token, int $usuarioId): void
    {
        $directorio = storage_path('app/imports');
        if (! is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }

        file_put_contents($directorio.'/'.$token.'.json', json_encode([
            'filas' => [],
            'hoja' => 'Hoja1',
            'usuario_id' => $usuarioId,
        ]));
    }

    public function test_admin_puede_acceder_al_importador(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        Livewire::actingAs($admin)
            ->test(ImportadorExcel::class)
            ->assertOk();
    }

    public function test_supervisor_puede_acceder_al_importador(): void
    {
        $supervisor = $this->user(User::ROLE_SUPERVISOR);

        Livewire::actingAs($supervisor)
            ->test(ImportadorExcel::class)
            ->assertOk();
    }

    public function test_tecnico_no_puede_acceder_al_importador(): void
    {
        $tecnico = $this->user(User::ROLE_TECNICO);

        Livewire::actingAs($tecnico)
            ->test(ImportadorExcel::class)
            ->assertForbidden();
    }

    public function test_usuario_no_autenticado_no_puede_acceder_al_importador(): void
    {
        Livewire::test(ImportadorExcel::class)
            ->assertForbidden();
    }

    public function test_usuario_b_no_puede_usar_preview_de_usuario_a_en_importar(): void
    {
        $usuarioA = $this->user(User::ROLE_ADMIN);
        $usuarioB = $this->user(User::ROLE_ADMIN);
        $token = bin2hex(random_bytes(16));

        $this->crearPreviewArchivo($token, $usuarioA->id);

        $livewire = Livewire::actingAs($usuarioB)
            ->test(ImportadorExcel::class);

        $componente = $livewire->instance();
        $componente->tokenPreview = $token;
        $componente->hashArchivo = 'hash-prueba';
        $componente->hojasSeleccionadas = ['Hoja1'];

        $componente->importar();

        $this->assertTrue($componente->getErrorBag()->has('archivo'));
    }

    public function test_usuario_b_no_puede_reiniciar_preview_de_usuario_a(): void
    {
        $usuarioA = $this->user(User::ROLE_ADMIN);
        $usuarioB = $this->user(User::ROLE_ADMIN);
        $token = bin2hex(random_bytes(16));

        $this->crearPreviewArchivo($token, $usuarioA->id);
        $ruta = storage_path('app/imports/'.$token.'.json');

        $livewire = Livewire::actingAs($usuarioB)
            ->test(ImportadorExcel::class);

        $componente = $livewire->instance();
        $componente->tokenPreview = $token;

        $componente->reiniciar();

        // El archivo NO debe haberse eliminado porque el propietario no coincide
        $this->assertFileExists($ruta);
        $this->assertTrue($componente->getErrorBag()->has('archivo'));
    }

    public function test_token_invalido_es_rechazado(): void
    {
        $usuario = $this->user(User::ROLE_ADMIN);

        $livewire = Livewire::actingAs($usuario)
            ->test(ImportadorExcel::class);

        $componente = $livewire->instance();
        $componente->tokenPreview = 'token-invalido-con-mas-de-32-caracteres';

        $componente->reiniciar();

        $this->assertTrue($componente->getErrorBag()->has('archivo'));
    }

    public function test_token_inexistente_es_rechazado(): void
    {
        $usuario = $this->user(User::ROLE_ADMIN);
        $token = bin2hex(random_bytes(16));

        $livewire = Livewire::actingAs($usuario)
            ->test(ImportadorExcel::class);

        $componente = $livewire->instance();
        $componente->tokenPreview = $token;

        $componente->reiniciar();

        $this->assertTrue($componente->getErrorBag()->has('archivo'));
    }

    public function test_token_con_path_traversal_es_rechazado(): void
    {
        $usuario = $this->user(User::ROLE_ADMIN);

        $livewire = Livewire::actingAs($usuario)
            ->test(ImportadorExcel::class);

        $componente = $livewire->instance();
        $componente->tokenPreview = '../../../etc/passwd';

        $componente->reiniciar();

        $this->assertTrue($componente->getErrorBag()->has('archivo'));
    }

    public function test_preview_sin_propietario_es_rechazado(): void
    {
        $usuario = $this->user(User::ROLE_ADMIN);
        $token = bin2hex(random_bytes(16));

        $directorio = storage_path('app/imports');
        if (! is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }
        file_put_contents(
            $directorio.'/'.$token.'.json',
            json_encode(['filas' => [], 'hoja' => 'Hoja1'])
        );

        $livewire = Livewire::actingAs($usuario)
            ->test(ImportadorExcel::class);

        $componente = $livewire->instance();
        $componente->tokenPreview = $token;

        $componente->reiniciar();

        $this->assertTrue($componente->getErrorBag()->has('archivo'));
    }

    public function test_usuario_a_puede_reiniciar_su_propio_preview(): void
    {
        $usuarioA = $this->user(User::ROLE_ADMIN);
        $token = bin2hex(random_bytes(16));

        $this->crearPreviewArchivo($token, $usuarioA->id);
        $ruta = storage_path('app/imports/'.$token.'.json');

        $livewire = Livewire::actingAs($usuarioA)
            ->test(ImportadorExcel::class);

        $componente = $livewire->instance();
        $componente->tokenPreview = $token;

        $componente->reiniciar();

        // El archivo DEBE haberse eliminado porque el propietario coincide
        $this->assertFileDoesNotExist($ruta);
        $this->assertFalse($componente->getErrorBag()->has('archivo'));
    }
}
