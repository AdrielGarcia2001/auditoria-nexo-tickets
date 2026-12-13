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
     * Tabla de invitaciones de usuarios.
     *
     * - usuario_id NOT NULL: la invitación está asociada a un usuario existente
     *   (creado previamente por el administrador con estado pendiente).
     * - token_hash: hash SHA-256 del token de invitación (nunca se guarda el
     *   token en texto plano).
     * - estado: pendiente, enviada, usada, vencida, revocada.
     * - generado_por: administrador que creó la invitación.
     * - reenvios: contador de reenvíos.
     *
     * Índice parcial único de PostgreSQL: permite una sola invitación vigente
     * (pendiente o enviada) por email. Laravel Schema Builder no soporta
     * directamente índices parciales con WHERE, por lo que se ejecuta SQL nativo.
     */
    public function up(): void
    {
        Schema::create('invitaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('users')->cascadeOnDelete();
            $table->string('email', 255);
            $table->string('token_hash', 255)->unique();
            $table->timestamp('expira_en');
            $table->timestamp('usado_en')->nullable();
            $table->string('estado', 30)->default('pendiente');
            $table->foreignId('generado_por')->constrained('users')->cascadeOnDelete();
            $table->integer('reenvios')->default(0);
            $table->timestamps();

            $table->index('usuario_id');
            $table->index('token_hash');
            $table->index('expira_en');
            $table->index('estado');
            $table->index('email');
        });

        // Índice parcial único: una sola invitación vigente por email
        // (pendiente o enviada). Permite múltiples invitaciones históricas
        // (usada, vencida, revocada) para el mismo email.
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                "CREATE UNIQUE INDEX idx_invitaciones_email_vigente
                 ON invitaciones (email)
                 WHERE estado IN ('pendiente', 'enviada')"
            );
        }
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_invitaciones_email_vigente');
        }

        Schema::dropIfExists('invitaciones');
    }
};
