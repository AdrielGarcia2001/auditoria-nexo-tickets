<?php

namespace App\Console\Commands;

use App\Events\NuevaPosicionGps;
use App\Models\RegistroGps;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class SimularRecorridoGps extends Command
{
    protected $signature = 'gps:simular {--tecnico= : Email del técnico a simular (default: Hugo Gavilán)} {--espera= : Segundos entre puntos (default: 3)}';

    protected $description = 'Simula un recorrido GPS amplio desde Plaza San Martín hasta el Aeropuerto El Pucú para probar el mapa en vivo.';

    public function handle(): int
    {
        // 1. Mostrar credenciales del admin
        $admin = User::where('role', User::ROLE_ADMIN)->where('activo', true)->first();
        if (!$admin) {
            $this->error('No se encontró un administrador activo.');
            return 1;
        }
        $this->info("=== ADMIN ===");
        $this->info("Email: {$admin->email}");
        $this->info("Rol: {$admin->role}");
        $this->info("");

        // 2. Buscar técnico (Hugo Gavilán por defecto)
        $emailTecnico = $this->option('tecnico') ?? 'hugogavilan@nexo.com';
        $tecnico = User::where('email', $emailTecnico)->where('role', User::ROLE_TECNICO)->where('activo', true)->first();
        if (!$tecnico) {
            $this->error("No se encontró el técnico '{$emailTecnico}'.");
            return 1;
        }
        $this->info("=== TÉCNICO ===");
        $this->info("Nombre: {$tecnico->name}");
        $this->info("Email: {$tecnico->email}");
        $this->info("Rol: {$tecnico->role}");
        $this->info("Área: {$tecnico->area}");
        $this->info("");

        // 3. Buscar ticket asignado al técnico, estado activo (nuevo o resuelto), fecha de hoy
        $hoy = Carbon::today()->toDateString();
        $ticket = Ticket::whereHas('tecnicos', fn ($q) => $q->whereKey($tecnico->id))
            ->whereIn('estado_workflow', [Ticket::NUEVO, Ticket::RESUELTO])
            ->where(function ($q) use ($hoy) {
                $q->whereDate('fecha_entrada', $hoy)
                  ->orWhereDate('resuelto_at', $hoy);
            })
            ->first();

        if (!$ticket) {
            // Fallback: cualquier ticket asignado al técnico sin importar fecha
            $ticket = Ticket::whereHas('tecnicos', fn ($q) => $q->whereKey($tecnico->id))
                ->whereIn('estado_workflow', [Ticket::NUEVO, Ticket::RESUELTO])
                ->first();
        }

        if ($ticket) {
            $this->info("=== TICKET ASIGNADO ===");
            $this->info("Ticket: {$ticket->numero_orden} (estado: {$ticket->estado_workflow}, fecha: {$ticket->fecha_entrada})");
            $this->info("Sitio: " . ($ticket->sitio?->nombre ?? 'N/A'));
            $this->info("");
        } else {
            $this->warn("No se encontró un ticket asignado al técnico. Se usará ticket_id=null.");
        }

        // 4. Autenticar como el técnico (requerido por Gate::authorize en GpsController)
        Auth::login($tecnico);
        $this->info("Autenticado como {$tecnico->name} (id={$tecnico->id}).");
        $this->info("");

        // 5. Definir ruta amplia: desde Plaza San Martín hasta Aeropuerto Internacional El Pucú
        $espera = $this->opcionInt('espera', 3);

        $ruta = $this->generarRutaPlazaSanMartinAEpucu();

        $this->info("=== INICIANDO SIMULACIÓN ===");
        $this->info("Ruta: Plaza San Martín → Aeropuerto Internacional El Pucú (Formosa)");
        $this->info("Puntos: " . count($ruta) . " | Espera: {$espera}s entre puntos");
        $this->info("Distancia aprox. entre saltos: ~800 metros");
        $this->info("Presiona Ctrl+C para detener.");
        $this->info("");

        // Check-in inicial en el punto de partida
        $this->registrarPunto($tecnico, $ticket, 'check_in', $ruta[0]['lat'], $ruta[0]['lng'], 5.0, null);
        sleep(1);

        $kmAcumulados = 0.0;
        $anterior = null;
        $registrosInsertados = 0;

        for ($i = 0; $i < count($ruta); $i++) {
            $p = $ruta[$i];

            // Calcular distancia desde el punto anterior
            if ($anterior) {
                $dist = $this->haversine($anterior['lat'], $anterior['lng'], $p['lat'], $p['lng']);
                $kmAcumulados += $dist / 1000;
            }

            $tipo = ($i === count($ruta) - 1) ? 'check_out' : 'tracking';

            $this->registrarPunto($tecnico, $ticket, $tipo, $p['lat'], $p['lng'], 5.0, $ticket?->id);
            $registrosInsertados++;

            $anterior = $p;
            $this->info("  Km acumulados: " . number_format($kmAcumulados, 2) . " km");

            if ($i < count($ruta) - 1) {
                sleep($espera);
            }
        }

        $this->info("");
        $this->info("=== SIMULACIÓN COMPLETADA ===");
        $this->info("Registros GPS insertados: {$registrosInsertados}");
        $this->info("Técnico: {$tecnico->name} ({$tecnico->email}, id={$tecnico->id})");
        $this->info("Km totales recorridos: " . number_format($kmAcumulados, 2) . " km");
        $this->info("");
        $this->info("Ahora abra el navegador:");
        $this->info("  Admin:  http://127.0.0.1:8000/mapa  (verá el marcador y el recorrido en vivo)");
        $this->info("  Técnico: http://127.0.0.1:8000/mapa  (verá su propia posición)");
        $this->info("");
        $this->info("Si Reverb está corriendo (php artisan reverb:start), el mapa se actualizará en tiempo real.");
        $this->info("Si no, el respaldo de 30s cargará los datos al refrescar.");

        return 0;
    }

    private function opcionInt(string $opcion, int $defecto): int
    {
        $valor = $this->option($opcion);
        return $valor !== null ? (int) $valor : $defecto;
    }

    /**
     * Genera una ruta amplia desde Plaza San Martín hasta Aeropuerto Internacional El Pucú.
     * Salta ~800 metros entre puntos consecutivos (7 segmentos, 8 puntos totales).
     */
    private function generarRutaPlazaSanMartinAEpucu(): array
    {
        $origen = ['lat' => -26.1810, 'lng' => -58.1750];     // Plaza San Martín, Formosa
        $destino = ['lat' => -26.1975, 'lng' => -58.2260];    // Aeropuerto Internacional El Pucú

        // Distancia total ~5,4 km → con saltos de ~800 m: 7 segmentos, 8 puntos
        $segmentos = 7;

        $ruta = [];
        for ($i = 0; $i <= $segmentos; $i++) {
            $t = $i / $segmentos;
            $ruta[] = [
                'lat' => $origen['lat'] + ($destino['lat'] - $origen['lat']) * $t,
                'lng' => $origen['lng'] + ($destino['lng'] - $origen['lng']) * $t,
            ];
        }

        return $ruta;
    }

    private function registrarPunto(
        User $tecnico,
        ?Ticket $ticket,
        string $tipo,
        float $lat,
        float $lng,
        float $precision,
        ?int $ticketId
    ): void {
        $registradoAt = Carbon::now();

        $registro = RegistroGps::create([
            'user_id' => $tecnico->id,
            'ticket_id' => $ticketId,
            'tipo' => $tipo,
            'lat' => $lat,
            'lng' => $lng,
            'precision_m' => $precision,
            'velocidad_kmh' => null,
            'registrado_at' => $registradoAt,
        ]);

        // Actualizar última posición conocida del usuario (igual que GpsController)
        $tecnico->update([
            'ultimo_lat' => $lat,
            'ultimo_lng' => $lng,
            'ultimo_seen_at' => Carbon::now(),
        ]);

        // Disparar evento para Reverb/Echo (tiempo real en el mapa del Admin)
        event(new NuevaPosicionGps(
            userId: $tecnico->id,
            nombre: $tecnico->name,
            area: $tecnico->area,
            lat: (float) $lat,
            lng: (float) $lng,
            ticketId: $ticketId,
            tipo: $tipo,
            registradoAt: $registro->registrado_at?->toIso8601String(),
        ));

        $this->line("  [{$tipo}] ({$lat}, {$lng}) registrado_at=" . $registro->registrado_at->format('H:i:s') . ' | ticket=' . ($ticketId ?? '-'));
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $R = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $R * asin(min(1.0, sqrt($h)));
    }
}
