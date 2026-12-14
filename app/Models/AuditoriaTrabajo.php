<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Verificacion de un auditor sobre un trabajo/ticket.
 *
 * Registro INMUTABLE: una auditoria registrada no se edita ni se elimina;
 * para corregir o volver a revisar se crea un registro nuevo. Tampoco
 * altera el ticket (su estado y datos operativos quedan intactos).
 *
 * @property int $id
 * @property string $resultado
 * @property \Illuminate\Support\Carbon|null $created_at
 */
#[Fillable(['ticket_id', 'auditor_id', 'resultado', 'observaciones'])]
class AuditoriaTrabajo extends Model
{
    public const RESULTADO_CONFORME = 'CONFORME';
    public const RESULTADO_CON_OBSERVACIONES = 'CON_OBSERVACIONES';
    public const RESULTADO_TRABAJO_INCOMPLETO = 'TRABAJO_INCOMPLETO';
    public const RESULTADO_FALTA_EVIDENCIA = 'FALTA_EVIDENCIA';

    /** @var array<int, string> Valores controlados de resultado. */
    public const RESULTADOS = [
        self::RESULTADO_CONFORME,
        self::RESULTADO_CON_OBSERVACIONES,
        self::RESULTADO_TRABAJO_INCOMPLETO,
        self::RESULTADO_FALTA_EVIDENCIA,
    ];

    /** @var array<string, string> */
    public const RESULTADOS_LABELS = [
        self::RESULTADO_CONFORME => 'Conforme',
        self::RESULTADO_CON_OBSERVACIONES => 'Con observaciones',
        self::RESULTADO_TRABAJO_INCOMPLETO => 'Trabajo incompleto',
        self::RESULTADO_FALTA_EVIDENCIA => 'Falta evidencia',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Las auditorias registradas no pueden modificarse.');
        });

        static::deleting(function (): void {
            throw new LogicException('Las auditorias registradas no pueden eliminarse.');
        });
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** Usuario auditor autor de la verificacion (siempre el autenticado). */
    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_id');
    }

    public function esConforme(): bool
    {
        return $this->resultado === self::RESULTADO_CONFORME;
    }

    public function resultadoLabel(): string
    {
        return self::RESULTADOS_LABELS[$this->resultado] ?? $this->resultado;
    }
}
