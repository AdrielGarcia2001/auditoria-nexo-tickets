<?php

namespace App\Services;

use App\Models\AuditoriaUsuario;
use App\Models\Invitacion;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Servicio centralizado de invitaciones de usuarios.
 *
 * Gestiona el ciclo de vida completo de las invitaciones:
 * generación, envío, reenvío, revocación, consulta de estado y canje.
 *
 * Reglas de seguridad:
 *   - Tokens generados criptográficamente seguros (Str::random(60)).
 *   - Token almacenado únicamente como hash (hash('sha256', $token)).
 *   - El token en texto plano existe solo durante la generación y el envío.
 *   - Comparación de tokens con hash_equals() para evitar ataques de tiempo.
 *   - Reenvío invalida la invitación anterior y genera un token nuevo.
 *   - Canje transaccional con bloqueo de fila (lockForUpdate).
 *   - No se puede canjear una invitación si el usuario está bloqueado
 *     (desactivada_temporal o baja_definitiva).
 *   - No se puede canjear si el usuario no está en estado pendiente.
 *   - El envío de correo es síncrono: solo se marca como enviada tras
 *     confirmar que el transporte aceptó el mensaje. Si falla, queda en
 *     pendiente para reintentar.
 *   - Auditoría: creación, envío, reenvío, revocación, activación por invitación.
 *   - Nunca se registra el token original ni la contraseña.
 */
class InvitacionService
{
    public const TOKEN_LENGTH = 60;
    public const VALIDIDAD_HORAS = 72; // 3 días

    /**
     * Crear una invitación para un usuario existente.
     *
     * El usuario debe existir y estar en estado pendiente.
     * Genera un token seguro, almacena su hash y devuelve el token en texto
     * plano únicamente para ser enviado por correo en esta misma operación.
     *
     * @param  array{
     *   usuario_id: int,
     *   email: string,
     *   generado_por: int,
     *   motivo?: string,
     *   detalles?: array
     * }  $datos
     * @return array{invitacion: Invitacion, token_plano: string}
     * @throws ValidationException
     */
    public function crear(array $datos): array
    {
        $usuarioId = (int) $datos['usuario_id'];
        $email = $datos['email'];
        $generadoPor = (int) $datos['generado_por'];
        $motivo = $datos['motivo'] ?? null;
        $detalles = $datos['detalles'] ?? null;

        $usuario = User::where('id', $usuarioId)->firstOrFail();

        // Validar que el usuario esté en estado pendiente
        if ($usuario->estado_cuenta !== User::ESTADO_PENDIENTE) {
            throw ValidationException::withMessages([
                'usuario_id' => 'El usuario no está en estado pendiente de invitación.',
            ]);
        }

        // Validar que no exista ya una invitación vigente para este usuario
        $vigente = Invitacion::where('usuario_id', $usuarioId)
            ->whereIn('estado', Invitacion::ESTADOS_VIGENTES)
            ->first();

        if ($vigente) {
            throw ValidationException::withMessages([
                'usuario_id' => 'Ya existe una invitación vigente para este usuario.',
            ]);
        }

        // Validar unicidad de email entre invitaciones vigentes
        $existePorEmail = Invitacion::where('email', $email)
            ->whereIn('estado', Invitacion::ESTADOS_VIGENTES)
            ->exists();

        if ($existePorEmail) {
            throw ValidationException::withMessages([
                'email' => 'Ya existe una invitación vigente para este correo.',
            ]);
        }

        return DB::transaction(function () use ($usuario, $email, $generadoPor, $motivo, $detalles) {
            // Generar token criptográficamente seguro
            $tokenPlano = Str::random(self::TOKEN_LENGTH);
            $tokenHash = hash('sha256', $tokenPlano);
            $expiraEn = now()->addHours(self::VALIDIDAD_HORAS);

            $invitacion = Invitacion::create([
                'usuario_id' => $usuario->id,
                'email' => $email,
                'token_hash' => $tokenHash,
                'expira_en' => $expiraEn,
                'estado' => Invitacion::ESTADO_PENDIENTE,
                'generado_por' => $generadoPor,
                'reenvios' => 0,
            ]);

            // Auditar creación de invitación
            AuditoriaUsuario::create([
                'usuario_id' => $usuario->id,
                'administrador_id' => $generadoPor,
                'accion' => 'invitar',
                'motivo' => $motivo,
                'detalles' => array_merge($detalles ?? [], [
                    'email' => $email,
                    'expira_en' => $expiraEn->toIso8601String(),
                    'invitacion_id' => $invitacion->id,
                ]),
            ]);

            return [
                'invitacion' => $invitacion,
                'token_plano' => $tokenPlano,
            ];
        });
    }

