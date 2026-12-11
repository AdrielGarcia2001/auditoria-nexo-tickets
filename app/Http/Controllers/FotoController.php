<?php

namespace App\Http\Controllers;

use App\Models\TicketFoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sirve fotografias de tickets con autorizacion (disco privado para las
 * nuevas; disco publico solo como origen de las historicas aun no migradas).
 * Nunca se enlazan URLs directas del disco publico desde las vistas.
 */
class FotoController extends Controller
{
    public function show(TicketFoto $foto, string $variante = 'derivado'): StreamedResponse
    {
        abort_unless(in_array($variante, ['original', 'derivado', 'miniatura'], true), 404);

        $ticket = $foto->ticket;
        abort_unless($ticket, 404);

        Gate::authorize('view', $ticket);

        // Una foto eliminada logicamente solo continua consultable por
        // admin/auditor (historico); para el resto ya no existe en galeria.
        $usuario = auth()->user();
        if ($foto->esEliminada() && ! ($usuario->isAdmin() || $usuario->isAuditor())) {
            abort(404);
        }

        [$disk, $path] = $this->resolverArchivo($foto, $variante);
        abort_unless($path && Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path);
    }

    /** @return array{0: string, 1: ?string} disco y ruta a servir */
    private function resolverArchivo(TicketFoto $foto, string $variante): array
    {
        $rutaVariante = match ($variante) {
            'original' => $foto->ruta_original ?: $foto->ruta,
            'miniatura' => $foto->ruta_miniatura ?: $foto->ruta,
            default => $foto->ruta,
        };

        if ($rutaVariante && Storage::disk('local')->exists($rutaVariante)) {
            return ['local', $rutaVariante];
        }

        // Historica todavia en el disco publico (migrable con fotos:migrar-a-privado)
        if ($foto->ruta && Storage::disk('public')->exists($foto->ruta)) {
            return ['public', $foto->ruta];
        }

        return ['local', $rutaVariante];
    }
}
