<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['usuario_id', 'email', 'token_hash', 'expira_en', 'usado_en', 'estado', 'generado_por', 'reenvios'])]
class Invitacion extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_ENVIADA = 'enviada';
    public const ESTADO_USADA = 'usada';
    public const ESTADO_VENCIDA = 'vencida';
    public const ESTADO_REVOCADA = 'revocada';

    /** Estados que se consideran vigentes (pueden ser canjeados). */
    public const ESTADOS_VIGENTES = [self::ESTADO_PENDIENTE, self::ESTADO_ENVIADA];

    /** Estados que se consideran consumidos o inválidos. */
    public const ESTADOS_FINALES = [self::ESTADO_USADA, self::ESTADO_VENCIDA, self::ESTADO_REVOCADA];

    protected $table = 'invitaciones';

    protected $casts = [
        'expira_en' => 'datetime',
        'usado_en' => 'datetime',
        'reenvios' => 'integer',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function generadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generado_por');
    }

    /** Verifica si la invitación está vigente (puede ser canjeada). */
    public function esVigente(): bool
    {
        return in_array($this->estado, self::ESTADOS_VIGENTES, true)
            && $this->expira_en->isFuture();
    }

    /** Verifica si la invitación ya fue usada. */
    public function esUsada(): bool
    {
        return $this->estado === self::ESTADO_USADA;
    }

    /** Verifica si la invitación está vencida. */
    public function estaVencida(): bool
    {
        return $this->expira_en->isPast();
    }

    /** Verifica si la invitación está revocada. */
    public function esRevocada(): bool
    {
        return $this->estado === self::ESTADO_REVOCADA;
    }
}
