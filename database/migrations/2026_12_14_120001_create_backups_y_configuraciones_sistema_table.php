<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_archivo'); // archivo físico en storage/app/private/backups
            $table->string('tipo')->default('manual'); // manual, automatico, pre-reinicio
            $table->string('metodo')->default('directo'); // directo, descarga
            $table->boolean('comprimido')->default(false);
            $table->unsignedBigInteger('tamano_bytes')->default(0);
            $table->timestamp('creado_en')->useCurrent();
            $table->foreignId('creado_por')->constrained('users')->cascadeOnDelete();
            $table->text('notas')->nullable();
        });

        // Tabla de configuración del sistema (frecuencia de respaldo automático, etc.)
        Schema::create('configuraciones_sistema', function (Blueprint $table) {
            $table->string('clave')->primary();
            $table->text('valor')->nullable();
            $table->timestamp('actualizado_en')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
        Schema::dropIfExists('configuraciones_sistema');
    }
};
