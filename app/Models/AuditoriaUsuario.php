<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['usuario_id', 'administrador_id', 'accion', 'motivo', 'detalles'])]
class AuditoriaUsuario extends Model
{
    public $timestamps = false;

    protected $casts = [
        'detalles' => 'array',
        'created_at' => 'datetime',
    ];

    protected $table = 'auditorias_usuarios';

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function administrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administrador_id');
    }
}
