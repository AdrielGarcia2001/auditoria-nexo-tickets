<?php

namespace App\Services;

use App\Models\AuditoriaUsuario;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Servicio centralizado del ciclo de vida de cuentas de usuario.
 *
 * Todas las transiciones de estado de cuenta deben pasar por este servicio.
 * Los controladores no deben duplicar reglas de negocio de estado.
 *
 * Estados:
 *   - pendiente: cuenta creada, sin completar activación (activo = false)
 *   - activa: cuenta operativa (activo = true)
 *   - desactivada_temporal: bloqueada por admin, reversible (activo = false)
 *   - baja_definitiva: persona fuera de la organización, irreversible por activación simple (activo = false)
 *
 * Reglas:
 *   A. Cuenta pendiente no puede iniciar sesión.
 *   B. Cuenta desactivada temporal no puede iniciar sesión; puede reactivarse por admin auditado.
 *   C. Cuenta dada de baja no reactiva por activación normal; requiere reincorporación explícita.
 *   D. Invitación nunca reactiva cuenta desactivada o dada de baja (integración en etapa futura).
 *   E. Admin no puede desactivarse ni dar de baja a sí mismo.
 *   F. No dejar el sistema sin administradores activos.
 *   G. Validar permisos en servidor.
 *   H. Bloqueo de fila para evitar condiciones de carrera.
 *   I. Auditar estado anterior, nuevo, admin responsable, motivo y fecha.
 *   J. Estado + auditoría en misma transacción.
 *   K. No borrar ni modificar histórico de tickets, asignaciones, fotos, comentarios, GPS, historial.
 *   L. Baja definitiva no es DELETE físico.
 */
