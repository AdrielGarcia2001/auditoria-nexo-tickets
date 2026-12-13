<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migration.
     *
     * Tabla de auditoría de cambios de ciclo de vida de cuentas de usuario.
     * Registra quién, cuándo, qué acción y por qué se modificó el estado de una cuenta.
     *
     * Las FK usan nullOnDelete para preservar la auditoría incluso si el
     * administrador o el usuario afectado dejan de existir en el futuro.
     * No se usa cascadeOnDelete: la auditoría histórica nunca se borra.
     */
    public function up(): void
    {
        Schema::create('auditorias_usuarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->nullOnDelete();
            $table->foreignId('administrador_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion', 50);
            $table->text('motivo')->nullable();
            $table->jsonb('detalles')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['usuario_id', 'created_at']);
            $table->index(['administrador_id', 'created_at']);
            $table->index('accion');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('auditorias_usuarios');
    }
};
