<?php

namespace Tests\Feature;

use App\Mail\InvitacionEnviada;
use App\Models\AuditoriaUsuario;
use App\Models\Invitacion;
use App\Models\RegistroGps;
use App\Models\Ticket;
use App\Models\TicketAsignacion;
use App\Models\User;
use App\Services\InvitacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UsuariosEdicionTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
            'password_cambiado' => true,
        ], $extra));
    }

    private function pendiente(string $role = User::ROLE_TECNICO, array $extra = []): User
    {
        return $this->user($role, array_merge([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_PENDIENTE,
            'password_cambiado' => false,
            'area' => User::AREA_MANTENIMIENTO,
        ], $extra));
    }

    // ===== U1: editar =====

    public function test_admin_edita_usuario_y_queda_auditoria(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $tec = $this->user(User::ROLE_TECNICO, ['area' => User::AREA_MANTENIMIENTO]);

        $this->actingAs($admin)
            ->put(route('usuarios.actualizar', $tec), [
                'name' => 'Nombre Editado',
                'email' => $tec->email,
                'role' => User::ROLE_SUPERVISOR,
                'telefono' => '3794000000',
            ])
            ->assertRedirect(route('usuarios.index'));

        $this->assertDatabaseHas('users', [
            'id' => $tec->id,
            'name' => 'Nombre Editado',
            'role' => User::ROLE_SUPERVISOR,
            'area' => null, // al dejar de ser tecnico el area se limpia
            'telefono' => '3794000000',
        ]);
        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $tec->id,
            'administrador_id' => $admin->id,
            'accion' => 'editar_usuario',
        ]);
    }

    public function test_tecnico_no_puede_ver_ni_guardar_edicion(): void
    {
        $tec = $this->user(User::ROLE_TECNICO);
        $otro = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tec)->get(route('usuarios.editar', $otro))->assertForbidden();
        $this->actingAs($tec)->put(route('usuarios.actualizar', $otro), [
            'name' => 'X', 'email' => $otro->email, 'role' => User::ROLE_TECNICO, 'area' => 'limpieza',
        ])->assertForbidden();
    }

    public function test_admin_no_puede_editar_su_propia_cuenta_desde_usuarios(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);

        $this->actingAs($admin)
            ->put(route('usuarios.actualizar', $admin), [
                'name' => 'Yo Mismo', 'email' => $admin->email, 'role' => User::ROLE_ADMIN,
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('users', ['id' => $admin->id, 'name' => 'Yo Mismo']);
    }

    public function test_email_duplicado_es_rechazado_al_editar(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $a = $this->user(User::ROLE_TECNICO);
        $b = $this->user(User::ROLE_TECNICO);

        $this->actingAs($admin)
            ->put(route('usuarios.actualizar', $b), [
                'name' => $b->name, 'email' => $a->email, 'role' => User::ROLE_TECNICO, 'area' => 'limpieza',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_area_obligatoria_para_tecnico_y_prohibida_para_otros_al_editar(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $tec = $this->user(User::ROLE_TECNICO, ['area' => User::AREA_LIMPIEZA]);

        $this->actingAs($admin)
            ->put(route('usuarios.actualizar', $tec), [
                'name' => $tec->name, 'email' => $tec->email, 'role' => User::ROLE_TECNICO,
            ])->assertSessionHasErrors('area');

        $this->actingAs($admin)
            ->put(route('usuarios.actualizar', $tec), [
                'name' => $tec->name, 'email' => $tec->email, 'role' => User::ROLE_SUPERVISOR, 'area' => 'limpieza',
            ])->assertSessionHasErrors('area');
    }

    public function test_cambiar_email_en_pendiente_revoca_y_reenvia_invitacion(): void
    {
        Mail::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        $pend = $this->pendiente();
        $servicio = app(InvitacionService::class);
        $res = $servicio->crear(['usuario_id' => $pend->id, 'email' => $pend->email, 'generado_por' => $admin->id]);
        $servicio->enviar($res['invitacion']->id, $res['token_plano']);

        $this->actingAs($admin)
            ->put(route('usuarios.actualizar', $pend), [
                'name' => $pend->name,
                'email' => 'nuevo.correo@nexo.test',
                'role' => User::ROLE_TECNICO,
                'area' => User::AREA_MANTENIMIENTO,
            ])
            ->assertRedirect(route('usuarios.index'));

        $this->assertSame('nuevo.correo@nexo.test', $pend->fresh()->email);
        $this->assertSame(Invitacion::ESTADO_REVOCADA, $res['invitacion']->fresh()->estado);
        $nueva = Invitacion::where('usuario_id', $pend->id)->where('email', 'nuevo.correo@nexo.test')->latest('id')->first();
        $this->assertNotNull($nueva);
        $this->assertSame(Invitacion::ESTADO_ENVIADA, $nueva->estado);
        Mail::assertSent(InvitacionEnviada::class, fn ($m) => $m->hasTo('nuevo.correo@nexo.test'));
    }

    public function test_fallo_smtp_al_reenviar_tras_cambiar_email_no_tira_500(): void
    {
        Mail::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        $pend = $this->pendiente();
        $servicio = app(InvitacionService::class);
        $res = $servicio->crear(['usuario_id' => $pend->id, 'email' => $pend->email, 'generado_por' => $admin->id]);
        $servicio->enviar($res['invitacion']->id, $res['token_plano']);

        // A partir de aca el transporte falla (como en InvitacionesTest, sin Mail::swap).
        Mail::shouldReceive('to')->andThrow(new \Exception('SMTP caido'));

        $this->actingAs($admin)
            ->put(route('usuarios.actualizar', $pend), [
                'name' => $pend->name,
                'email' => 'otro.correo@nexo.test',
                'role' => User::ROLE_TECNICO,
                'area' => User::AREA_MANTENIMIENTO,
            ])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('advertencia');

        $this->assertSame('otro.correo@nexo.test', $pend->fresh()->email);
        $nueva = Invitacion::where('usuario_id', $pend->id)->where('email', 'otro.correo@nexo.test')->latest('id')->first();
        $this->assertNotNull($nueva);
        $this->assertSame(Invitacion::ESTADO_PENDIENTE, $nueva->estado); // no marcada enviada si fallo
    }

    // ===== U2: transiciones por UsuarioEstadoService =====

    public function test_desactivar_pide_motivo_y_pasa_por_el_servicio(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $tec = $this->user(User::ROLE_TECNICO);

        $this->actingAs($admin)
            ->post(route('usuarios.desactivar', $tec), [])
            ->assertSessionHasErrors('motivo');

        $this->actingAs($admin)
            ->post(route('usuarios.desactivar', $tec), ['motivo' => 'Licencia'])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $tec->id,
            'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL,
            'activo' => false,
            'desactivado_por' => $admin->id,
            'motivo_desactivacion' => 'Licencia',
        ]);
        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $tec->id, 'administrador_id' => $admin->id, 'accion' => 'desactivar',
        ]);
    }

    public function test_reactivar_y_baja_y_reincorporar(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $tec = $this->user(User::ROLE_TECNICO, [
            'activo' => false,
            'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL,
        ]);

        $this->actingAs($admin)->post(route('usuarios.reactivar', $tec))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $tec->id, 'estado_cuenta' => User::ESTADO_ACTIVA, 'activo' => true]);

        $this->actingAs($admin)
            ->post(route('usuarios.baja', $tec), ['motivo' => 'Dejo la empresa'])
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $tec->id, 'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA, 'activo' => false]);

        $this->actingAs($admin)->post(route('usuarios.reincorporar', $tec))->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $tec->id, 'estado_cuenta' => User::ESTADO_ACTIVA, 'activo' => true]);
        $this->assertDatabaseHas('auditorias_usuarios', ['usuario_id' => $tec->id, 'accion' => 'reincorporar']);
    }

    public function test_no_se_puede_desactivar_al_ultimo_admin_activo(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $otro = $this->user(User::ROLE_ADMIN);

        // Hay dos admins: desactivar a uno esta OK.
        $this->actingAs($admin)->post(route('usuarios.desactivar', $otro), ['motivo' => 'x'])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $otro->id, 'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL]);

        // Ahora $admin es el ultimo admin activo: otro intento sobre el debe fallar
        // (lo intenta el propio admin sobre si mismo, y ademas es el ultimo).
        $this->actingAs($admin)
            ->post(route('usuarios.desactivar', $admin), ['motivo' => 'x'])
            ->assertSessionHasErrors();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'estado_cuenta' => User::ESTADO_ACTIVA]);
    }

    // ===== Eliminacion segura =====

    public function test_eliminar_sin_historial_borra_y_deja_auditoria(): void
    {
        Mail::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        $pend = $this->pendiente();
        $servicio = app(InvitacionService::class);
        $res = $servicio->crear(['usuario_id' => $pend->id, 'email' => $pend->email, 'generado_por' => $admin->id]);

        $this->actingAs($admin)->delete(route('usuarios.eliminar', $pend))->assertRedirect(route('usuarios.index'));

        $this->assertDatabaseMissing('users', ['id' => $pend->id]);
        $this->assertDatabaseMissing('invitaciones', ['id' => $res['invitacion']->id]);
        $auditoria = AuditoriaUsuario::where('accion', 'eliminar_usuario')
            ->where('administrador_id', $admin->id)->first();
        $this->assertNotNull($auditoria);
        $this->assertSame($pend->email, $auditoria->detalles['email_snapshot'] ?? null);
    }

    public function test_eliminar_con_historial_se_bloquea(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $tec = $this->user(User::ROLE_TECNICO);
        RegistroGps::create([
            'user_id' => $tec->id, 'tipo' => 'tracking',
            'lat' => -26.18, 'lng' => -58.17, 'registrado_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('usuarios.eliminar', $tec))
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('users', ['id' => $tec->id]);
    }

    public function test_eliminar_con_asignacion_se_bloquea(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $tec = $this->user(User::ROLE_TECNICO);
        $ticket = Ticket::create([
            'numero_orden' => 'T-DEL',
            'clase_orden' => 'FSMA',
            'estado_workflow' => Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
        ]);
        TicketAsignacion::create(['ticket_id' => $ticket->id, 'tecnico_id' => $tec->id]);

        $this->actingAs($admin)->delete(route('usuarios.eliminar', $tec))
            ->assertRedirect()->assertSessionHasErrors();
        $this->assertDatabaseHas('users', ['id' => $tec->id]);
    }

    public function test_tecnico_no_puede_eliminar_usuarios(): void
    {
        $tec = $this->user(User::ROLE_TECNICO);
        $otro = $this->user(User::ROLE_TECNICO);

        $this->actingAs($tec)->delete(route('usuarios.eliminar', $otro))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $otro->id]);
    }

    public function test_listado_oculta_bajas_por_defecto_y_las_muestra_con_filtro(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $baja = $this->user(User::ROLE_TECNICO, [
            'activo' => false,
            'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA,
            'email' => 'baja.oculta@nexo.test',
        ]);

        // Por defecto: la baja no aparece (sigue en la base, solo oculta).
        $this->actingAs($admin)
            ->get(route('usuarios.index'))
            ->assertOk()
            ->assertDontSee('baja.oculta@nexo.test')
            ->assertSee('Mostrar dados de baja');
        $this->assertDatabaseHas('users', ['id' => $baja->id, 'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA]);

        // Con el filtro: aparece, con su accion de reincorporar.
        $this->actingAs($admin)
            ->get(route('usuarios.index', ['bajas' => 1]))
            ->assertOk()
            ->assertSee('baja.oculta@nexo.test')
            ->assertSee('Baja definitiva')
            ->assertSee('Reincorporar')
            ->assertSee('Ocultar dados de baja');
    }

    public function test_crear_con_correo_de_cuenta_en_baja_avisa_que_se_puede_reincorporar(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $this->bajaParaCorreo();

        $respuesta = $this->actingAs($admin)
            ->post(route('usuarios.store'), [
                'name' => 'Duplicado',
                'email' => 'persona.baja@nexo.test',
                'role' => User::ROLE_TECNICO,
                'area' => User::AREA_LIMPIEZA,
            ])
            ->assertSessionHasErrors('email');

        $mensaje = session('errors')->first('email');
        $this->assertStringContainsString('dada de baja', $mensaje);
        $this->assertStringContainsString('reincorpor', $mensaje);
        $this->assertDatabaseMissing('users', ['name' => 'Duplicado']);
    }

    public function test_editar_hacia_correo_de_cuenta_en_baja_avisa_que_se_puede_reincorporar(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $this->bajaParaCorreo();
        $tec = $this->user(User::ROLE_TECNICO, ['area' => User::AREA_LIMPIEZA]);

        $respuesta = $this->actingAs($admin)
            ->put(route('usuarios.actualizar', $tec), [
                'name' => $tec->name,
                'email' => 'persona.baja@nexo.test',
                'role' => User::ROLE_TECNICO,
                'area' => User::AREA_LIMPIEZA,
            ])
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('dada de baja', session('errors')->first('email'));
        $this->assertSame($tec->email, $tec->fresh()->email);
    }

    private function bajaParaCorreo(): User
    {
        return $this->user(User::ROLE_TECNICO, [
            'email' => 'persona.baja@nexo.test',
            'activo' => false,
            'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA,
            'area' => User::AREA_LIMPIEZA,
        ]);
    }

    // ===== U3: invitaciones desde /usuarios =====

    private function pendienteConInvitacionEnviada(User $admin): array
    {
        $pend = $this->pendiente();
        $servicio = app(InvitacionService::class);
        $res = $servicio->crear(['usuario_id' => $pend->id, 'email' => $pend->email, 'generado_por' => $admin->id]);
        $servicio->enviar($res['invitacion']->id, $res['token_plano']);

        return [$pend, $res['invitacion']];
    }

    public function test_desde_usuarios_se_puede_reenviar_y_revocar_la_invitacion(): void
    {
        Mail::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        [$pend, $inv] = $this->pendienteConInvitacionEnviada($admin);

        $this->actingAs($admin)
            ->get(route('usuarios.index'))
            ->assertOk()
            ->assertSee('Enviada')
            ->assertSee('Reenviar invitación');

        $this->actingAs($admin)
            ->post(route('usuarios.invitacion.reenviar', $pend))
            ->assertRedirect();

        $this->assertSame(Invitacion::ESTADO_REVOCADA, $inv->fresh()->estado);
        $nueva = Invitacion::where('usuario_id', $pend->id)->where('estado', Invitacion::ESTADO_ENVIADA)->latest('id')->first();
        $this->assertNotNull($nueva);
        $this->assertGreaterThan($inv->id, $nueva->id);

        $this->actingAs($admin)
            ->post(route('usuarios.invitacion.revocar', $pend))
            ->assertRedirect();

        $this->assertSame(Invitacion::ESTADO_REVOCADA, $nueva->fresh()->estado);
        $this->assertDatabaseHas('auditorias_usuarios', ['usuario_id' => $pend->id, 'accion' => 'reenviar_invitacion']);
        $this->assertDatabaseHas('auditorias_usuarios', ['usuario_id' => $pend->id, 'accion' => 'revocar_invitacion']);
    }

    public function test_reenvio_desde_usuarios_con_fallo_smtp_no_tira_500_y_queda_pendiente(): void
    {
        Mail::fake();
        $admin = $this->user(User::ROLE_ADMIN);
        [$pend, $inv] = $this->pendienteConInvitacionEnviada($admin);

        Mail::shouldReceive('to')->andThrow(new \Exception('SMTP caido'));

        $this->actingAs($admin)
            ->post(route('usuarios.invitacion.reenviar', $pend))
            ->assertRedirect()
            ->assertSessionHas('advertencia');

        $nueva = Invitacion::where('usuario_id', $pend->id)->where('id', '!=', $inv->id)->latest('id')->first();
        $this->assertNotNull($nueva);
        $this->assertSame(Invitacion::ESTADO_PENDIENTE, $nueva->estado); // jamas marcada enviada si fallo
    }

    // ===== Vista =====

    public function test_listado_muestra_estado_real_y_acciones_segun_estado(): void
    {
        $admin = $this->user(User::ROLE_ADMIN);
        $pend = $this->pendiente();
        $desactivado = $this->user(User::ROLE_TECNICO, [
            'activo' => false, 'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL,
        ]);

        $this->actingAs($admin)
            ->get(route('usuarios.index'))
            ->assertOk()
            ->assertSee('Pendiente de activación')
            ->assertSee('Desactivada temporalmente')
            ->assertSee('Editar')
            ->assertSee('Reactivar');
    }
}
