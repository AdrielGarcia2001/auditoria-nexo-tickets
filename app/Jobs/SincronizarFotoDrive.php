<?php

namespace App\Jobs;

use App\Models\TicketFoto;
use App\Models\User;
use App\Notifications\TicketEventoNotificacion;
use App\Services\Google\GoogleDriveService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Sincroniza una foto ya guardada localmente hacia la carpeta del ticket
 * en Google Drive, en segundo plano. La copia local privada es la fuente
 * autoritativa: si Drive no esta configurado o falla, la foto queda
 * marcada 'error'/'pendiente' y sigue disponible localmente.
 *
 * No sube fotos eliminadas logicamente ni repite si ya tiene drive_url.
 */
class SincronizarFotoDrive implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> backoff en segundos entre reintentos */
    public array $backoff = [60, 300];

    public function __construct(public int $fotoId, public ?int $tokenUserId = null)
    {
    }

    public function handle(GoogleDriveService $drive): void
    {
        $foto = TicketFoto::with('ticket')->find($this->fotoId);

        if (! $foto || $foto->deleted_at || $foto->drive_url || ! $foto->ticket) {
            return;
        }

        $rutaLocal = $foto->ruta;
        if (! $rutaLocal || ! Storage::disk('local')->exists($rutaLocal)) {
            Log::warning('SincronizarFotoDrive: archivo local de la foto no encontrado para subir a Drive.', [
                'foto_id' => $foto->id,
                'ticket_id' => $foto->ticket_id,
                'ruta' => $rutaLocal,
            ]);
            $foto->forceFill(['drive_estado' => 'error'])->save();

            return;
        }

        // El token se resuelve sin sesion: primero el usuario indicado al
        // despachar (quien aprobo la documentacion/creo la carpeta), luego
        // quien resolvio el ticket y por ultimo el dueno de la foto.
        $contextoToken = ($this->tokenUserId ? \App\Models\User::find($this->tokenUserId) : null)
            ?? $foto->ticket->resueltoPor ?? $foto->user ?? null;

        $url = $drive->subirFoto(
            $foto->ticket,
            Storage::disk('local')->path($rutaLocal),
            $foto->nombre_original ?: basename($rutaLocal),
            'foto',
            $contextoToken
        );

        if (! $url) {
            Log::warning('SincronizarFotoDrive: no se pudo subir la foto a Drive (sin token configurado o fallo de API).', [
                'foto_id' => $foto->id,
                'ticket_id' => $foto->ticket_id,
                'contexto_token_user_id' => $contextoToken?->id,
            ]);

            // Avisar a los administradores: es la unica falla de Drive que
            // necesita accion manual (token/reconexion) y hoy era invisible.
            $admins = User::where('role', User::ROLE_ADMIN)
                ->where('activo', true)
                ->where('id', '!=', $foto->user_id)
                ->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new TicketEventoNotificacion([
                    'tipo' => 'drive_error',
                    'ticket_id' => $foto->ticket_id,
                    'numero_orden' => $foto->ticket->numero_orden,
                    'resumen' => "No se pudo subir la foto del ticket #{$foto->ticket->numero_orden} a Google Drive (queda local).",
                    'actor_id' => $foto->user_id,
                    'actor_nombre' => $foto->user?->name,
                    'fecha' => now()->toIso8601String(),
                ]));
            }
        }

        $foto->forceFill([
            'drive_url' => $url,
            'drive_estado' => $url ? 'sincronizado' : 'error',
        ])->save();
    }
}
