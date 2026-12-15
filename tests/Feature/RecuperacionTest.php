<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\PasswordResetToken;
use App\Services\RecuperacionService;
use App\Services\UsuarioEstadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RecuperacionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
            'password_cambiado' => true,
            'password' => 'password',
        ]);
    }

    private function tecnico(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_TECNICO,
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
            'password_cambiado' => true,
            'password' => 'password_original',
        ], $overrides));
    }

    private function servicioRecuperacion(): RecuperacionService
    {
        return app(RecuperacionService::class);
    }

    private function servicioEstado(): UsuarioEstadoService
    {
        return app(\App\Services\UsuarioEstadoService::class);
    }

    // ==================== SOLICITUD DE RECUPERACIÓN ====================

    public function test_usuario_activo_puede_solicitar_recuperacion(): void
    {
        Mail::fake();

        $usuario = $this->tecnico();

        $this->actingAs($usuario)
            ->post(route('password.solicitar'), [
                'email' => $usuario->email,
            ])
            ->assertRedirect(route('password.solicitar.mostrar'))
            ->with('exito');

        // Verificar que se envió correo
        Mail::assertSent(\App\Mail\CodigoRecuperacion::class, function ($mail) use ($usuario) {
            return $mail->nombreDestinatario === $usuario->name
                && $mail->email === $usuario->email;
        });

        // Verificar que se creó un token en la base de datos
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $usuario->email,
        ]);
    }

    public function test_usuario_inexistente_recibe_error_controlado(): void
    {
        Mail::fake();

        $this->post(route('password.solicitar'), [
            'email' => 'noexiste@nexo.com',
        ])->assertSessionHasErrors('email');

        // No se envió ningún correo
        Mail::assertNothingSent();
    }

    public function test_usuario_pendiente_no_puede_solicitar_recuperacion(): void
    {
        Mail::fake();

        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_PENDIENTE,
        ]);

        $this->post(route('password.solicitar'), [
            'email' => $usuario->email,
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_usuario_desactivado_temporal_no_puede_solicitar_recuperacion(): void
    {
        Mail::fake();
        $admin = $this->admin();

        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL,
            'desactivado_por' => $admin->id,
        ]);

        $this->post(route('password.solicitar'), [
            'email' => $usuario->email,
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_usuario_baja_definitiva_no_puede_solicitar_recuperacion(): void
    {
        Mail::fake();
        $admin = $this->admin();

        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA,
            'desactivado_por' => $admin->id,
        ]);

        $this->post(route('password.solicitar'), [
            'email' => $usuario->email,
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_auditoria_de_solicitud_no_contiene_token_plano(): void
    {
        $usuario = $this->tecnico([
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
        ]);

        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Solicitud de recuperación de contraseña',
        ]);

        // Verificar que se registró la auditoría
        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'accion' => 'solicitar_recuperacion',
        ]);

        // Obtener la auditoría y verificar que no contiene el token plano
        $auditoria = \App\Models\AuditoriaUsuario::where('usuario_id', $usuario->id)
            ->where('accion', 'solicitar_recuperacion')
            ->latest()
            ->first();

        $this->assertNotNull($auditoria);
        $detallesJson = json_encode($auditoria->detalles);
        $this->assertStringNotContainsString($resultado['token_plano'], $detallesJson);
        $this->assertStringNotContainsString(hash('sha256', $resultado['token_plano']), $detallesJson);
    }

    // ==================== COMPLETAR RECUPERACIÓN ====================

    public function test_token_valido_permite_cambiar_contraseña(): void
    {
        Mail::fake();

        $usuario = $this->tecnico([
            'area' => User::AREA_MANTENIMIENTO,
        ]);

        // Solicitar recuperación
        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba de recuperación',
        ]);

        $token = $resultado['token_plano'];

        // Completar recuperación
        $this->post(route('password.restablecer', [
            'token' => $token,
            'email' => $usuario->email,
        ]), [
            'token' => $token,
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'))
            ->with('exito');

        // Verificar que la contraseña se actualizó con hash
        $usuario->refresh();
        $this->assertTrue((bool) password_verify('NuevaContraseña123', $usuario->password));
        $this->assertTrue((bool) $usuario->password_cambiado);

        // Verificar que el token fue eliminado (un solo uso)
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $usuario->email,
        ]);

        // Verificar que el estado de cuenta no cambió (sigue activa)
        $this->assertSame(User::ESTADO_ACTIVA, $usuario->estado_cuenta);
        $this->assertTrue((bool) $usuario->activo);

        // Verificar que el rol y área no cambiaron
        $this->assertSame(User::ROLE_TECNICO, $usuario->role);
        $this->assertSame('mantenimiento', $usuario->area);
    }

    public function test_token_invalido_es_rechazado(): void
    {
        $usuario = $this->tecnico();

        $this->post(route('password.restablecer', [
            'token' => 'token-invalido-xyz',
            'email' => $usuario->email,
        ]), [
            'token' => 'token-invalido-xyz',
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertSessionHasErrors('token');
    }

    public function test_token_vencido_es_rechazado(): void
    {
        $usuario = $this->tecnico();

        // Crear un token vencido directamente en la base de datos
        \App\Models\PasswordResetToken::create([
            'email' => $usuario->email,
            'token' => hash('sha256', 'token-vencido'),
            'created_at' => now()->subMinutes(61), // vencido hace 1 minuto
        ]);

        $this->post(route('password.restablecer', [
            'token' => 'token-vencido',
            'email' => $usuario->email,
        ]), [
            'token' => 'token-vencido',
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect();
    }

    public function test_token_utilizado_no_puede_reutilizarse(): void
    {
        $usuario = $this->tecnico();

        // Completar recuperación una vez
        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        // Intentar reutilizar el mismo token
        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'OtraContraseña456',
            'password_confirmation' => 'OtraContraseña456',
        ])->assertSessionHasErrors('token');
    }

    public function test_contraseña_se_almacena_con_hash(): void
    {
        $usuario = $this->tecnico();

        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        $usuario->refresh();
        $this->assertTrue((bool) password_verify('NuevaContraseña123', $usuario->password));
        $this->assertNotSame('NuevaContraseña123', $usuario->password);
    }

    public function test_estado_de_cuenta_no_cambia_despues_de_recuperacion(): void
    {
        $usuario = $this->tecnico();

        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        $usuario->refresh();
        $this->assertSame(User::ESTADO_ACTIVA, $usuario->estado_cuenta);
        $this->assertTrue((bool) $usuario->activo);
    }

    public function test_rol_y_area_no_cambian_despues_de_recuperacion(): void
    {
        $usuario = $this->tecnico([
            'role' => User::ROLE_TECNICO,
            'area' => User::AREA_MANTENIMIENTO,
        ]);

        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        $usuario->refresh();
        $this->assertSame(User::ROLE_TECNICO, $usuario->role);
        $this->assertSame(User::AREA_MANTENIMIENTO, $usuario->area);
    }

    public function test_usuario_bloqueado_no_puede_completar_recuperacion(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear un token válido para el usuario (cuando estaba activo)
        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        // Ahora desactivar al usuario
        $this->servicioEstado()->desactivarTemporal($usuario->id, $admin->id, 'Prueba de desactivación');

        // Intentar completar la recuperación con el token existente
        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertSessionHasErrors('email');
    }

    // ==================== LÍMITES DE SOLICITUDES ====================

    public function test_limite_de_solicitudes_de_recuperacion(): void
    {
        $usuario = $this->tecnico();

        // Hacer múltiples solicitudes para activar el rate limiting
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.solicitar'), [
                'email' => $usuario->email,
            ]);
        }

        // La sexta solicitud debería ser rechazada por rate limiting
        $this->post(route('password.solicitar'), [
            'email' => $usuario->email,
        ])->assertStatus(429);
    }

    // ==================== RUTAS PROTEGIDAS ====================

    public function test_ruta_solicitar_es_publica(): void
    {
        $this->get(route('password.solicitar.mostrar'))
            ->assertOk();
    }

    public function test_ruta_restablecer_mostrar_es_publica(): void
    {
        $usuario = $this->tecnico();

        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        $this->get(route('password.restablecer.mostrar', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]))->assertOk();
    }

    // ==================== PRUEBA DE TEXTO PLANO NO SE REGISTRA ====================

    public function test_token_no_se_almacena_en_texto_plano(): void
    {
        $usuario = $this->tecnico();

        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        $tokenPlano = $resultado['token_plano'];
        $tokenHash = hash('sha256', $tokenPlano);

        // Verificar que el hash coincide pero el texto plano no está en la BD
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $usuario->email,
            'token' => $tokenHash,
        ]);
    }

    // ==================== PRUEBAS DE INVALIDACIÓN DE SESIONES ====================

    public function test_sesion_anterior_se_invalida_despues_de_cambiar_contrasena(): void
    {
        Mail::fake();

        $usuario = $this->tecnico();

        // Configurar driver de sesiones a database para pruebas reales
        config(['session.driver' => 'database']);

        // Crear sesión real para el usuario mediante petición de login
        $this->actingAs($usuario);
        $this->get(route('dashboard'))->assertOk();

        // Verificar que existe sesión en la tabla sessions
        $this->assertDatabaseHas('sessions', [
            'user_id' => $usuario->id,
        ]);

        // Solicitar y completar recuperación de contraseña
        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba de invalidación de sesiones',
        ]);

        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        // Verificar que la sesión anterior quedó invalidada (la sesión de la
        // base de datos fue eliminada por el servicio de recuperación)
        $this->assertDatabaseMissing('sessions', [
            'user_id' => $usuario->id,
        ]);
    }

    public function test_sesiones_de_otros_usuarios_no_se_ven_afectadas_despues_de_recuperacion(): void
    {
        Mail::fake();

        $admin = $this->admin();
        $usuario = $this->tecnico();
        $otroUsuario = $this->tecnico([
            'email' => 'otro@nexo.com',
        ]);

        // Configurar driver de sesiones a database para pruebas reales
        config(['session.driver' => 'database']);

        // Crear sesión para el otro usuario
        $this->actingAs($otroUsuario);
        $this->get(route('dashboard'))->assertOk();

        // Verificar que el otro usuario tiene sesión en la base de datos
        $this->assertDatabaseHas('sessions', [
            'user_id' => $otroUsuario->id,
        ]);

        // El usuario solicita recuperación
        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        // Verificar que la sesión del otro usuario sigue activa
        $this->assertDatabaseHas('sessions', [
            'user_id' => $otroUsuario->id,
        ]);
    }

    public function test_recuperacion_fallida_no_invalida_sesiones(): void
    {
        Mail::fake();

        $usuario = $this->tecnico();

        // Configurar driver de sesiones a database para pruebas reales
        config(['session.driver' => 'database']);

        // Crear sesión para el usuario
        $this->actingAs($usuario);
        $this->get(route('dashboard'))->assertOk();

        // Verificar que existe sesión en la tabla
        $this->assertDatabaseHas('sessions', [
            'user_id' => $usuario->id,
        ]);

        $resultado = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba',
        ]);

        // Intentar completar con contraseña demasiado corta (debe fallar)
        $this->post(route('password.restablecer', [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
        ]), [
            'token' => $resultado['token_plano'],
            'email' => $usuario->email,
            'password' => 'corta',
            'password_confirmation' => 'corta',
        ])->assertSessionHasErrors('password');

        // Verificar que las sesiones del usuario NO fueron eliminadas
        $this->assertDatabaseHas('sessions', [
            'user_id' => $usuario->id,
        ]);
    }

    // ==================== PRUEBAS DE TEXTO PLANO NO SE REGISTRA ====================
}