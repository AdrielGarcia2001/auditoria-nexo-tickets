<?php

namespace App\Services\Google;

use App\Models\Ticket;
use App\Models\User;
use Google\Client;
use Google\Service\Drive as DriveService;
use Google\Service\Drive\DriveFile;

/**
 * Carpetas y fotos en Google Drive.
 *
 * Requiere GOOGLE_CLIENT_ID y GOOGLE_CLIENT_SECRET en el entorno,
 * y un refresh_token cifrado en la base de datos del usuario
 * autenticado (admin o supervisor).
 * Sin configurar, el sistema funciona igual (drive_folder_url queda vacio).
 */
class GoogleDriveService
{
    private ?Client $cliente = null;

    /**
     * Refresh token efectivo, sin depender de la sesion web:
     * 1) el del usuario de contexto (resolutor/dueño de la foto, en jobs),
     * 2) el del usuario autenticado (creacion de carpeta en request),
     * 3) el primer administrador con token configurado (fallback del sistema).
     * El mismo token debe crear la carpeta y subir adentro para evitar 403/404.
     */
    /** Token descifrado de un usuario, o null si no tiene o no descifra (logueado). */
    private function tokenDe(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        try {
            $token = $user->google_refresh_token;

            return filled($token) ? $token : null;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('GoogleDriveService: no se pudo descifrar el refresh token de Drive del usuario ' . $user->id . ' (' . $e->getMessage() . '). Si fue cifrado con otra APP_KEY, reconectá la cuenta de Google.');

            return null;
        }
    }

    /**
     * Usuario cuyo refresh token se usara, sin depender de la sesion:
     * contexto → autenticado → primer admin con token descifrable.
     */
    public function usuarioTokenEfectivo(?User $contexto = null): ?User
    {
        if ($this->tokenDe($contexto) !== null) {
            return $contexto;
        }

        $auth = auth()->user();
        if ($auth && $this->tokenDe($auth) !== null) {
            return $auth;
        }

        $candidatos = User::where('role', User::ROLE_ADMIN)
            ->whereNotNull('google_refresh_token')
            ->orderBy('id')
            ->get();
        foreach ($candidatos as $candidato) {
            if ($this->tokenDe($candidato) !== null) {
                return $candidato;
            }
        }

        return null;
    }

    public function refreshTokenEfectivo(?User $contexto = null): ?string
    {
        $usuario = $this->usuarioTokenEfectivo($contexto);

        return $usuario ? $this->tokenDe($usuario) : null;
    }

    public function estaConfigurado(?User $contexto = null): bool
    {
        return filled(config('google.client_id'))
            && filled(config('google.client_secret'))
            && filled($this->refreshTokenEfectivo($contexto));
    }

