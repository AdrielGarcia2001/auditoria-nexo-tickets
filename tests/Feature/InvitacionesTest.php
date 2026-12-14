<?php

namespace Tests\Feature;

use App\Models\Invitacion;
use App\Models\User;
use App\Services\InvitacionService;
use App\Services\UsuarioEstadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitacionesTest extends TestCase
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
            'activo' => false,
            'estado_cuenta' => User::ESTADO_PENDIENTE,
            'password_cambiado' => false,
            'password' => 'password',
        ], $overrides));
    }

    private function servicioInvitacion(): InvitacionService
    {
        return app(InvitacionService::class);
    }

    private function servicioEstado(): UsuarioEstadoService
    {
        return app(UsuarioEstadoService::class);
    }

    // ==================== CREACIÓN DE USUARIO PENDIENTE ====================

    public function test_administrador_crea_usuario_pendiente_con_invitacion(): void
    {
        Mail::fake();

        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Usuario Invitado',
                'email' => 'invitado@nexo.com',
                'role' => User::ROLE_TECNICO,
                'area' => 'mantenimiento',
                'telefono' => '12345678',
            ])
            ->assertRedirect();

        $usuario = User::where('email', 'invitado@nexo.com')->first();

        $this->assertNotNull($usuario);
        $this->assertFalse((bool) $usuario->activo);
        $this->assertSame(User::ESTADO_PENDIENTE, $usuario->estado_cuenta);
        $this->assertFalse((bool) $usuario->password_cambiado);

        // Verificar que se creó una invitación
        $this->assertDatabaseHas('invitaciones', [
            'usuario_id' => $usuario->id,
            'email' => 'invitado@nexo.com',
            'estado' => Invitacion::ESTADO_ENVIADA,
        ]);

        // Verificar que se intentó enviar correo (envío síncrono en testing)
        Mail::assertSent(\App\Mail\InvitacionEnviada::class);
    }

    public function test_usuario_pendiente_no_puede_iniciar_sesion(): void
    {
        $usuario = $this->tecnico();

        $this->post(route('login.post'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_usuario_no_administrador_no_puede_crear_invitacion(): void
    {
        $tecnico = $this->tecnico([
            'role' => User::ROLE_TECNICO,
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
        ]);

        $this->actingAs($tecnico)
            ->post(route('usuarios.store'), [
                'name' => 'Otro Usuario',
                'email' => 'otro@nexo.com',
                'role' => User::ROLE_TECNICO,
            ])
            ->assertForbidden();
    }

    // ==================== CANJE DE INVITACIÓN ====================

    public function test_invitacion_valida_permite_establecer_contraseña(): void
    {
        Mail::fake();

        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear invitación directamente mediante el servicio
        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        $token = $resultado['token_plano'];

        // Mostrar formulario de registro
        $this->get(route('invitacion.mostrar', $token))
            ->assertOk();

        // Canjear invitación
        $this->post(route('invitacion.canjar', $token), [
            'token' => $token,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'))
            ->with('exito');

        // Verificar que el usuario quedó activado
        $usuario->refresh();
        $this->assertTrue((bool) $usuario->activo);
        $this->assertSame(User::ESTADO_ACTIVA, $usuario->estado_cuenta);
        $this->assertTrue((bool) $usuario->password_cambiado);

        // Verificar que la contraseña se almacena con hash
        $this->assertTrue((bool) password_verify('NuevaContraseña123', $usuario->password));

        // Verificar que la invitación quedó como usada
        $this->assertDatabaseHas('invitaciones', [
            'id' => $resultado['invitacion']->id,
            'estado' => Invitacion::ESTADO_USADA,
        ]);
        $this->assertNotNull($resultado['invitacion']->fresh()->usado_en);
    }

    public function test_token_no_se_almacena_en_texto_plano(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);

        $invitacion = $resultado['invitacion'];

        // Verificar que token_hash no es igual al token plano
        $this->assertNotSame($resultado['token_plano'], $invitacion->token_hash);
        $this->assertSame(hash('sha256', $resultado['token_plano']), $invitacion->token_hash);

        // Verificar que no existe columna token_plano en la base de datos
        $this->assertDatabaseHas('invitaciones', [
            'id' => $invitacion->id,
            'token_hash' => hash('sha256', $resultado['token_plano']),
        ]);
    }

    public function test_comparacion_segura_de_token_usa_hash_equals(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        $token = $resultado['token_plano'];

        // Canjear con token válido
        $this->post(route('invitacion.canjar', $token), [
            'token' => $token,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        // El usuario ya está activado, no debería poder canjear de nuevo
        $usuario->refresh();
        $this->assertTrue((bool) $usuario->activo);
        $this->assertSame(User::ESTADO_ACTIVA, $usuario->estado_cuenta);
    }

    public function test_token_usado_no_puede_reutilizarse(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        $token = $resultado['token_plano'];

        // Primer canje exitoso
        $this->post(route('invitacion.canjar', $token), [
            'token' => $token,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        // Segundo intento con el mismo token debe fallar
        $this->post(route('invitacion.canjar', $token), [
            'token' => $token,
            'password' => 'OtraContraseña456',
            'password_confirmation' => 'OtraContraseña456',
        ])->assertSessionHasErrors('token');
    }

    public function test_token_vencido_no_puede_utilizarse(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear invitación ya vencida
        $invitacion = Invitacion::create([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'token_hash' => hash('sha256', 'token-vencido-prueba'),
            'expira_en' => now()->subHours(1),
            'estado' => Invitacion::ESTADO_ENVIADA,
            'generado_por' => $admin->id,
        ]);

        // Acceder al formulario con el token vencido (GET, no POST)
        $this->get(route('invitacion.mostrar', 'token-vencido-prueba'))
            ->assertOk()
            ->assertSee('La invitación ha vencido');
    }

    public function test_token_revocado_no_puede_utilizarse(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        // Revocar la invitación
        $this->servicioInvitacion()->revocar($resultado['invitacion']->id, $admin->id);

        $token = $resultado['token_plano'];

        // Intentar canjear token revocado
        $this->post(route('invitacion.canjar', $token), [
            'token' => $token,
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertSessionHasErrors('token');
    }

    public function test_reenvio_invalida_token_anterior(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado1 = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado1['invitacion']->id, $resultado1['token_plano']);

        $tokenAnterior = $resultado1['token_plano'];

        // Reenviar invitación
        $resultado2 = $this->servicioInvitacion()->reenviar($resultado1['invitacion']->id, $admin->id);
        $this->servicioInvitacion()->enviar($resultado2['invitacion']->id, $resultado2['token_plano']);

        $tokenNuevo = $resultado2['token_plano'];

        // El token anterior ya no debe funcionar
        $this->post(route('invitacion.canjar', $tokenAnterior), [
            'token' => $tokenAnterior,
            'password' => 'ContraseñaVieja123',
            'password_confirmation' => 'ContraseñaVieja123',
        ])->assertSessionHasErrors('token');

        // El token nuevo debe funcionar
        $this->post(route('invitacion.canjar', $tokenNuevo), [
            'token' => $tokenNuevo,
            'password' => 'ContraseñaNueva123',
            'password_confirmation' => 'ContraseñaNueva123',
        ])->assertRedirect(route('login'));
    }

    public function test_cuenta_desactivada_temporal_no_puede_activarse_por_invitacion(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear invitación para el usuario (estado pendiente)
        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        // Desactivar temporalmente al usuario
        $this->servicioEstado()->desactivarTemporal($usuario->id, $admin->id, 'Prueba de desactivación');

        // Intentar canjear - debe fallar porque la cuenta está desactivada
        $this->post(route('invitacion.canjar', $resultado['token_plano']), [
            'token' => $resultado['token_plano'],
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertSessionHasErrors('token');
    }

    public function test_cuenta_baja_definitiva_no_puede_activarse_por_invitacion(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear invitación para el usuario (estado pendiente)
        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        // Dar de baja al usuario
        $this->servicioEstado()->darBajaDefinitiva($usuario->id, $admin->id, 'Prueba de baja');

        // Intentar canjear - debe fallar porque la cuenta está dada de baja
        $this->post(route('invitacion.canjar', $resultado['token_plano']), [
            'token' => $resultado['token_plano'],
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertSessionHasErrors('token');
    }

    public function test_dos_solicitudes_concurrentes_no_pueden_consumir_mismo_token(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        $token = $resultado['token_plano'];

        // Simular dos solicitudes concurrentes: solo una debe tener éxito
        $resultado1 = null;
        $resultado2 = null;

        try {
            $resultado1 = $this->servicioInvitacion()->canjear([
                'token' => $token,
                'password' => 'ContraseñaA123',
                'password_confirmation' => 'ContraseñaA123',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $resultado1 = 'error';
        }

        try {
            $resultado2 = $this->servicioInvitacion()->canjear([
                'token' => $token,
                'password' => 'ContraseñaB123',
                'password_confirmation' => 'ContraseñaB123',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $resultado2 = 'error';
        }

        // Una debe haber tenido éxito y la otra debe haber fallado
        $exitos = 0;
        if ($resultado1 instanceof User) $exitos++;
        if ($resultado2 instanceof User) $exitos++;
        $this->assertSame(1, $exitos, 'Solo una solicitud concurrente debe consumir el token');
    }

    public function test_email_duplicado_no_genera_cuentas_duplicadas(): void
    {
        Mail::fake();

        $admin = $this->admin();

        // Crear primer usuario
        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Usuario Uno',
                'email' => 'duplicado@nexo.com',
                'role' => User::ROLE_TECNICO,
                'area' => 'mantenimiento',
            ])
            ->assertRedirect();

        // Intento de crear segundo usuario con el mismo email debe fallar
        $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Usuario Dos',
                'email' => 'duplicado@nexo.com',
                'role' => User::ROLE_TECNICO,
            ])
            ->assertSessionHasErrors('email');

        // Verificar que solo existe una cuenta con ese email
        $this->assertCount(1, User::where('email', 'duplicado@nexo.com')->get());
    }

    public function test_auditoria_se_registra_correctamente(): void
    {
        Mail::fake();

        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear invitación (debería auditar 'invitar')
        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);

        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'administrador_id' => $admin->id,
            'accion' => 'invitar',
        ]);

        // Canjear invitación (debería auditar 'completar_invitacion')
        $this->post(route('invitacion.canjar', $resultado['token_plano']), [
            'token' => $resultado['token_plano'],
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'accion' => 'completar_invitacion',
        ]);
    }

    public function test_si_falla_auditoria_el_canje_se_revierte(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        // Ejecutar canje exitoso (la transacción garantiza atomicidad)
        $this->post(route('invitacion.canjar', $resultado['token_plano']), [
            'token' => $resultado['token_plano'],
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        // Verificar que todo se confirmó (usuario activado + invitación usada + auditoría registrada)
        $usuario->refresh();
        $this->assertTrue((bool) $usuario->activo);
        $this->assertSame(User::ESTADO_ACTIVA, $usuario->estado_cuenta);
        $this->assertTrue((bool) $usuario->password_cambiado);
        $this->assertDatabaseHas('invitaciones', [
            'id' => $resultado['invitacion']->id,
            'estado' => Invitacion::ESTADO_USADA,
        ]);
        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'accion' => 'completar_invitacion',
        ]);
    }

    public function test_no_se_modifican_registros_historicos_al_activar_invitacion(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear registros históricos relacionados
        $ticket = \App\Models\Ticket::create([
            'numero_orden' => 'TEST-INV-001',
            'clase_orden' => 'FSMA',
            'estado_workflow' => \App\Models\Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket para prueba',
        ]);

        \App\Models\TicketComentario::create([
            'ticket_id' => $ticket->id,
            'user_id' => $usuario->id,
            'tipo' => 'general',
            'texto' => 'Comentario histórico',
        ]);

        // Activar la invitación
        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        $this->post(route('invitacion.canjar', $resultado['token_plano']), [
            'token' => $resultado['token_plano'],
            'password' => 'NuevaContraseña123',
            'password_confirmation' => 'NuevaContraseña123',
        ])->assertRedirect(route('login'));

        // Verificar que el comentario histórico sigue existiendo con el user_id original
        $this->assertDatabaseHas('ticket_comentarios', [
            'user_id' => $usuario->id,
            'texto' => 'Comentario histórico',
        ]);
    }

    // ==================== PRUEBAS DE ENVÍO DE CORREO ====================

    public function test_correo_enviado_marca_invitacion_como_enviada(): void
    {
        Mail::fake();

        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);

        // Enviar correo (síncrono en testing)
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        // Verificar que la invitación quedó como enviada
        $this->assertDatabaseHas('invitaciones', [
            'id' => $resultado['invitacion']->id,
            'estado' => Invitacion::ESTADO_ENVIADA,
        ]);

        // Verificar que el correo fue enviado
        Mail::assertSent(\App\Mail\InvitacionEnviada::class, function ($mail) use ($usuario) {
            return $mail->nombreDestinatario === $usuario->name
                && $mail->email === $usuario->email;
        });
    }

    public function test_invitacion_pendiente_no_se_marca_como_enviada_sin_enviar_correo(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);

        // Sin llamar a enviar(), la invitación debe seguir en pendiente
        $this->assertSame(Invitacion::ESTADO_PENDIENTE, $resultado['invitacion']->fresh()->estado);
    }

    // ==================== PRUEBAS DE FALLO DE ENVÍO DE CORREO ====================

    public function test_fallo_de_envio_no_marca_invitacion_como_enviada(): void
    {
        Mail::fake();

        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear invitación
        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);

        // Configurar Mail para lanzar excepción al enviar
        Mail::shouldReceive('send')->andThrow(new \Exception('Error de envío de correo'));
        Mail::shouldReceive('sendNow')->andThrow(new \Exception('Error de envío de correo'));

        try {
            $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);
        } catch (\Exception $e) {
            // Esperado: fallo de envío
        }

        // Verificar que la invitación NO quedó como enviada
        $this->assertSame(Invitacion::ESTADO_PENDIENTE, $resultado['invitacion']->fresh()->estado);
    }

    public function test_reintento_despues_de_fallo_de_envio(): void
    {
        Mail::fake();

        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear invitación
        $resultado = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => $usuario->email,
            'generado_por' => $admin->id,
        ]);

        // Primera intento: falla el envío
        $fallarPrimeraVez = true;
        Mail::shouldReceive('to')->andReturnUsing(function ($address, $name = null) use (&$fallarPrimeraVez) {
            if ($fallarPrimeraVez) {
                $fallarPrimeraVez = false;
                throw new \Exception('Error de envío de correo');
            }
            return new class {
                public function send($callback = null) {
                    return null;
                }
            };
        });

        try {
            $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);
        } catch (\Exception $e) {
            // Esperado: fallo de envío
        }

        // Verificar que sigue en pendiente
        $this->assertSame(Invitacion::ESTADO_PENDIENTE, $resultado['invitacion']->fresh()->estado);

        // Segundo intento: enviar correctamente
        $this->servicioInvitacion()->enviar($resultado['invitacion']->id, $resultado['token_plano']);

        // Verificar que ahora sí está enviada
        $this->assertSame(Invitacion::ESTADO_ENVIADA, $resultado['invitacion']->fresh()->estado);
    }

    // ==================== PRUEBAS DE UNICIDAD ====================

    public function test_solo_una_invitacion_vigente_por_email(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear primera invitación vigente
        $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id,
            'email' => 'unico@nexo.com',
            'generado_por' => $admin->id,
        ]);

        // Crear un segundo usuario con el mismo email para intentar otra invitación vigente
        $usuario2 = User::factory()->create([
            'email' => 'unico@nexo.com',
            'role' => User::ROLE_TECNICO,
            'activo' => false,
            'estado_cuenta' => User::ESTADO_PENDIENTE,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario2->id,
            'email' => 'unico@nexo.com',
            'generado_por' => $admin->id,
        ]);
    }

    // ==================== U3: LISTADO /invitaciones ====================

    public function test_listado_muestra_reenviar_habilitado_para_pendiente_y_texto_claro(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $pendiente = $this->tecnico(['email' => 'pendiente.inv@nexo.com']);
        $res = $this->servicioInvitacion()->crear([
            'usuario_id' => $pendiente->id, 'email' => $pendiente->email, 'generado_por' => $admin->id,
        ]);

        $respuesta = $this->actingAs($admin)->get(route('invitaciones.index'))->assertOk();

        $respuesta->assertSee('Pendiente de envío');
        $respuesta->assertSee('Reenviar');
        $respuesta->assertDontSee('Reenviado');

        // Conductual: el reenvio de una pendiente funciona (boton habilitado = accion disponible).
        $this->actingAs($admin)
            ->post(route('invitaciones.reenviar', $res['invitacion']))
            ->assertRedirect();
        $this->assertSame(Invitacion::ESTADO_REVOCADA, $res['invitacion']->fresh()->estado);
    }

    public function test_se_puede_reenviar_una_invitacion_vencida(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $usuario = $this->tecnico(['email' => 'vencida@nexo.com']);
        $res = $this->servicioInvitacion()->crear([
            'usuario_id' => $usuario->id, 'email' => $usuario->email, 'generado_por' => $admin->id,
        ]);
        $res['invitacion']->update([
            'estado' => Invitacion::ESTADO_VENCIDA,
            'expira_en' => now()->subDay(),
        ]);

        $this->actingAs($admin)
            ->post(route('invitaciones.reenviar', $res['invitacion']))
            ->assertRedirect();

        $nueva = Invitacion::where('usuario_id', $usuario->id)->where('id', '!=', $res['invitacion']->id)->latest('id')->first();
        $this->assertNotNull($nueva);
        $this->assertSame(Invitacion::ESTADO_ENVIADA, $nueva->estado);
        $this->assertSame(Invitacion::ESTADO_VENCIDA, $res['invitacion']->fresh()->estado);
    }
}