    /**
     * Enviar una invitación pendiente por correo.
     *
     * El envío es síncrono. Si el transporte de correo acepta el mensaje,
     * la invitación se marca como enviada. Si el envío falla (excepción),
     * la invitación queda en estado pendiente para poder reintentar.
     *
     * @param  int  $invitacionId
     * @param  string  $tokenPlano  Token en texto plano para la URL de activación
     * @return Invitacion
     * @throws ValidationException si la invitación no está pendiente
     * @throws \Throwable si el envío de correo falla
     */
    public function enviar(int $invitacionId, string $tokenPlano): Invitacion
    {
        $invitacion = Invitacion::where('id', $invitacionId)
            ->where('estado', Invitacion::ESTADO_PENDIENTE)
            ->firstOrFail();

        // Generar URL firmada temporal con el token de invitación como parámetro
        $urlActivacion = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'invitacion.mostrar',
            now()->addHours(self::VALIDIDAD_HORAS),
            ['token' => $tokenPlano]
        );

        // Enviar correo de forma síncrona. Si falla, se lanza excepción
        // y la invitación queda en estado pendiente para reintentar.
        \Illuminate\Support\Facades\Mail::to($invitacion->email)->send(
            new \App\Mail\InvitacionEnviada(
                $invitacion->usuario->name,
                $invitacion->email,
                $urlActivacion,
                $invitacion->expira_en
            )
        );

        // Solo si el envío tuvo éxito, marcar como enviada
        $invitacion->estado = Invitacion::ESTADO_ENVIADA;
        $invitacion->save();

