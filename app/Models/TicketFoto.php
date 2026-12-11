<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ticket_id', 'user_id', 'tipo', 'ruta', 'ruta_original', 'ruta_miniatura',
    'hash_sha256', 'mime', 'tamano_bytes', 'ancho', 'alto', 'nombre_original',
    'drive_url', 'drive_estado', 'limpieza_pendiente',
    'lat', 'lng', 'direccion', 'tomada_at', 'deleted_at', 'deleted_by'])]
class TicketFoto extends Model
{
    protected $table = 'ticket_fotos';

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'direccion' => 'string',
        'tomada_at' => 'datetime',
        'deleted_at' => 'datetime',
        'tamano_bytes' => 'integer',
        'ancho' => 'integer',
        'alto' => 'integer',
        'limpieza_pendiente' => 'boolean',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function esEliminada(): bool
    {
        return $this->deleted_at !== null;
    }
}
