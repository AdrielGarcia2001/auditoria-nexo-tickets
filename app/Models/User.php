<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'area', 'telefono', 'activo',
    'estado_cuenta', 'desactivado_por', 'desactivado_en', 'motivo_desactivacion',
    'password_cambiado', 'google_refresh_token'])]
#[Hidden(['password', 'remember_token', 'google_refresh_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPERVISOR = 'supervisor';
    public const ROLE_TECNICO = 'tecnico';
    public const ROLE_AUDITOR = 'auditor';

    public const AREA_MANTENIMIENTO = 'mantenimiento';
    public const AREA_LIMPIEZA = 'limpieza';

    // Estados de cuenta
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_ACTIVA = 'activa';
    public const ESTADO_DESACTIVADA_TEMPORAL = 'desactivada_temporal';
    public const ESTADO_BAJA_DEFINITIVA = 'baja_definitiva';

    /** Estados que permiten iniciar sesión. */
    public const ESTADOS_ACTIVOS = [self::ESTADO_ACTIVA];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'desactivado_en' => 'datetime',
            'ultimo_seen_at' => 'datetime',
            'google_refresh_token' => 'encrypted',
        ];
    }

    /** El usuario puede entrar: cuenta activa y estado_cuenta = activa. */
    public function puedeEntrar(): bool
    {
        return $this->activo && $this->estado_cuenta === self::ESTADO_ACTIVA;
    }

    /** Estado funcional de la cuenta. */
    public function esPendiente(): bool
    {
        return $this->estado_cuenta === self::ESTADO_PENDIENTE;
    }

    /** La cuenta está activa y operativa. */
    public function esActiva(): bool
    {
        return $this->estado_cuenta === self::ESTADO_ACTIVA;
    }

    /** La cuenta está desactivada temporalmente por un administrador. */
    public function esDesactivadaTemporal(): bool
    {
        return $this->estado_cuenta === self::ESTADO_DESACTIVADA_TEMPORAL;
    }

    /** La cuenta fue dada de baja definitiva. */
    public function esBajaDefinitiva(): bool
    {
        return $this->estado_cuenta === self::ESTADO_BAJA_DEFINITIVA;
    }

    /** La cuenta está bloqueada (no puede iniciar sesión). */
    public function estaBloqueada(): bool
    {
        return in_array($this->estado_cuenta, [
            self::ESTADO_PENDIENTE,
            self::ESTADO_DESACTIVADA_TEMPORAL,
            self::ESTADO_BAJA_DEFINITIVA,
        ], true);
    }

    /** Si es true, al loguearse debe cambiar la contraseña obligatoriamente.
     *  El admin está exento: entra siempre con su contraseña vigente. */
    public function necesitaCambiarPassword(): bool
    {
        if ($this->isAdmin()) {
            return false;
        }

        return ! $this->password_cambiado;
    }

    /** Texto amigable del perfil (rol + area). */
    public function perfilLabel(): string
    {
        return match (true) {
            $this->isTecnico() => 'Técnico de '.($this->area === self::AREA_LIMPIEZA ? 'limpieza' : 'cuadrilla'),
            $this->isAdmin() => 'Administrador',
            $this->isAuditor() => 'Auditor',
            default => 'Supervisor',
        };
    }

    // ====== roles ======

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSupervisor(): bool
    {
        return $this->role === self::ROLE_SUPERVISOR;
    }

    public function isTecnico(): bool
    {
        return $this->role === self::ROLE_TECNICO;
    }

    public function isAuditor(): bool
    {
        return $this->role === self::ROLE_AUDITOR;
    }

    /** Admin y supervisor pueden gestionar tickets (el tecnico solo ve los suyos). */
    public function puedeGestionar(): bool
    {
        return $this->isAdmin() || $this->isSupervisor();
    }

    /** Solo el admin cierra y reabre. */
    public function puedeCerrar(): bool
    {
        return $this->isAdmin();
    }

    // ====== relaciones ======

    public function asignaciones(): HasMany
    {
        return $this->hasMany(TicketAsignacion::class, 'tecnico_id');
    }

    public function ticketsAsignados(): HasMany
    {
        return $this->hasManyThrough(
            Ticket::class,
            TicketAsignacion::class,
            'tecnico_id', // clave foranea en ticket_asignaciones
            'id',         // clave foranea en tickets
            'id',         // clave local en users
            'ticket_id'   // clave local en ticket_asignaciones
        );
    }

    public function sitiosFijos(): HasMany
    {
        return $this->hasMany(TecnicoSitio::class, 'tecnico_id');
    }

    public function registrosGps(): HasMany
    {
        return $this->hasMany(RegistroGps::class);
    }

    // ====== supervisor <-> tecnicos ======

    /** Relación directa con la tabla supervisor_tecnicos (solo si es supervisor). */
    public function tecnicosAsignados(): HasMany
    {
        return $this->hasMany(SupervisorTecnico::class, 'supervisor_id');
    }

    /** IDs de los técnicos bajo este supervisor. */
    public function tecnicoIds(): array
    {
        if (! $this->isSupervisor()) {
            return [];
        }

        return $this->tecnicosAsignados()
            ->pluck('tecnico_id')
            ->all();
    }

    /**
     * Técnicos activos bajo este supervisor (relación muchos a muchos).
     * Solo para seleccionarlos en asignaciones nuevas: las bajas (y cualquier
     * cuenta no activa) quedan fuera. El historial en tickets usa la relacion
     * inversa Ticket::tecnicos(), que no filtra por estado.
     */
    public function tecnicos(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'supervisor_tecnicos', 'supervisor_id', 'tecnico_id')
            ->where('role', self::ROLE_TECNICO)
            ->where('activo', true)
            ->where('users.estado_cuenta', self::ESTADO_ACTIVA)
            ->orderBy('name');
    }

    /** Verifica si un técnico pertenece a este supervisor. */
    public function tieneTecnico(User $tecnico): bool
    {
        if (! $this->isSupervisor()) {
            return false;
        }

        return SupervisorTecnico::query()
            ->where('supervisor_id', $this->id)
            ->where('tecnico_id', $tecnico->id)
            ->exists();
    }

    // ====== supervisor <-> zonas ======

    /** Relación directa con la tabla supervisor_zonas (solo si es supervisor). */
    public function zonasAsignadas(): HasMany
    {
        return $this->hasMany(SupervisorZona::class, 'supervisor_id');
    }

    /** IDs de las zonas asignadas a este supervisor. */
    public function zonaIds(): array
    {
        if (! $this->isSupervisor()) {
            return [];
        }

        return $this->zonasAsignadas()
            ->pluck('zona_id')
            ->all();
    }

    /**
     * Provincias (codigos) autorizadas para este supervisor.
     * Fuente unica: config/nexo.php (provincias_operativas). Hoy solo
     * Formosa (A36); ampliar la lista ahi alcanza para todo el sistema.
     *
     * @return array<int, string>
     */
    public function provinciasAutorizadas(): array
    {
        if (! $this->isSupervisor()) {
            return [];
        }

        $codigos = config('nexo.provincias_operativas', []);

        return collect(is_array($codigos) ? $codigos : [])
            ->map(fn ($codigo) => strtoupper(trim((string) $codigo)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** Zonas activas asignadas a este supervisor. */
    public function zonas(): HasMany
    {
        return $this->hasMany(Zona::class)
            ->whereIn('id', $this->zonaIds())
            ->where('activo', true)
            ->orderBy('nombre');
    }

    /** Verifica si este supervisor gestiona una zona. */
    public function tieneZona(Zona $zona): bool
    {
        if (! $this->isSupervisor()) {
            return false;
        }

        return SupervisorZona::query()
            ->where('supervisor_id', $this->id)
            ->where('zona_id', $zona->id)
            ->exists();
    }

    // ====== scopes de estado de cuenta ======

    public function scopeActivas(Builder $q): Builder
    {
        return $q->where('activo', true)->where('estado_cuenta', self::ESTADO_ACTIVA);
    }

    public function scopeBloqueadas(Builder $q): Builder
    {
        return $q->whereIn('estado_cuenta', [
            self::ESTADO_PENDIENTE,
            self::ESTADO_DESACTIVADA_TEMPORAL,
            self::ESTADO_BAJA_DEFINITIVA,
        ]);
    }

    public function scopePorEstado(Builder $q, string $estado): Builder
    {
        return $q->where('estado_cuenta', $estado);
    }
}