    /**
     * Crea la carpeta del ticket (N° de orden) con descripcion/comentario.
     * Devuelve la URL o null si Drive no esta configurado o falla.
     */
    public function crearCarpetaTicket(Ticket $ticket, ?string $descripcion = null, ?User $contexto = null): ?string
    {
        if (! $this->estaConfigurado($contexto)) {
            return null;
        }

        try {
            $drive = new DriveService($this->cliente($contexto));

            $nombre = 'Ticket '.$ticket->numero_orden;
            if ($ticket->sitio) {
                $nombre .= ' - '.$ticket->sitio->nombre;
            } elseif ($ticket->ubicacion) {
                $nombre .= ' - '.$ticket->ubicacion;
            }

            $texto = $descripcion
                ?? trim(($ticket->texto_breve ? 'Asunto: '.$ticket->texto_breve.PHP_EOL : '')
                    .($ticket->comentarios ?: ''));

            $metadata = new DriveFile([
                'name' => $nombre,
                'mimeType' => 'application/vnd.google-apps.folder',
                'description' => $texto !== '' ? $texto : null,
            ]);

            // Division por area: MANTENIMIENTO/ y LIMPIEZA/ en la raiz (o dentro
            // de GOOGLE_PARENT_FOLDER_ID si esta configurado), y la carpeta del
            // ticket adentro de la suya segun el area del ticket.
            $idCarpetaArea = $this->idCarpetaArea($drive, $this->nombreCarpetaArea($ticket));
            if ($idCarpetaArea) {
                $metadata->setParents([$idCarpetaArea]);
            } elseif ($padre = config('google.parent_folder_id')) {
                $metadata->setParents([$padre]);
            }

            $carpeta = $drive->files->create($metadata, ['fields' => 'id']);

            return 'https://drive.google.com/drive/folders/'.$carpeta->getId();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Sube una foto (antes/despues) a la carpeta del ticket.
     * Si el ticket no tiene carpeta, la crea primero.
     */
    public function subirFoto(Ticket $ticket, string $rutaLocal, string $nombreArchivo, string $tipo = 'antes', ?User $contexto = null): ?string
    {
        if (! $this->estaConfigurado($contexto) || ! is_file($rutaLocal)) {
            return null;
        }

        try {
            $drive = new DriveService($this->cliente($contexto));

            $carpetaId = $this->idCarpeta($ticket);
            if (! $carpetaId) {
                $url = $this->crearCarpetaTicket($ticket, null, $contexto);
                if ($url) {
                    $ticket->drive_folder_url = $url;
                    $ticket->saveQuietly();
                    $carpetaId = $this->idCarpeta($ticket);
                }

                if (! $carpetaId) {
                    return null;
                }
            }

            $archivo = new DriveFile([
                'name' => $tipo.'_'.$nombreArchivo,
                'parents' => [$carpetaId],
            ]);

            $subido = $drive->files->create($archivo, [
                // Google espera el contenido, no la ruta del archivo.
                'data' => file_get_contents($rutaLocal),
                'mimeType' => mime_content_type($rutaLocal) ?: 'image/jpeg',
                'uploadType' => 'multipart',
                'fields' => 'id, webViewLink',
            ]);

            return $subido->getWebViewLink()
                ?: 'https://drive.google.com/file/d/'.$subido->getId().'/view';
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** @var array<string, string> ids de carpetas por area ya resueltos en esta instancia */
    private array $idsCarpetasArea = [];

    /** Nombre de la carpeta raiz segun el area del ticket. */
    public function nombreCarpetaArea(Ticket $ticket): string
    {
        return $ticket->area() === 'limpieza' ? 'LIMPIEZA' : 'MANTENIMIENTO';
    }

    /**
     * Busca (o crea) la carpeta raiz del area dentro de GOOGLE_PARENT_FOLDER_ID
     * si esta configurado, o en la raiz de la cuenta. Se cachea por instancia:
     * en un job de sincronizacion la carpeta se resuelve una sola vez.
     */
    private function idCarpetaArea(DriveService $drive, string $nombre): ?string
    {
        if (isset($this->idsCarpetasArea[$nombre])) {
            return $this->idsCarpetasArea[$nombre];
        }

        $padre = config('google.parent_folder_id');
        $consulta = "name = '" . $nombre . "' and mimeType = 'application/vnd.google-apps.folder' and trashed = false";
        if ($padre) {
            $consulta .= " and '" . $padre . "' in parents";
        }

        $lista = $drive->files->listFiles([
            'q' => $consulta,
            'fields' => 'files(id,name)',
            'orderBy' => 'createdTime',
            'pageSize' => 5,
        ]);
        $id = $lista->getFiles()[0]?->getId();

        if (! $id) {
            $metadata = new DriveFile([
                'name' => $nombre,
                'mimeType' => 'application/vnd.google-apps.folder',
            ]);
            if ($padre) {
                $metadata->setParents([$padre]);
            }
            $id = $drive->files->create($metadata, ['fields' => 'id'])->getId();
        }

        return $this->idsCarpetasArea[$nombre] = $id;
    }

    /** Extrae el ID de la carpeta del ticket desde su URL de Drive. */
    private function idCarpeta(Ticket $ticket): ?string
    {
        $url = $ticket->drive_folder_url;
        if (! $url) {
            return null;
        }

        if (preg_match('#/folders/([a-zA-Z0-9_-]+)#', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    private function cliente(?User $contexto = null): Client
    {
        if ($this->cliente) {
            return $this->cliente;
        }

        $cliente = new Client();
        $cliente->setClientId(config('google.client_id'));
        $cliente->setClientSecret(config('google.client_secret'));
        $cliente->setScopes([DriveService::DRIVE_FILE]);

        // google/apiclient 2.x no tiene setRefreshToken(): se canjea el refresh token
        // por un access token completo (setAccessToken exige la clave access_token).
        $refreshToken = $this->refreshTokenEfectivo($contexto);
        if ($refreshToken) {
            $cliente->fetchAccessTokenWithRefreshToken($refreshToken);
        }

        return $this->cliente = $cliente;
    }
}
