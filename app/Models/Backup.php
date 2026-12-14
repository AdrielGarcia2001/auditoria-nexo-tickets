<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'nombre_archivo', 'tipo', 'metodo', 'comprimido', 'tamano_bytes', 'creado_en', 'creado_por', 'notas',
])]
class Backup extends Model
{
    protected $table = 'backups';

    protected $casts = [
        'tamano_bytes' => 'integer',
        'comprimido' => 'boolean',
        'creado_en' => 'datetime',
    ];

    public $timestamps = false;

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
