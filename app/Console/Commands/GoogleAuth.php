<?php

namespace App\Console\Commands;

use App\Models\User;
use Google\Client;
use Illuminate\Console\Command;

/**
 * Obtiene el refresh_token de Google Drive (OAuth 2.0) para que el sistema
 * pueda subir fotos y crear carpetas por ticket.
 *
 * Uso: php artisan google:auth
 */
class GoogleAuth extends Command
{
    protected $signature = 'google:auth';

    protected $description = 'Obtiene el refresh_token de Google Drive (OAuth 2.0) y lo guarda cifrado en la base de datos.';

    public function handle(): int
    {
        $clientId = config('google.client_id');
        $clientSecret = config('google.client_secret');

        if (! $clientId || ! $clientSecret) {
            $this->error('Faltan GOOGLE_CLIENT_ID y GOOGLE_CLIENT_SECRET en el entorno.');

            return self::FAILURE;
        }

        $client = new Client();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setScopes(['https://www.googleapis.com/auth/drive.file']);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setRedirectUri('http://localhost');

        $url = $client->createAuthUrl();

        $this->info('Abrí esta URL en el navegador y autorizá la app:');
        $this->line($url);
        $this->newLine();
        $this->comment('Después de autorizar, el navegador te redirige a http://localhost/?code=XXXX');
        $this->comment('Copiá el valor del parámetro "code" y pegalo acá.');

        $code = $this->ask('Código de autorización');

        if (! $code) {
            $this->error('No se ingresó ningún código.');

            return self::FAILURE;
        }

        $email = $this->ask('Email del usuario admin/supervisor al que asociar el token');

        if (! $email) {
            $this->error('No se ingresó ningún email.');

            return self::FAILURE;
        }

        $usuario = User::where('email', $email)
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPERVISOR])
            ->first();

        if (! $usuario) {
            $this->error('No se encontró un admin o supervisor con ese email.');

            return self::FAILURE;
        }

        try {
            $token = $client->fetchAccessTokenWithAuthCode(trim($code));
        } catch (\Throwable $e) {
            $this->error('Error al canjear el código.');

            return self::FAILURE;
        }

        if (isset($token['error'])) {
            $this->error('Error de Google al canjear el código.');

            return self::FAILURE;
        }

        $refreshToken = $token['refresh_token'] ?? null;

        if (! $refreshToken) {
            $this->warn('Google no devolvió refresh_token. Revocá el acceso de la app en tu cuenta y volvé a intentar (prompt=consent).');

            return self::FAILURE;
        }

        // Guarda cifrado en BD (el cast 'encrypted' del modelo se encarga del cifrado)
        $usuario->google_refresh_token = $refreshToken;
        $usuario->save();

        $this->info('✅ refresh_token guardado cifrado en la base de datos para el usuario '.$usuario->email);
        $this->newLine();
        $this->comment('El token no se muestra ni se almacena en .env.');

        return self::SUCCESS;
    }
}
