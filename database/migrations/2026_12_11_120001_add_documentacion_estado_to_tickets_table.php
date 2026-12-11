<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            // Estado documental independiente del campo historico `documentacion` (Excel).
            // Los tickets existentes nacen PENDIENTE: no se interpreta el texto importado.
            $table->string('documentacion_estado', 20)->default('pendiente')->after('documentacion');
            $table->foreignId('documentacion_marcada_por')->nullable()->after('documentacion_estado')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('documentacion_marcada_at')->nullable()->after('documentacion_marcada_por');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['documentacion_marcada_por']);
            $table->dropColumn(['documentacion_estado', 'documentacion_marcada_por', 'documentacion_marcada_at']);
        });
    }
};
