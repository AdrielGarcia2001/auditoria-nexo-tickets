<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migration.
     *
     * Agrega campos de ciclo de vida de cuenta a la tabla users:
     * - estado_cuenta: estado funcional de la cuenta (pendiente, activa, desactivada_temporal, baja_definitiva)
     * - desactivado_por: administrador que ejecutó la desactivación/baja
     * - desactivado_en: fecha/hora de la operación
     * - motivo_desactivacion: motivo registrado por el administrador
     *
     * Estrategia de datos existentes:
     * - usuarios con activo=true -> estado_cuenta = 'activa'
     * - usuarios con activo=false -> estado_cuenta = 'desactivada_temporal' (estrategia conservadora:
     *   no asume baja definitiva irreversible sin evidencia real)
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('estado_cuenta', 30)->default('activa')->after('activo');
            $table->foreignId('desactivado_por')->nullable()->constrained('users')->nullOnDelete()->after('estado_cuenta');
            $table->timestamp('desactivado_en')->nullable()->after('desactivado_por');
            $table->text('motivo_desactivacion')->nullable()->after('desactivado_en');
        });

        // Clasificar usuarios existentes según su valor de activo
        // activo=true -> 'activa'
        DB::table('users')->where('activo', true)->update(['estado_cuenta' => 'activa']);

        // activo=false -> 'desactivada_temporal' (estrategia conservadora,
        // no asumimos baja definitiva irreversible sin evidencia real)
        DB::table('users')->where('activo', false)->update(['estado_cuenta' => 'desactivada_temporal']);
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('desactivado_por');
            $table->dropColumn(['estado_cuenta', 'desactivado_por', 'desactivado_en', 'motivo_desactivacion']);
        });
    }
};
