<?php

namespace App\Services\Tickets;

use App\Jobs\SincronizarFotoDrive;
use App\Models\Ticket;
use App\Notifications\TicketEventoNotificacion;
use Illuminate\Support\Facades\Notification;
use App\Models\TicketComentario;
use App\Models\TicketFoto;
use App\Models\TicketHistorial;
use App\Models\User;
use App\Services\Google\GoogleDriveService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Transiciones de estado del ticket (unicas fuentes de verdad del workflow):
 *
 *   Supervisor:  Nuevo     -> Resuelto   (solo si esta Nuevo)
 *   Admin:       Resuelto  -> Cerrado    (solo con documentacion fotografica COMPLETA)
 *   Admin:       Resuelto  -> Nuevo      (reabrir; puede cambiar preventivo -> correctivo)
 *   Supervisor de la zona: marca la documentacion fotografica COMPLETA/PENDIENTE
 */
class FlujoTicketService
{
    public function __construct(private GoogleDriveService $drive)
    {
    }

    // ======================================================================
    //  SUPERVISOR (o admin): resolver
    // ======================================================================

    public function resolver(Ticket $ticket, User $user, ?string $comentario = null): Ticket
    {
        if (! $user->puedeGestionar()) {
            throw new AuthorizationException('Solo supervisores o administradores pueden resolver tickets.');
        }

        if (! $ticket->puedeResolverse()) {
            throw new \LogicException('El ticket debe estar en estado Nuevo para poder resolverlo.');
        }

        // Snapshot historico de tecnicos asignados AL MOMENTO de resolver
        // (ids y nombres tal cual estan ahora; cambios posteriores no lo alteran).
        // resuelto_por sigue siendo quien ejecuta la accion (supervisor/admin).
        $tecnicosResolutores = $ticket->tecnicos()
            ->get(['users.id', 'users.name'])
            ->map(fn ($t) => ['id' => $t->id, 'nombre' => $t->name])
            ->values()
            ->all();

        $ticket->estado_workflow = Ticket::RESUELTO;
        $ticket->resuelto_por = $user->id;
        $ticket->resuelto_at = now();
        // Columnas heredadas del Excel: responsables tecnicos (sin el
        // supervisor/admin que ejecuta la accion) y fecha del evento real.
        $ticket->lo_resolvio = $tecnicosResolutores !== []
            ? implode(', ', array_column($tecnicosResolutores, 'nombre'))
            : null;
        $ticket->fecha_resolucion = now()->toDateString();

        // La carpeta de Drive NO se crea al resolver: las fotos quedan locales
        // (pendientes) hasta que el supervisor/admin aprueba la documentacion
        // COMPLETA, momento en que se crea la carpeta y se sincronizan.
        $urlCarpeta = $ticket->drive_folder_url;

        DB::transaction(function () use ($ticket, $user, $comentario, $urlCarpeta, $tecnicosResolutores) {
            $ticket->save();

            if ($comentario) {
                TicketComentario::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'tipo' => 'resolucion',
                    'texto' => $comentario,
                ]);
            }

            TicketHistorial::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'accion' => 'resuelto',
                'desde' => Ticket::NUEVO,
                'hasta' => Ticket::RESUELTO,
                'detalles' => [
                    'carpeta_drive' => $urlCarpeta,
                    'tecnicos_resolutores' => $tecnicosResolutores,
                ],
            ]);
        });

        // Si la documentacion ya estaba COMPLETA, el ticket queda listo para cerrar.
        if ($ticket->esDocumentacionCompleta()) {
            $this->notificarEvento($ticket, $user, 'listo_cerrar',
                "El ticket #{$ticket->numero_orden} quedó listo para cerrar (documentación completa).",
                $this->adminsActivos());
        }

        return $ticket;
    }

    // ======================================================================
    //  ADMIN: cerrar
    // ======================================================================

    public function cerrar(Ticket $ticket, User $user, ?string $comentario = null): Ticket
    {
        if (! $user->isAdmin()) {
            throw new AuthorizationException('Solo el administrador puede cerrar tickets.');
        }

        if (! $ticket->puedeCerrarse()) {
            throw new \LogicException('Solo se puede cerrar un ticket que este Resuelto.');
        }

        // Documentacion fotografica obligatoria solo en correctivos: en
        // preventivos las fotos son opcionales y no bloquean el cierre.
        if ($ticket->tipo !== 'preventivo' && ! $ticket->esDocumentacionCompleta()) {
            throw new \LogicException('La documentación fotográfica está PENDIENTE: el Supervisor debe marcarla COMPLETA antes del cierre.');
        }

        $ticket->estado_workflow = Ticket::CERRADO;
        $ticket->cerrado_por = $user->id;
        $ticket->cerrado_at = now();
        $ticket->save();

        if ($comentario) {
            TicketComentario::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'tipo' => 'cierre',
                'texto' => $comentario,
            ]);
        }

        TicketHistorial::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'accion' => 'cerrado',
            'desde' => Ticket::RESUELTO,
            'hasta' => Ticket::CERRADO,
        ]);

        return $ticket;
    }

    // ======================================================================
    //  SUPERVISOR: marcar documentacion fotografica COMPLETA / PENDIENTE
    // ======================================================================

    public function marcarDocumentacion(Ticket $ticket, User $user, string $nuevoEstado): Ticket
    {
        if (! $user->isSupervisor()) {
            throw new AuthorizationException('Solo el Supervisor puede marcar la documentación fotográfica.');
        }

        if (! in_array($nuevoEstado, [Ticket::DOC_COMPLETA, Ticket::DOC_PENDIENTE], true)) {
            throw new \InvalidArgumentException('Estado de documentación inválido.');
        }

        $estadoAnterior = $ticket->documentacion_estado ?? Ticket::DOC_PENDIENTE;

        // Token de Drive resuelto ANTES de la transaccion (sin sesion en jobs):
        // quien aprueba, o el admin con Google conectado como respaldo.
        $tokenUser = $nuevoEstado === Ticket::DOC_COMPLETA
            ? $this->drive->usuarioTokenEfectivo($user)
            : null;

        DB::transaction(function () use ($ticket, $user, $nuevoEstado, $estadoAnterior, $tokenUser) {
            $ticket->documentacion_estado = $nuevoEstado;
            $ticket->documentacion_marcada_por = $user->id;
            $ticket->documentacion_marcada_at = now();
            $ticket->save();

            TicketHistorial::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'accion' => 'documentacion',
                'desde' => $estadoAnterior,
                'hasta' => $nuevoEstado,
                'detalles' => [
                    'documentacion_anterior' => $estadoAnterior,
                    'drive_token_user_id' => $tokenUser?->id,
                ],
            ]);
        });

        if ($nuevoEstado === Ticket::DOC_COMPLETA) {
            $this->sincronizarFotosPendientes($ticket->refresh(), $tokenUser);

            // Recien aprobada y ya resuelto: avisar a los admins que pueden cerrar.
            if ($estadoAnterior !== Ticket::DOC_COMPLETA && $ticket->refresh()->esResuelto()) {
                $this->notificarEvento($ticket, $user, 'listo_cerrar',
                    "El ticket #{$ticket->numero_orden} quedó listo para cerrar (documentación completa).",
                    $this->adminsActivos());
            }
        }

        if ($nuevoEstado === Ticket::DOC_PENDIENTE && $estadoAnterior === Ticket::DOC_COMPLETA) {
            $this->notificarEvento($ticket, $user, 'documentacion_devuelta',
                "La documentación del ticket #{$ticket->numero_orden} volvió a PENDIENTE.",
                $ticket->tecnicos()->get());
        }

        return $ticket;
    }

    /**
     * Al aprobar la documentacion: crea la carpeta del ticket (si falta, con el
     * token resuelto) y despacha la sincronizacion de cada foto pendiente con
     * ese mismo usuario como contexto de token. Sin token valido: warning y
     * las fotos quedan pendientes locales (nunca se pierden ni se marcan error).
     */
    private function sincronizarFotosPendientes(Ticket $ticket, ?User $tokenUser): void
    {
        $pendientes = TicketFoto::where('ticket_id', $ticket->id)
            ->whereNull('deleted_at')
            ->whereNull('drive_url')
            ->where('drive_estado', 'pendiente')
            ->pluck('id');

        if (! $tokenUser) {
            if ($pendientes->isNotEmpty() || ! $ticket->drive_folder_url) {
                Log::warning('FlujoTicketService: documentación COMPLETA sin token de Drive válido; las fotos quedan pendientes locales hasta reconectar Google.', [
                    'ticket_id' => $ticket->id,
                    'fotos_pendientes' => $pendientes->all(),
                ]);
            }

            return;
        }

        if (! $ticket->drive_folder_url) {
            $urlCarpeta = $this->drive->crearCarpetaTicket($ticket, null, $tokenUser);
            if ($urlCarpeta) {
                $ticket->forceFill(['drive_folder_url' => $urlCarpeta])->saveQuietly();
            }
        }

        foreach ($pendientes as $fotoId) {
            SincronizarFotoDrive::dispatch($fotoId, $tokenUser->id);
        }
    }

    // ======================================================================
    //  ADMIN: reabrir (Resuelto -> Nuevo, puede cambiar preventivo a correctivo)
    // ======================================================================

    public function reabrir(Ticket $ticket, User $user, bool $convertirACorrectivo = false, ?string $motivo = null): Ticket
    {
        if (! $user->isAdmin() && ! $user->isSupervisor()) {
            throw new AuthorizationException('Solo el administrador o un supervisor pueden reabrir tickets.');
        }

        if ($user->isSupervisor()
            && ! in_array(strtoupper((string) $ticket->provincia_codigo), $user->provinciasAutorizadas(), true)) {
            throw new AuthorizationException('Solo podés reabrir tickets de tu provincia operativa.');
        }

        if (! $ticket->puedeReabrirse()) {
            throw new \LogicException('Solo se puede reabrir un ticket que este Resuelto.');
        }

        if (trim((string) $motivo) === '') {
            throw new \LogicException('El motivo de reapertura es obligatorio.');
        }

        $tipoAnterior = $ticket->tipo;
        $documentacionAnterior = $ticket->documentacion_estado ?? Ticket::DOC_PENDIENTE;

        $ticket->estado_workflow = Ticket::NUEVO;
        $ticket->reabierto = true;
        $ticket->resuelto_por = null;
        $ticket->resuelto_at = null;
        $ticket->lo_resolvio = null;
        $ticket->fecha_resolucion = null;
        // La documentacion vuelve a PENDIENTE: lo aprobado para la resolucion
        // anterior no alcanza para el nuevo ciclo (queda auditado abajo).
        $ticket->documentacion_estado = Ticket::DOC_PENDIENTE;
        $ticket->documentacion_marcada_por = null;
        $ticket->documentacion_marcada_at = null;

        if ($convertirACorrectivo && $ticket->tipo === 'preventivo') {
            $ticket->tipo = 'correctivo';
        }

        $ticket->save();

        if ($motivo) {
            TicketComentario::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'tipo' => 'reapertura',
                'texto' => $motivo,
            ]);
        }

        TicketHistorial::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'accion' => 'reabierto',
            'desde' => Ticket::RESUELTO,
            'hasta' => Ticket::NUEVO,
            'detalles' => [
                'tipo_anterior' => $tipoAnterior,
                'tipo_nuevo' => $ticket->tipo,
                'convertido_a_correctivo' => $convertirACorrectivo,
                'documentacion_anterior' => $documentacionAnterior,
                'documentacion_nueva' => Ticket::DOC_PENDIENTE,
                'motivo' => $motivo,
            ],
        ]);

        $resumenReapertura = "El ticket #{$ticket->numero_orden} fue reabierto: {$motivo}";
        $this->notificarEvento($ticket, $user, 'reapertura', $resumenReapertura, $ticket->tecnicos()->get());
        $this->notificarEvento($ticket, $user, 'reapertura', $resumenReapertura, $this->adminsActivos());

        return $ticket;
    }

    // ======================================================================
    //  SUPERVISOR (o admin): asignar tecnicos
    //  mantenimiento: hasta 2 | limpieza: 1
    // ======================================================================

    /**
     * @param  array<int, int>  $tecnicoIds
     */
    public function asignar(Ticket $ticket, array $tecnicoIds, User $user): Ticket
    {
        if (! $user->puedeGestionar()) {
            throw new AuthorizationException('Solo supervisores o administradores pueden asignar técnicos.');
        }

        $tecnicoIds = array_values(array_unique(array_map('intval', $tecnicoIds)));
        $limite = $ticket->limiteTecnicos();

        if (count($tecnicoIds) > $limite) {
            throw new \LogicException(
                "Un ticket de {$ticket->area()} admite como máximo {$limite} técnico(s)."
            );
        }

        $tecnicos = User::whereIn('id', $tecnicoIds)
            ->where('role', User::ROLE_TECNICO)
            ->activas()
            ->get();

        if ($tecnicos->count() !== count($tecnicoIds)) {
            throw new \LogicException('Alguno de los técnicos seleccionados no existe o no está habilitado para trabajar.');
        }

        $antes = $ticket->tecnicos()->pluck('users.id')->all();

        $ticket->tecnicos()->sync(
            collect($tecnicoIds)->mapWithKeys(fn ($id) => [$id => ['asignado_por' => $user->id]])->all()
        );

        TicketHistorial::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'accion' => 'asignado',
            'desde' => implode(',', $antes) ?: null,
            'hasta' => implode(',', $tecnicoIds) ?: null,
            'detalles' => ['tecnicos' => $tecnicos->pluck('name')->all()],
        ]);

        // Avisar solo a los tecnicos que entraron ahora (no a los que ya estaban).
        $nuevosIds = array_values(array_diff($tecnicoIds, $antes));
        if ($nuevosIds !== []) {
            $this->notificarEvento($ticket, $user, 'asignacion',
                "Se te asignó el ticket #{$ticket->numero_orden}.",
                User::whereIn('id', $nuevosIds)->get());
        }

        return $ticket->refresh();
    }

    /** Desasigna todos los tecnicos del ticket (sin eliminar el ticket). */
    public function desasignar(Ticket $ticket, User $user): Ticket
    {
        if (! $user->puedeGestionar()) {
            throw new AuthorizationException('Solo supervisores o administradores pueden desasignar técnicos.');
        }

        $antes = $ticket->tecnicos()->pluck('users.id')->all();
        $nombresAntes = $ticket->tecnicos()->pluck('users.name')->all();

        $ticket->tecnicos()->sync([]);

        TicketHistorial::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'accion' => 'desasignado',
            'desde' => implode(',', $antes) ?: null,
            'hasta' => null,
            'detalles' => ['tecnicos' => $nombresAntes],
        ]);

        if ($antes !== []) {
            $this->notificarEvento($ticket, $user, 'desasignacion',
                "Ya no estás asignado al ticket #{$ticket->numero_orden}.",
                User::whereIn('id', $antes)->get());
        }

        return $ticket->refresh();
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, User> */
    private function adminsActivos()
    {
        return User::where('role', User::ROLE_ADMIN)->where('activo', true)->get();
    }

    /**
     * Notifica un evento del ticket a los destinatarios dados (sin el actor),
     * persistiendo en BD y transmitiendo en vivo por su canal privado.
     *
     * @param  iterable<int, User>  $destinatarios
     */
    private function notificarEvento(Ticket $ticket, User $actor, string $tipo, string $resumen, iterable $destinatarios): void
    {
        $destinatarios = collect($destinatarios)->filter(fn ($destinatario) => $destinatario->id !== $actor->id);

        if ($destinatarios->isEmpty()) {
            return;
        }

        Notification::send($destinatarios, new TicketEventoNotificacion([
            'tipo' => $tipo,
            'ticket_id' => $ticket->id,
            'numero_orden' => $ticket->numero_orden,
            'resumen' => $resumen,
            'actor_id' => $actor->id,
            'actor_nombre' => $actor->name,
            'fecha' => now()->toIso8601String(),
        ]));
    }
}
