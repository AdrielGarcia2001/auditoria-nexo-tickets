<?php

namespace App\Services;

use App\Models\AuditoriaUsuario;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Servicio centralizado de recuperación de contraseña.
 *
 * Gestiona el flujo completo de recuperación:
 * solicitud de token, envío de correo, validación de token y restablecimiento
 * de contraseña.
 *
 * Reglas de seguridad:
 *   - Solo usuarios con estado_cuenta = 'activa' pueden solicitar y completar
 *     recuperación.
 *   - Tokens generados criptográficamente seguros (Str::random(60)).
 *   - Token almacenado únicamente como hash (hash('sha256', $token)).
 *   - El token en texto plano existe solo durante la generación y el envío.
 *   - Comparación de tokens con hash_equals() para evitar ataques de tiempo.
 *   - Un solo uso: el token se invalida tras un restablecimiento exitoso.
 *   - Vencimiento configurable (60 minutos, ver config/auth.php).
 *   - Todo el restablecimiento es transaccional.
 *   - Auditoría: solicitud de recuperación y contraseña restablecida.
 *   - Nunca se registra el token original ni la contraseña.
 *   - No se puede recuperar una cuenta no habilitada (pendiente, desactivada,
 *     baja definitiva).
 *   - No se modifican roles, área ni información histórica del usuario.
 */
class RecuperacionService
{
    public const TOKEN_LENGTH = 60;

    /**
     * Solicitar recuperación de contraseña para un correo dado.
     *
     * Valida que el usuario exista y esté activo. Genera un token de
     * recuperación, lo almacena como hash en password_reset_tokens y devuelve
     * el token en texto plano para ser enviado por correo.
     *
     * @param  array{
     *   email: string,
     *   motivo?: string,
     *   detalles?: array
     * }  $datos
     * @return array{usuario: User, token_plano: string}
     * @throws ValidationException
     */
    public function solicitar(array $datos): array
    {
        $email = $datos['email'];
        $motivo = $datos['motivo'] ?? null;
        $detalles = $datos['detalles'] ?? null;

        $usuario = User::where('email', $email)->first();

        // El correo no existe: error controlado, sin revelar si existe o no
        // más allá del mensaje genérico definido funcionalmente.
        if (! $usuario) {
            throw ValidationException::withMessages([
                'email' => 'El correo no está registrado en SIGO-NEXO.',
            ]);
        }

        // Solo cuentas activas pueden recuperar contraseña
        if (! $usuario->puedeEntrar()) {
            throw ValidationException::withMessages([
                'email' => 'El correo no está registrado en SIGO-NEXO.',
            ]);
        }

        return DB::transaction(function () use ($usuario, $motivo, $detalles) {
            // Generar token criptográficamente seguro
            $tokenPlano = Str::random(self::TOKEN_LENGTH);
            $tokenHash = hash('sha256', $tokenPlano);

            // Almacenar token en password_reset_tokens (un solo uso por email)
            \App\Models\PasswordResetToken::updateOrCreate(
                ['email' => $usuario->email],
                [
                    'token' => $tokenHash,
                    'created_at' => now(),
                ]
            );

            // Auditar solicitud de recuperación
            AuditoriaUsuario::create([
                'usuario_id' => $usuario->id,
                'administrador_id' => null, // El usuario mismo solicita
                'accion' => 'solicitar_recuperacion',
                'motivo' => $motivo,
                'detalles' => array_merge($detalles ?? [], [
                    'email' => $usuario->email,
                ]),
            ]);

            return [
                'usuario' => $usuario,
                'token_plano' => $tokenPlano,
            ];
        });
    }

    /**
     * Completar recuperación de contraseña: validar token y establecer
     * nueva contraseña.
     *
     * Todo el proceso es transaccional: validación de token, actualización
     * de contraseña, invalidación de token y auditoría se confirman juntos
     * o se revierten juntos.
     *
     * @param  array{
     *   token: string,
     *   email: string,
     *   password: string,
     *   password_confirmation: string
     * }  $datos
     * @return User
     * @throws ValidationException
     */
    public function completar(array $datos): User
    {
        $tokenPlano = $datos['token'];
        $email = $datos['email'];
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

        return DB::transaction(function () use ($tokenPlano, $email, $password) {
            // Buscar token de recuperación con bloqueo de fila
            $tokenHash = hash('sha256', $tokenPlano);

            $resetToken = \App\Models\PasswordResetToken::where('email', $email)
                ->lockForUpdate()
                ->first();

            if (! $resetToken) {
                throw ValidationException::withMessages([
                    'token' => 'El token de recuperación es inválido, está vencido o ya fue usado.',
                ]);
            }

            // Comparación segura de hashes para evitar ataques de tiempo
            if (! hash_equals($resetToken->token, $tokenHash)) {
                throw ValidationException::withMessages([
                    'token' => 'El token de recuperación es inválido, está vencido o ya fue usado.',
                ]);
            }

            // Verificar vencimiento (60 minutos, config/auth.php)
            if ($resetToken->created_at && $resetToken->created_at->addMinutes(60)->isPast()) {
                $resetToken->delete();

                throw ValidationException::withMessages([
                    'token' => 'El token de recuperación ha vencido.',
                ]);
            }

            $usuario = User::where('email', $email)
                ->lockForUpdate()
                ->firstOrFail();

            // Regla: solo usuarios activos pueden completar recuperación
            if (! $usuario->puedeEntrar()) {
                throw ValidationException::withMessages([
                    'email' => 'La cuenta no está habilitada para recuperación de contraseña.',
                ]);
            }

            // Actualizar contraseña y marcar como cambiada
            $usuario->password = Hash::make($password);
            $usuario->password_cambiado = true;
            $usuario->save();

            // Invalidar todas las sesiones activas del usuario después del cambio
            // de contraseña. Esto obliga a iniciar sesión de nuevo en todos los
            // dispositivos donde hubiera una sesión previa.
            // Usa la conexión configurada para sesiones (SESSION_CONNECTION) o la
            // conexión predeterminada de la aplicación si no está definida.
            $sessionConnection = config('session.connection') ?: config('database.default');
            DB::connection($sessionConnection)
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $usuario->id)
                ->delete();

            // Invalidar el token (un solo uso)
            $resetToken->delete();

            // Auditar restablecimiento de contraseña
            AuditoriaUsuario::create([
                'usuario_id' => $usuario->id,
                'administrador_id' => null, // El usuario mismo ejecuta
                'accion' => 'restablecer_contrasena',
                'motivo' => 'Recuperación de contraseña completada',
                'detalles' => [
                    'email' => $usuario->email,
                ],
            ]);

            return $usuario->fresh();
        });
    }

    /**
     * Verificar si existe un token de recuperación válido para un email.
     */
    public function tokenValido(string $email, string $token): bool
    {
        $tokenHash = hash('sha256', $token);

        $resetToken = \App\Models\PasswordResetToken::where('email', $email)
            ->where('token', $tokenHash)
            ->first();

        if (! $resetToken) {
            return false;
        }

        if ($resetToken->created_at && $resetToken->created_at->addMinutes(60)->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Invalidar todos los tokens de recuperación de un usuario.
     */
    public function invalidarTokens(string $email): int
    {
        return \App\Models\PasswordResetToken::where('email', $email)->delete();
    }
}
