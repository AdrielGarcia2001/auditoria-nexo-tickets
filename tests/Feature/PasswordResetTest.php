<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\PasswordResetToken;
use App\Services\RecuperacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_TECNICO,
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
            'password_cambiado' => true,
            'password' => 'password_original',
        ]);
    }

    private function servicioRecuperacion(): RecuperacionService
    {
        return app(RecuperacionService::class);
    }

    // ==================== SOLICITUD DE RECUPERACIÓN ====================

    public function test_puede_ver_formulario_de_solicitud(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Restablecer contraseña')
            ->assertSee('Enviar enlace de recuperación')
            ->assertSee('← Volver al inicio de sesión');
    }

    public function test_solicitar_recuperacion_envia_correo_y_mensaje_neutro(): void
    {
        Mail::fake();

        $usuario = $this->usuario();

        $this->post(route('password.request.post'), [
            'email' => $usuario->email,
        ])->assertRedirect(route('password.request'))
          ->with('exito');

        // Se envió el correo de recuperación
        Mail::assertSent(\App\Mail\CodigoRecuperacion::class, function ($mail) use ($usuario) {
            return $mail->nombreDestinatario === $usuario->name
                && $mail->email === $usuario->email;
        });

        // Se generó y almacenó el token (solo su hash)
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $usuario->email,
        ]);
    }

    public function test_solicitar_recuperacion_correo_no_registrado_sigue_mensaje_neutro_y_no_envia_correo(): void
    {
        Mail::fake();

        $this->post(route('password.request.post'), [
            'email' => 'noexiste@nexo.com',
        ])->assertRedirect(route('password.request'))
          ->with('exito');

        // Nunca se revela si el correo existe ni se envía correo
        Mail::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'noexiste@nexo.com',
        ]);
    }

    // ==================== FORMULARIO DE NUEVA CONTRASEÑA ====================

    public function test_formulario_reset_muestra_token_y_email(): void
    {
        $usuario = $this->usuario();

        $token = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba de formulario de restablecimiento',
        ])['token_plano'];

        $this->get(route('password.reset', ['token' => $token]))
            ->assertOk()
            ->assertSee($usuario->email)
            ->assertSee('Guardar nueva contraseña');
    }

    // ==================== RESTABLECIMIENTO EXITOSO ====================

    public function test_restablecer_con_token_valido_actualiza_contrasena_y_permite_login(): void
    {
        Mail::fake();

        $usuario = $this->usuario();

        $token = $this->servicioRecuperacion()->solicitar([
            'email' => $usuario->email,
            'motivo' => 'Prueba de restablecimiento',
        ])['token_plano'];

        $this->post(route('password.reset.store'), [
            'token' => $token,
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'))
          ->with('exito', 'Tu contraseña se actualizó correctamente. Ya podés iniciar sesión.');

        // La contraseña se almacenó con hash
        $usuario->refresh();
        $this->assertTrue((bool) password_verify('NuevaContraseña123', $usuario->password));
        $this->assertTrue((bool) $usuario->password_cambiado);

        // El token se invalidó (un solo uso)
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $usuario->email,
        ]);

        // Se puede iniciar sesión con la nueva contraseña
        $this->post(route('login.post'), [
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
        ])->assertRedirect(route('dashboard'));
    }

    // ==================== RECHAZO DE TOKEN ====================

    public function test_token_invalido_es_rechazado(): void
    {
        $usuario = $this->usuario();

        $this->post(route('password.reset.store'), [
            'token' => 'token-invalido-xyz',
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('password.reset', ['token' => 'token-invalido-xyz']))
          ->withErrors(['token' => 'El token de recuperación es inválido, está vencido o ya fue usado.']);
    }

    public function test_token_vencido_es_rechazado(): void
    {
        $usuario = $this->usuario();

        \App\Models\PasswordResetToken::create([
            'email' => $usuario->email,
            'token' => hash('sha256', 'token-vencido'),
            'created_at' => now()->subMinutes(61), // vencido hace 1 minuto
        ]);

        $this->post(route('password.reset.store'), [
            'token' => 'token-vencido',
            'email' => $usuario->email,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('password.reset', ['token' => 'token-vencido']))
          ->withErrors(['token' => 'El token de recuperación ha vencido.']);
    }
}
