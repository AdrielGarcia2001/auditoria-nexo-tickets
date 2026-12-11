<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_fotos', function (Blueprint $table) {
            $table->string('ruta_original')->nullable()->after('ruta');
            $table->string('ruta_miniatura')->nullable()->after('ruta_original');
            $table->char('hash_sha256', 64)->nullable()->after('ruta_miniatura');
            $table->string('mime', 100)->nullable()->after('hash_sha256');
            $table->unsignedBigInteger('tamano_bytes')->nullable()->after('mime');
            $table->unsignedInteger('ancho')->nullable()->after('tamano_bytes');
            $table->unsignedInteger('alto')->nullable()->after('ancho');
            $table->string('nombre_original')->nullable()->after('alto');
            $table->string('drive_estado', 20)->nullable()->after('nombre_original');
            $table->boolean('limpieza_pendiente')->default(false)->after('drive_estado');
            $table->timestamp('deleted_at')->nullable()->after('direccion');
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')
                ->constrained('users')->nullOnDelete();
        });

        // Unicidad del hash solo entre fotografias ACTIVAS (las eliminadas
        // logicamente no bloquean volver a cargar el mismo archivo).
        DB::statement('CREATE UNIQUE INDEX ticket_user_hash_activo_unique ON ticket_fotos (ticket_id, user_id, hash_sha256) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS ticket_user_hash_activo_unique');

        Schema::table('ticket_fotos', function (Blueprint $table) {
            $table->dropForeign(['deleted_by']);
            $table->dropColumn([
                'ruta_original', 'ruta_miniatura', 'hash_sha256', 'mime', 'tamano_bytes',
                'ancho', 'alto', 'nombre_original', 'drive_estado', 'limpieza_pendiente',
                'deleted_at', 'deleted_by',
            ]);
        });
    }
};
