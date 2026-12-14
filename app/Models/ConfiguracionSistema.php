<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['clave', 'valor'])]
class ConfiguracionSistema extends Model
{
    protected $table = 'configuraciones_sistema';
    protected $primaryKey = 'clave';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $casts = [
        'actualizado_en' => 'datetime',
    ];

    public static function get(string $clave, $default = null): ?string
    {
        $config = self::where('clave', $clave)->first();
        return $config?->valor ?? $default;
    }

    public static function set(string $clave, ?string $valor): void
    {
        self::updateOrCreate(
            ['clave' => $clave],
            ['valor' => $valor]
        );
    }
}
