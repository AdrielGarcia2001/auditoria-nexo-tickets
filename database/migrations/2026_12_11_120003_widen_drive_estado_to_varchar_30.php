<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 'eliminacion_pendiente' tiene 21 caracteres y no entra en varchar(20).
        Schema::table('ticket_fotos', function (Blueprint $table) {
            $table->string('drive_estado', 30)->nullable()->change();
        });
    }

    public function down(): void
    {
        $existenLargos = DB::table('ticket_fotos')
            ->whereNotNull('drive_estado')
            ->whereRaw('LENGTH(drive_estado) > 20')
            ->exists();

        if ($existenLargos) {
            throw new RuntimeException(
                'No se puede revertir drive_estado a varchar(20): existen valores de mas de 20 caracteres (p. ej. eliminacion_pendiente).'
            );
        }

        Schema::table('ticket_fotos', function (Blueprint $table) {
            $table->string('drive_estado', 20)->nullable()->change();
        });
    }
};
