<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Google\GoogleDriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GoogleTokenSeguridadTest extends TestCase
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

    private function supervisor(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_SUPERVISOR,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    private function tecnico(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_TECNICO,
            'activo' => true,
            'password_cambiado' => true,
        ]);
    }

    public function test_refresh_token_se_almacena_cifrado_en_bd(): void
    {
        $usuario = $this->admin();
        $tokenPlano = 'refresh_token_de_prueba_1234567890abcdef';

        $usuario->google_refresh_token = $tokenPlano;
        $usuario->save();

        // Recargar desde BD para leer el valor crudo de la columna
        $desdeBd = User::find($usuario->id)->getAttributes()['google_refresh_token'];

        $this->assertNotSame($tokenPlano, $desdeBd);
        $this->assertNotEmpty($desdeBd);
    }

    public function test_refresh_token_se_recupera_correctamente_desde_modelo(): void
    {
        $usuario = $this->admin();
        $tokenPlano = 'refresh_token_de_prueba_1234567890abcdef';

        $usuario->google_refresh_token = $tokenPlano;
        $usuario->save();

        $recuperado = User::find($usuario->id)->google_refresh_token;

        $this->assertSame($tokenPlano, $recuperado);
    }

    public function test_google_drive_service_obtiene_token_cifrado(): void
    {
        $usuario = $this->admin();
        $tokenPlano = 'refresh_token_de_prueba_1234567890abcdef';

        $usuario->google_refresh_token = $tokenPlano;
        $usuario->save();

        $this->actingAs($usuario);

        $servicio = app(GoogleDriveService::class);
        $token = $servicio->refreshTokenEfectivo();

        $this->assertSame($tokenPlano, $token);
    }

    public function test_google_drive_service_no_acepta_token_legacy_texto_plano(): void
    {
        $usuario = $this->admin();
        $tokenLegacy = 'token_legacy_en_texto_plano';

        // Insertar directamente en BD saltando el cast 'encrypted' (simulando token previo al cambio)
        DB::table('users')->where('id', $usuario->id)->update(['google_refresh_token' => $tokenLegacy]);

        $this->actingAs($usuario);

        $servicio = app(GoogleDriveService::class);
        $token = $servicio->refreshTokenEfectivo();

        // Un token legacy no debe ser aceptado silenciosamente; se obliga a rotar
        $this->assertNull($token);
    }

    public function test_vista_perfil_no_expone_token_existente(): void
    {
        $usuario = $this->admin();
        $usuario->google_refresh_token = 'token_secreto_existente_12345';
        $usuario->save();

        $response = $this->actingAs($usuario)
            ->get(route('perfil.index'));

        $response->assertOk();
        $this->assertStringNotContainsString('token_secreto_existente_12345', (string) $response->getContent());
        $this->assertStringContainsString('Conectado', (string) $response->getContent());
    }

    public function test_config_google_no_tiene_refresh_token_fallback(): void
    {
        $this->assertNull(config('google.refresh_token'));
    }

    public function test_usuario_sin_autorizacion_no_puede_acceder_a_google_auth(): void
    {
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)
            ->get(route('google.auth'))
            ->assertForbidden();
    }

    public function test_supervisor_puede_acceder_a_google_auth(): void
    {
        $supervisor = $this->supervisor();

        $this->actingAs($supervisor)
            ->get(route('google.auth'))
            ->assertStatus(302); // Redirige a la URL de autorización de Google
    }

    public function test_admin_puede_acceder_a_google_auth(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('google.auth'))
            ->assertStatus(302); // Redirige a la URL de autorización de Google
    }

    public function test_tecnico_no_puede_guardar_token_google(): void
    {
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)
            ->post(route('perfil.google.token'), [
                'google_refresh_token' => 'cualquier_token_de_prueba',
            ])
            ->assertForbidden();
    }

    public function test_modelo_user_no_expone_token_en_serializacion(): void
    {
        $usuario = $this->admin();
        $usuario->google_refresh_token = 'token_secreto_12345';
        $usuario->save();

        $array = $usuario->toArray();

        $this->assertArrayNotHasKey('google_refresh_token', $array);
    }

    public function test_usuario_sin_token_google_tiene_campo_nulo(): void
    {
        $usuario = $this->admin();

        $this->assertNull($usuario->google_refresh_token);
    }
}
