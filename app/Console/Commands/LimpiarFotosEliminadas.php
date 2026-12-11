<?php

namespace App\Console\Commands;

use App\Models\TicketFoto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Reintenta la limpieza fisica de fotografias eliminadas logicamente
 * (deleted_at no nulo). No restaura ninguna foto a la galeria ni toca
 * la copia remota de Drive (drive_estado eliminacion_pendiente se
 * conserva para la sincronizacion controlada).
 */
class LimpiarFotosEliminadas extends Command
{
    protected $signature = 'fotos:limpiar-eliminadas {--dry-run}';

    protected $description = 'Elimina los archivos locales restantes de fotografias eliminadas logicamente.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limpiadas = 0;
        $errores = 0;

        $eliminadas = TicketFoto::query()->whereNotNull('deleted_at')->get();

        foreach ($eliminadas as $foto) {
            $rutas = array_values(array_filter(array_unique([
                $foto->ruta_original,
                $foto->ruta,
                $foto->ruta_miniatura,
            ])));

            $restantes = [];
            foreach ($rutas as $ruta) {
                if (Storage::disk('local')->exists($ruta) || Storage::disk('public')->exists($ruta)) {
                    $restantes[] = $ruta;
                }
            }

            if ($dryRun) {
                $this->line("[dry-run] foto #{$foto->id}: quedan ".count($restantes)." archivo(s): ".implode(', ', $restantes));
                continue;
            }

            $ok = true;
            foreach ($restantes as $ruta) {
                $ok = Storage::disk('local')->delete($ruta) && $ok;
                $ok = Storage::disk('public')->delete($ruta) && $ok;
            }

            if ($ok) {
                if ($foto->limpieza_pendiente) {
                    $foto->forceFill(['limpieza_pendiente' => false])->save();
                }
                $limpiadas++;
                $this->info("Limpieza completa foto #{$foto->id}");
            } else {
                $errores++;
                $this->error("No se pudo limpiar completamente la foto #{$foto->id}");
            }
        }

        $this->newLine();
        $this->line("Eliminadas revisadas: {$eliminadas->count()}");
        $this->line($dryRun ? 'Limpiadas: 0 (dry-run)' : "Limpiadas: {$limpiadas}");
        $this->line("Errores: {$errores}");

        return $errores > 0 ? self::FAILURE : self::SUCCESS;
    }
}
