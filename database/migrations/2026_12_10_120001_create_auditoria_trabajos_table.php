<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_trabajos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->foreignId('auditor_id')->constrained('users')->cascadeOnDelete();
            // CONFORME | CON_OBSERVACIONES | TRABAJO_INCOMPLETO | FALTA_EVIDENCIA
            $table->string('resultado', 30);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['ticket_id', 'created_at']);
            $table->index('auditor_id');
            $table->index('resultado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_trabajos');
    }
};
