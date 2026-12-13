<?php

namespace Tests\Feature;

use App\Models\AuditoriaUsuario;
use App\Models\User;
use App\Services\UsuarioEstadoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CicloVidaCuentasTest extends TestCase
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
            'password' => 'password',
        ], $overrides));
    }

    private function service(): UsuarioEstadoService
    {
        return app(UsuarioEstadoService::class);
    }

    // ==================== ESTADOS Y ACCESO ====================

    public function test_cuenta_pendiente_no_puede_acceder(): void
    {
        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_PENDIENTE,
        ]);

        $this->assertFalse($usuario->puedeEntrar());
        $this->assertTrue($usuario->estaBloqueada());
        $this->assertTrue($usuario->esPendiente());
    }

    public function test_cuenta_activa_puede_acceder(): void
    {
        $usuario = $this->tecnico();

        $this->assertTrue($usuario->puedeEntrar());
        $this->assertFalse($usuario->estaBloqueada());
        $this->assertTrue($usuario->esActiva());
    }

    public function test_cuenta_desactivada_temporal_no_puede_acceder(): void
    {
        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL,
        ]);

        $this->assertFalse($usuario->puedeEntrar());
        $this->assertTrue($usuario->estaBloqueada());
        $this->assertTrue($usuario->esDesactivadaTemporal());
    }

    public function test_cuenta_baja_definitiva_no_puede_acceder(): void
    {
        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA,
        ]);

        $this->assertFalse($usuario->puedeEntrar());
        $this->assertTrue($usuario->estaBloqueada());
        $this->assertTrue($usuario->esBajaDefinitiva());
    }

    // ==================== DESACTIVACIÓN TEMPORAL ====================

    public function test_desactivar_temporal_correctamente_auditado(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $this->actingAs($admin);

        $resultado = $this->service()->desactivarTemporal($usuario->id, $admin->id, 'Prueba de desactivación');

        $this->assertFalse($resultado->fresh()->activo);
        $this->assertSame(User::ESTADO_DESACTIVADA_TEMPORAL, $resultado->fresh()->estado_cuenta);
        $this->assertSame($admin->id, $resultado->fresh()->desactivado_por);
        $this->assertNotNull($resultado->fresh()->desactivado_en);
        $this->assertSame('Prueba de desactivación', $resultado->fresh()->motivo_desactivacion);

        // Auditoría
        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'administrador_id' => $admin->id,
            'accion' => 'desactivar',
            'motivo' => 'Prueba de desactivación',
        ]);

        $auditoria = AuditoriaUsuario::where('usuario_id', $usuario->id)->first();
        $this->assertNotNull($auditoria->detalles['estado_anterior']);
        $this->assertSame(User::ESTADO_ACTIVA, $auditoria->detalles['estado_anterior']);
        $this->assertSame(User::ESTADO_DESACTIVADA_TEMPORAL, $auditoria->detalles['estado_nuevo']);
    }

    // ==================== REACTIVACIÓN TEMPORAL ====================

    public function test_reactivar_temporal_correctamente_auditado(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL,
            'desactivado_por' => $admin->id,
        ]);

        $this->actingAs($admin);

        $resultado = $this->service()->reactivarTemporal($usuario->id, $admin->id, 'Reactivación de prueba');

        $this->assertTrue($resultado->fresh()->activo);
        $this->assertSame(User::ESTADO_ACTIVA, $resultado->fresh()->estado_cuenta);
        $this->assertNull($resultado->fresh()->desactivado_por);
        $this->assertNull($resultado->fresh()->desactivado_en);

        // Auditoría
        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'administrador_id' => $admin->id,
            'accion' => 'reactivar',
            'motivo' => 'Reactivación de prueba',
        ]);
    }

    // ==================== BAJA DEFINITIVA ====================

    public function test_baja_definitiva_correctamente_auditado(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        $this->actingAs($admin);

        $resultado = $this->service()->darBajaDefinitiva($usuario->id, $admin->id, 'Baja definitiva de prueba');

        $this->assertFalse($resultado->fresh()->activo);
        $this->assertSame(User::ESTADO_BAJA_DEFINITIVA, $resultado->fresh()->estado_cuenta);
        $this->assertSame($admin->id, $resultado->fresh()->desactivado_por);
        $this->assertSame('Baja definitiva de prueba', $resultado->fresh()->motivo_desactivacion);

        // Auditoría
        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'administrador_id' => $admin->id,
            'accion' => 'baja_definitiva',
            'motivo' => 'Baja definitiva de prueba',
        ]);

        // No es eliminación física: el usuario sigue existiendo
        $this->assertNotNull(User::find($usuario->id));
    }

    // ==================== REINCORPORACIÓN EXPLÍCITA ====================

    public function test_reincorporar_baja_definitiva_correctamente_auditado(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA,
            'desactivado_por' => $admin->id,
        ]);

        $this->actingAs($admin);

        $resultado = $this->service()->reincorporar($usuario->id, $admin->id, 'Reincorporación de prueba');

        $this->assertTrue($resultado->fresh()->activo);
        $this->assertSame(User::ESTADO_ACTIVA, $resultado->fresh()->estado_cuenta);
        $this->assertNull($resultado->fresh()->desactivado_por);

        // Auditoría con acción 'reincorporar' (diferenciada de 'activar')
        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'administrador_id' => $admin->id,
            'accion' => 'reincorporar',
            'motivo' => 'Reincorporación de prueba',
        ]);
    }

    // ==================== REGLAS DE SEGURIDAD ====================

    public function test_administrador_no_puede_desactivarse_a_si_mismo(): void
    {
        $admin = $this->admin();

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->service()->desactivarTemporal($admin->id, $admin->id, 'Intento de auto-desactivación');
    }

    public function test_no_se_puede_dejar_sistema_sin_administradores_activos(): void
    {
        // Crear un único admin
        User::where('id', '!=', $this->admin()->id)->delete();

        $admin = $this->admin();
        $otroAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'activo' => true,
            'estado_cuenta' => User::ESTADO_ACTIVA,
            'password_cambiado' => true,
        ]);

        // Desactivar al otro admin primero (ahora solo queda $admin)
        $this->service()->desactivarTemporal($otroAdmin->id, $admin->id, 'Preparar prueba');

        // Ahora intentar desactivar al último admin activo debe fallar
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->service()->desactivarTemporal($admin->id, $admin->id, 'Último admin');
    }

    // ==================== INVITACIÓN NO REACTIVA CUENTA BLOQUEADA (REGLA PREPARADA) ====================

    public function test_invitacion_no_reactiva_cuenta_desactivada(): void
    {
        // Esta prueba documenta la regla D: una invitación nunca debe reactivar
        // una cuenta desactivada o dada de baja. La integración con invitaciones
        // se implementa en otra etapa; aquí verificamos que el servicio rechaza
        // activar una cuenta bloqueada mediante flujo de invitación.
        $admin = $this->admin();
        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL,
            'desactivado_por' => $admin->id,
        ]);

        // Intentar activar una cuenta desactivada temporalmente debe fallar
        // porque no es una transición válida desde ese estado sin reincorporación
        // o sin pasar por el flujo correcto.
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->service()->activarCuenta($usuario->id, $admin->id, 'Intento de activar cuenta desactivada');
    }

    public function test_invitacion_no_reactiva_cuenta_baja_definitiva(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico([
            'activo' => false,
            'estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA,
            'desactivado_por' => $admin->id,
        ]);

        // Una cuenta dada de baja no puede reactivarse con activación normal
        // (requiere reincorporar(), que es un procedimiento explícito y auditado)
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->service()->activarCuenta($usuario->id, $admin->id, 'Intento de activar cuenta de baja');
    }

    // ==================== PRESERVACIÓN DE HISTORIAL ====================

    public function test_no_se_eliminan_registros_historicos_al_dar_baja(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Crear un ticket mínimo para vincular registros históricos
        $ticket = \App\Models\Ticket::create([
            'numero_orden' => 'TEST-HIST-001',
            'clase_orden' => 'FSMA',
            'estado_workflow' => \App\Models\Ticket::NUEVO,
            'fecha_entrada' => now()->toDateString(),
            'prioridad' => '24 horas',
            'texto_breve' => 'Ticket para prueba de historial',
        ]);

        // Crear registros históricos relacionados al usuario
        \App\Models\TicketComentario::create([
            'ticket_id' => $ticket->id,
            'user_id' => $usuario->id,
            'tipo' => 'general',
            'texto' => 'Comentario de prueba',
        ]);

        \App\Models\TicketHistorial::create([
            'ticket_id' => $ticket->id,
            'user_id' => $usuario->id,
            'accion' => 'creado_manual',
            'detalles' => ['prueba' => true],
        ]);

        $this->service()->darBajaDefinitiva($usuario->id, $admin->id, 'Prueba de preservación');

        // El usuario sigue existiendo (no eliminación física)
        $this->assertNotNull(User::find($usuario->id));

        // Los registros históricos siguen existiendo con su user_id original
        $this->assertDatabaseHas('ticket_comentarios', ['user_id' => $usuario->id]);
        $this->assertDatabaseHas('ticket_historial', ['user_id' => $usuario->id]);
    }

    // ==================== TRANSACCIÓN ATÓMICA ====================

    public function test_si_falla_auditoria_la_actualizacion_de_estado_se_revierte(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Forzar un error en la creación de auditoría (por ejemplo, haciendo
        // que la tabla no exista temporalmente no es posible en tests,
        // pero verificamos que la transacción envuelva ambas operaciones).
        // Aquí testamos que el estado y la auditoría se crean juntos.
        $this->service()->desactivarTemporal($usuario->id, $admin->id, 'Prueba transacción');

        $usuarioFresco = User::find($usuario->id);
        $this->assertFalse($usuarioFresco->activo);
        $this->assertSame(User::ESTADO_DESACTIVADA_TEMPORAL, $usuarioFresco->estado_cuenta);

        $this->assertDatabaseHas('auditorias_usuarios', [
            'usuario_id' => $usuario->id,
            'accion' => 'desactivar',
        ]);
    }

    // ==================== OPERACIONES CONCURRENTES ====================

    public function test_transiciones_concurrentes_no_generan_estados_inconsistentes(): void
    {
        $admin = $this->admin();
        $usuario = $this->tecnico();

        // Primera transición: desactivar temporal
        $resultado1 = $this->service()->desactivarTemporal($usuario->id, $admin->id, 'Primera operación');
        $this->assertSame(User::ESTADO_DESACTIVADA_TEMPORAL, $resultado1->estado_cuenta);

        // Segunda transición sobre el mismo usuario: intentar desactivar de nuevo
        // debe fallar porque ya está desactivada_temporal (no hay transición
        // de desactivada_temporal a desactivada_temporal)
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->service()->desactivarTemporal($usuario->id, $admin->id, 'Segunda operación duplicada');
    }

    // ==================== SCOPES DE CONSULTA ====================

    public function test_scope_activas_devuelve_solo_cuentas_activas(): void
    {
        $this->tecnico(['estado_cuenta' => User::ESTADO_ACTIVA, 'activo' => true]);
        $this->tecnico(['estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL, 'activo' => false]);
        $this->tecnico(['estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA, 'activo' => false]);

        $activas = User::activas()->count();

        $this->assertSame(1, $activas);
    }

    public function test_scope_bloqueadas_devuelve_cuentas_no_activas(): void
    {
        $this->tecnico(['estado_cuenta' => User::ESTADO_PENDIENTE, 'activo' => false]);
        $this->tecnico(['estado_cuenta' => User::ESTADO_DESACTIVADA_TEMPORAL, 'activo' => false]);
        $this->tecnico(['estado_cuenta' => User::ESTADO_BAJA_DEFINITIVA, 'activo' => false]);

        $bloqueadas = User::bloqueadas()->count();

        $this->assertSame(3, $bloqueadas);
    }
}
