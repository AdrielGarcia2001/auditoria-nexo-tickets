<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La FK de auditorias_usuarios.usuario_id se creo con nullOnDelete pero la
     * columna quedo NOT NULL: al eliminar un usuario sin historial, el SET NULL
     * viola la restriccion y la auditoria de eliminacion no puede sobrevivir.
     * Se hace nullable para que el borrado fisico deje la fila auditada con
     * usuario_id en null y el snapshot en detalles (como siempre se documento).
     */
    public function up(): void
    {
        Schema::table('auditorias_usuarios', function (Blueprint $table) {
            $table->foreignId('usuario_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('auditorias_usuarios', function (Blueprint $table) {
            $table->foreignId('usuario_id')->nullable(false)->change();
        });
    }
};