class UsuarioEstadoService
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_ACTIVA = 'activa';
    public const ESTADO_DESACTIVADA_TEMPORAL = 'desactivada_temporal';
    public const ESTADO_BAJA_DEFINITIVA = 'baja_definitiva';

    /** Estados que permiten iniciar sesión. */
    public const ESTADOS_ACTIVOS = [self::ESTADO_ACTIVA];

    /** Estados que se consideran "bloqueados" (no pueden iniciar sesión). */
    public const ESTADOS_BLOQUEADOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_DESACTIVADA_TEMPORAL,
        self::ESTADO_BAJA_DEFINITIVA,
    ];

    /** Transiciones válidas: estado_origen => [estados_destino permitidos] */
    public const TRANSICIONES_VALIDAS = [
        self::ESTADO_PENDIENTE => [
            self::ESTADO_ACTIVA,
            self::ESTADO_DESACTIVADA_TEMPORAL,
            self::ESTADO_BAJA_DEFINITIVA,
        ],
        self::ESTADO_ACTIVA => [
            self::ESTADO_DESACTIVADA_TEMPORAL,
            self::ESTADO_BAJA_DEFINITIVA,
        ],
        self::ESTADO_DESACTIVADA_TEMPORAL => [
            self::ESTADO_ACTIVA,
            self::ESTADO_BAJA_DEFINITIVA,
        ],
        self::ESTADO_BAJA_DEFINITIVA => [
            self::ESTADO_ACTIVA, // reincorporación explícita
        ],
    ];

    /**
     * Ejecutar una transición de estado de cuenta dentro de una transacción.
     *
     * @param  array{usuario_id: int, administrador_id: int|null, accion: string, estado_nuevo: string, motivo?: string, detalles?: array}  $datos
     * @return User
     * @throws ValidationException
     */
    public function transicionarEstado(array $datos): User
    {
        $usuarioId = (int) $datos['usuario_id'];
        $administradorId = $datos['administrador_id'] ?? null;
        $accion = $datos['accion'];
        $estadoNuevo = $datos['estado_nuevo'];
        $motivo = $datos['motivo'] ?? null;
        $detalles = $datos['detalles'] ?? null;

        // Validar que el estado nuevo sea conocido
        if (! in_array($estadoNuevo, [
            self::ESTADO_PENDIENTE,
            self::ESTADO_ACTIVA,
            self::ESTADO_DESACTIVADA_TEMPORAL,
            self::ESTADO_BAJA_DEFINITIVA,
        ], true)) {
            throw new ValidationException(['estado_nuevo' => 'Estado de cuenta inválido.']);
        }

        return DB::transaction(function () use ($usuarioId, $administradorId, $accion, $estadoNuevo, $motivo, $detalles) {
            // Bloqueo de fila para evitar condiciones de carrera
            $usuario = User::where('id', $usuarioId)->lockForUpdate()->firstOrFail();

            $estadoAnterior = $usuario->estado_cuenta;

            // Validar transición
            $destinosPermitidos = self::TRANSICIONES_VALIDAS[$estadoAnterior] ?? [];
            if (! in_array($estadoNuevo, $destinosPermitidos, true)) {
                throw ValidationException::withMessages([
                    'estado_nuevo' => "No se puede pasar de '{$estadoAnterior}' a '{$estadoNuevo}'.",
                ]);
            }

            // Regla E: Admin no puede desactivarse ni darse de baja a sí mismo
            if ($administradorId !== null && $administradorId === $usuarioId) {
                if (in_array($estadoNuevo, [self::ESTADO_DESACTIVADA_TEMPORAL, self::ESTADO_BAJA_DEFINITIVA], true)) {
                    throw ValidationException::withMessages([
                        'usuario_id' => 'No se puede desactivar o dar de baja a la propia cuenta.',
                    ]);
                }
            }

            // Regla F: No dejar el sistema sin administradores activos
            if ($usuario->isAdmin() && in_array($estadoNuevo, [self::ESTADO_DESACTIVADA_TEMPORAL, self::ESTADO_BAJA_DEFINITIVA], true)) {
                $adminsActivos = User::where('role', User::ROLE_ADMIN)
                    ->where('activo', true)
                    ->where('estado_cuenta', self::ESTADO_ACTIVA)
                    ->where('id', '!=', $usuarioId)
                    ->count();

                if ($adminsActivos === 0) {
                    throw ValidationException::withMessages([
                        'usuario_id' => 'No se puede dejar el sistema sin administradores activos.',
                    ]);
                }
            }

            // Regla C: Una cuenta dada de baja no reactiva por activación normal.
            // La reincorporación desde baja_definitiva es una transición distinta
            // que requiere accion='reincorporar' (validada por el llamador).
            if ($estadoAnterior === self::ESTADO_BAJA_DEFINITIVA && $estadoNuevo === self::ESTADO_ACTIVA && $accion !== 'reincorporar') {
                throw ValidationException::withMessages([
                    'estado_nuevo' => 'Una cuenta dada de baja requiere reincorporación explícita, no activación normal.',
                ]);
            }

            // Regla D (preparación): una invitación nunca reactiva cuenta desactivada o dada de baja.
            // Esta regla se aplica en la etapa de integración de invitaciones; aquí se documenta.
            // Si el llamador intenta activar una cuenta bloqueada mediante flujo de invitación,
            // el servicio de invitaciones debe rechazarla antes de llegar aquí.

            // Actualizar estado del usuario
            $usuario->estado_cuenta = $estadoNuevo;

            switch ($estadoNuevo) {
                case self::ESTADO_ACTIVA:
                    $usuario->activo = true;
                    $usuario->desactivado_por = null;
                    $usuario->desactivado_en = null;
                    $usuario->motivo_desactivacion = null;
                    break;

                case self::ESTADO_DESACTIVADA_TEMPORAL:
                case self::ESTADO_BAJA_DEFINITIVA:
                    $usuario->activo = false;
                    $usuario->desactivado_por = $administradorId;
                    $usuario->desactivado_en = now();
                    $usuario->motivo_desactivacion = $motivo;
                    break;

                case self::ESTADO_PENDIENTE:
                    $usuario->activo = false;
                    // desactivado_por se mantiene si ya existía
                    break;
            }

            $usuario->save();

            // Registrar auditoría (estado anterior, nuevo, admin responsable, motivo, fecha)
            AuditoriaUsuario::create([
                'usuario_id' => $usuario->id,
                'administrador_id' => $administradorId,
                'accion' => $accion,
                'motivo' => $motivo,
                'detalles' => array_merge($detalles ?? [], [
                    'estado_anterior' => $estadoAnterior,
                    'estado_nuevo' => $estadoNuevo,
                ]),
            ]);

            return $usuario->fresh();
        });
    }

    /**
     * Activar una cuenta pendiente.
     * Solo debe usarse desde el flujo autorizado (invitación, etapa futura).
     * Solo permite transicionar desde 'pendiente' a 'activa'.
     *
     * @param  int  $usuarioId
     * @param  int|null  $administradorId
     * @param  string|null  $motivo
     * @return User
     * @throws ValidationException
     */
    public function activarCuenta(int $usuarioId, ?int $administradorId = null, ?string $motivo = null): User
    {
        // Bloqueo de fila para verificar el estado actual antes de transicionar
        $usuario = User::where('id', $usuarioId)->lockForUpdate()->firstOrFail();

        if ($usuario->estado_cuenta !== self::ESTADO_PENDIENTE) {
            throw ValidationException::withMessages([
                'estado_nuevo' => 'Solo se puede activar una cuenta pendiente desde el estado pendiente.',
            ]);
        }

        return $this->transicionarEstado([
            'usuario_id' => $usuarioId,
            'administrador_id' => $administradorId,
            'accion' => 'activar',
            'estado_nuevo' => self::ESTADO_ACTIVA,
            'motivo' => $motivo,
        ]);
    }

    /**
     * Desactivar temporalmente una cuenta.
     *
     * @param  int  $usuarioId
     * @param  int  $administradorId
     * @param  string  $motivo
     * @return User
     * @throws ValidationException
     */
    public function desactivarTemporal(int $usuarioId, int $administradorId, string $motivo): User
    {
        return $this->transicionarEstado([
            'usuario_id' => $usuarioId,
            'administrador_id' => $administradorId,
            'accion' => 'desactivar',
            'estado_nuevo' => self::ESTADO_DESACTIVADA_TEMPORAL,
            'motivo' => $motivo,
        ]);
    }

    /**
     * Reactivar una cuenta temporalmente desactivada.
     *
     * @param  int  $usuarioId
     * @param  int  $administradorId
     * @param  string|null  $motivo
     * @return User
     * @throws ValidationException
     */
    public function reactivarTemporal(int $usuarioId, int $administradorId, ?string $motivo = null): User
    {
        return $this->transicionarEstado([
            'usuario_id' => $usuarioId,
            'administrador_id' => $administradorId,
            'accion' => 'reactivar',
            'estado_nuevo' => self::ESTADO_ACTIVA,
            'motivo' => $motivo,
        ]);
    }

    /**
     * Dar de baja definitiva una cuenta.
     *
     * @param  int  $usuarioId
     * @param  int  $administradorId
     * @param  string  $motivo
     * @return User
     * @throws ValidationException
     */
    public function darBajaDefinitiva(int $usuarioId, int $administradorId, string $motivo): User
    {
        return $this->transicionarEstado([
            'usuario_id' => $usuarioId,
            'administrador_id' => $administradorId,
            'accion' => 'baja_definitiva',
            'estado_nuevo' => self::ESTADO_BAJA_DEFINITIVA,
            'motivo' => $motivo,
        ]);
    }

    /**
     * Reincorporar explícitamente una cuenta dada de baja.
     * Procedimiento diferenciado de una activación normal.
     *
     * @param  int  $usuarioId
     * @param  int  $administradorId
     * @param  string|null  $motivo
     * @return User
     * @throws ValidationException
     */
    public function reincorporar(int $usuarioId, int $administradorId, ?string $motivo = null): User
    {
        return $this->transicionarEstado([
            'usuario_id' => $usuarioId,
            'administrador_id' => $administradorId,
            'accion' => 'reincorporar',
            'estado_nuevo' => self::ESTADO_ACTIVA,
            'motivo' => $motivo,
        ]);
    }

    /**
     * Verificar si un usuario puede iniciar sesión según su estado de cuenta.
     */
    public function puedeIniciarSesion(User $usuario): bool
    {
        return $usuario->estado_cuenta === self::ESTADO_ACTIVA && $usuario->activo === true;
    }

    /**
     * Verificar si una transición es válida sin ejecutarla.
     */
    public function esTransicionValida(string $estadoOrigen, string $estadoNuevo): bool
    {
        $destinos = self::TRANSICIONES_VALIDAS[$estadoOrigen] ?? [];

        return in_array($estadoNuevo, $destinos, true);
    }
}
