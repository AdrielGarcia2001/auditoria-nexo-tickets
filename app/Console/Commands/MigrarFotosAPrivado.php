<?php

namespace App\Console\Commands;

use App\Models\TicketFoto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Migra las fotografias historicas del disco publico al privado.
 *
 * Uso:
 *   php artisan fotos:migrar-a-privado --dry-run
 *   php artisan fotos:migrar-a-privado
 *   php artisan fotos:migrar-a-privado --eliminar-publicos
 *
 * La copia se verifica por SHA-256 antes de actualizar la referencia y
 * el original publico solo se elimina con --eliminar-publicos explicito.
 */
class MigrarFotosAPrivado extends Command
{
    protected $signature = 'fotos:migrar-a-privado {--dry-run} {--eliminar-publicos}';

    protected $description = 'Copia las fotografias historicas del disco publico al privado y actualiza sus referencias.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $eliminarPublicos = (bool) $this->option('eliminar-publicos');

        $encontrados = 0;
        $migrados = 0;
        $faltantes = 0;
        $errores = 0;

        foreach (TicketFoto::query()->whereNotNull('ruta')->cursor() as $foto) {
            $ruta = $foto->ruta;

            if (! Storage::disk('public')->exists($ruta)) {
                $faltantes++;
                $this->warn("FALTA en publico: foto #{$foto->id} {$ruta}");
                continue;
            }

            $encontrados++;
            $destino = "fotos-tickets/{$foto->ticket_id}/originales/".basename($ruta);

            if ($dryRun) {
                $this->line("[dry-run] foto #{$foto->id}: public/{$ruta} -> local/{$destino}");
                continue;
            }

            try {
                $contenido = Storage::disk('public')->get($ruta);
                Storage::disk('local')->put($destino, $contenido);

                $hashOrigen = hash('sha256', (string) $contenido);
                $hashCopia = hash('sha256', (string) Storage::disk('local')->get($destino));

                if (! hash_equals($hashOrigen, $hashCopia)) {
                    $errores++;
                    $this->error("No verifico la copia de la foto #{$foto->id}; referencia no actualizada.");

                    continue;
                }

                $foto->forceFill([
                    'ruta_original' => $destino,
                    'hash_sha256' => $hashOrigen,
                    'mime' => Storage::disk('public')->mimeType($ruta),
                    'tamano_bytes' => Storage::disk('public')->size($ruta),
                ])->save();

                if ($eliminarPublicos) {
                    Storage::disk('public')->delete($ruta);
                }

                $migrados++;
                $this->info("Migrada foto #{$foto->id} -> {$destino}");
            } catch (\Throwable $e) {
                $errores++;
                $this->error("Error migrando foto #{$foto->id}: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->line("Encontrados en publico: {$encontrados}");
        $this->line("Faltantes: {$faltantes}");
        $this->line($dryRun ? 'Migrados: 0 (dry-run)' : "Migrados: {$migrados}");
        $this->line("Errores: {$errores}");

        return $errores > 0 ? self::FAILURE : self::SUCCESS;
    }
}