        return $invitacion->fresh();
    }

    /**
     * Marcar una invitación como enviada.
     *
     * Solo se marca como enviada después de confirmar que el transporte
     * de correo aceptó el mensaje. Si el envío falla, la invitación queda
     * en estado pendiente para poder reintentar.
     *
     * @param  int  $invitacionId
     * @return Invitacion
     * @throws ValidationException
     * @deprecated Usar enviar() en su lugar.
     */
    public function marcarEnviada(int $invitacionId): Invitacion
    {
        $invitacion = Invitacion::where('id', $invitacionId)
            ->whereIn('estado', [Invitacion::ESTADO_PENDIENTE])
            ->firstOrFail();

        $invitacion->estado = Invitacion::ESTADO_ENVIADA;
        $invitacion->save();

        return $invitacion->fresh();
    }

    /**
     * Reenviar una invitación.
     *
     * Invalida la invitación anterior (revocada), genera un nuevo token,
     * incrementa el contador de reenvíos y devuelve el nuevo token plano.
     *
     * @param  int  $invitacionId
     * @param  int  $administradorId
     * @return array{invitacion: Invitacion, token_plano: string}
     * @throws ValidationException
     */
    public function reenviar(int $invitacionId, int $administradorId): array
    {
        return DB::transaction(function () use ($invitacionId, $administradorId) {
            $invitacion = Invitacion::where('id', $invitacionId)
                ->whereIn('estado', [Invitacion::ESTADO_PENDIENTE, Invitacion::ESTADO_ENVIADA, Invitacion::ESTADO_VENCIDA])
                ->lockForUpdate()
                ->firstOrFail();

            $usuario = User::where('id', $invitacion->usuario_id)->firstOrFail();
            $estadoAnterior = $invitacion->estado;

            // La anterior vigente se revoca; una vencida conserva su estado
            // (ya no es canjeable y su historia no debe reescribirse).
            if ($estadoAnterior !== Invitacion::ESTADO_VENCIDA) {
                $invitacion->estado = Invitacion::ESTADO_REVOCADA;
                $invitacion->save();
            }

            // Generar nuevo token
            $tokenPlano = Str::random(self::TOKEN_LENGTH);
            $tokenHash = hash('sha256', $tokenPlano);
            $expiraEn = now()->addHours(self::VALIDIDAD_HORAS);

            $nuevaInvitacion = Invitacion::create([
                'usuario_id' => $usuario->id,
                'email' => $invitacion->email,
                'token_hash' => $tokenHash,
                'expira_en' => $expiraEn,
                'estado' => Invitacion::ESTADO_PENDIENTE,
                'generado_por' => $administradorId,
                'reenvios' => $invitacion->reenvios + 1,
            ]);

            // Auditar reenvío
            AuditoriaUsuario::create([
                'usuario_id' => $usuario->id,
                'administrador_id' => $administradorId,
                'accion' => 'reenviar_invitacion',
                'motivo' => 'Reenvío de invitación',
                'detalles' => [
                    'email' => $invitacion->email,
                    'estado_anterior' => $estadoAnterior,
                    'invitacion_anterior_id' => $invitacion->id,
                    'nueva_invitacion_id' => $nuevaInvitacion->id,
                    'expira_en' => $expiraEn->toIso8601String(),
                    'reenvios' => $nuevaInvitacion->reenvios,
                ],
            ]);

            return [
                'invitacion' => $nuevaInvitacion,
                'token_plano' => $tokenPlano,
            ];
        });
    }

    /**
     * Revocar una invitación vigente.
     *
     * @param  int  $invitacionId
     * @param  int  $administradorId
     * @return Invitacion
     * @throws ValidationException
     */
    public function revocar(int $invitacionId, int $administradorId): Invitacion
    {
        $invitacion = Invitacion::where('id', $invitacionId)
            ->whereIn('estado', Invitacion::ESTADOS_VIGENTES)
            ->lockForUpdate()
            ->firstOrFail();

        $invitacion->estado = Invitacion::ESTADO_REVOCADA;
        $invitacion->save();

        // Auditar revocación
        AuditoriaUsuario::create([
            'usuario_id' => $invitacion->usuario_id,
            'administrador_id' => $administradorId,
            'accion' => 'revocar_invitacion',
            'motivo' => 'Revocación de invitación',
            'detalles' => [
                'email' => $invitacion->email,
                'invitacion_id' => $invitacion->id,
            ],
        ]);

        return $invitacion->fresh();
    }

    /**
     * Canjear una invitación: validar token, activar cuenta y establecer contraseña.
     *
     * Todo el proceso es transaccional: actualización de usuario, consumo del
     * token y auditoría se confirman juntos o se revierten juntos.
     *
     * @param  array{
     *   token: string,
     *   password: string,
     *   password_confirmation: string
     * }  $datos
     * @return User
     * @throws ValidationException
     */
    public function canjear(array $datos): User
    {
        $tokenPlano = $datos['token'];
        $password = $datos['password'];
        $passwordConfirmation = $datos['password_confirmation'];

        // Validar contraseña según reglas de Laravel
        if ($password !== $passwordConfirmation) {
            throw ValidationException::withMessages([
                'password' => 'Las contraseñas no coinciden.',
            ]);
        }

        if (strlen($password) < 8) {
            throw ValidationException::withMessages([
                'password' => 'La contraseña debe tener al menos 8 caracteres.',
            ]);
        }

        return DB::transaction(function () use ($tokenPlano, $password) {
            // Buscar invitación por hash del token con bloqueo de fila
            $tokenHash = hash('sha256', $tokenPlano);

            $invitacion = Invitacion::where('token_hash', $tokenHash)
                ->whereIn('estado', Invitacion::ESTADOS_VIGENTES)
                ->lockForUpdate()
                ->first();

            if (! $invitacion) {
                throw ValidationException::withMessages([
                    'token' => 'El token de invitación es inválido, está vencido, usado o revocado.',
                ]);
            }

            // Comparación segura de hashes para evitar ataques de tiempo
            $hashRecibido = hash('sha256', $tokenPlano);
            if (! hash_equals($invitacion->token_hash, $hashRecibido)) {
                throw ValidationException::withMessages([
                    'token' => 'El token de invitación es inválido, está vencido, usado o revocado.',
                ]);
            }

            // Verificar vencimiento
            if ($invitacion->expira_en->isPast()) {
                $invitacion->estado = Invitacion::ESTADO_VENCIDA;
                $invitacion->save();

                throw ValidationException::withMessages([
                    'token' => 'La invitación ha vencido.',
                ]);
            }

            $usuario = User::where('id', $invitacion->usuario_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Regla: solo se puede canjear si el usuario está en estado pendiente
            if ($usuario->estado_cuenta !== User::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'token' => 'La cuenta ya no está en estado pendiente de activación.',
                ]);
            }

            // Regla: no permitir canje si el usuario está desactivado temporalmente
            // o dado de baja (invitación nunca reactiva cuenta bloqueada)
            if ($usuario->estaBloqueada() && $usuario->estado_cuenta !== User::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'token' => 'La cuenta está bloqueada y no puede ser activada mediante invitación.',
                ]);
            }

            // Actualizar contraseña y activar cuenta
            $usuario->password = Hash::make($password);
            $usuario->password_cambiado = true;
            $usuario->estado_cuenta = User::ESTADO_ACTIVA;
            $usuario->activo = true;
            $usuario->desactivado_por = null;
            $usuario->desactivado_en = null;
            $usuario->motivo_desactivacion = null;
            $usuario->save();

            // Marcar invitación como usada
            $invitacion->estado = Invitacion::ESTADO_USADA;
            $invitacion->usado_en = now();
            $invitacion->save();

            // Auditar activación por invitación
            AuditoriaUsuario::create([
                'usuario_id' => $usuario->id,
                'administrador_id' => null, // El usuario mismo activa su cuenta
                'accion' => 'completar_invitacion',
                'motivo' => 'Activación de cuenta mediante invitación',
                'detalles' => [
                    'email' => $invitacion->email,
                    'invitacion_id' => $invitacion->id,
                ],
            ]);

            return $usuario->fresh();
        });
    }

    /**
     * Obtener una invitación por su ID.
     */
    public function encontrar(int $id): ?Invitacion
    {
        return Invitacion::find($id);
    }

    /**
     * Última invitación reenviable del usuario (pendiente, enviada o vencida):
     * la que usarían las acciones rápidas de /usuarios.
     */
    public function ultimaReenviableDeUsuario(int $usuarioId): ?Invitacion
    {
        return Invitacion::where('usuario_id', $usuarioId)
            ->whereIn('estado', [Invitacion::ESTADO_PENDIENTE, Invitacion::ESTADO_ENVIADA, Invitacion::ESTADO_VENCIDA])
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Obtener invitaciones vigentes de un usuario.
     */
    public function vigentesDeUsuario(int $usuarioId): \Illuminate\Database\Eloquent\Collection
    {
        return Invitacion::where('usuario_id', $usuarioId)
            ->whereIn('estado', Invitacion::ESTADOS_VIGENTES)
            ->get();
    }

    /**
     * Verificar si existe una invitación vigente para un email.
     */
    public function existeVigentePorEmail(string $email): bool
    {
        return Invitacion::where('email', $email)
            ->whereIn('estado', Invitacion::ESTADOS_VIGENTES)
            ->exists();
    }

    /**
     * Marcar invitaciones vencidas (para ser llamado por un job programado).
     */
    public function marcarVencidas(): int
    {
        return Invitacion::whereIn('estado', Invitacion::ESTADOS_VIGENTES)
            ->where('expira_en', '<', now())
            ->update(['estado' => Invitacion::ESTADO_VENCIDA]);
    }
}
