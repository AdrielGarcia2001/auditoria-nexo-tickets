<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return $user instanceof User && $user->activo && (int) $user->id === (int) $id;
});

/** Canal privado global del mapa en vivo: solo administradores activos. */
Broadcast::channel('mapa.vivo.admin', function ($user) {
    return $user instanceof User && $user->isAdmin() && $user->activo;
});

/** Canal privado del tablero para auditores: solo auditores activos (solo lectura). */
Broadcast::channel('mapa.vivo.auditor', function ($user) {
    return $user instanceof User && $user->isAuditor() && $user->activo;
});

/** Canal privado de posiciones propias: solo el usuario titular, activo. */
Broadcast::channel('mapa.vivo.user.{id}', function ($user, $id) {
    return $user instanceof User && $user->activo && (int) $user->id === (int) $id;
});

/** Canal privado de un supervisor: solo ese supervisor, activo. */
Broadcast::channel('mapa.vivo.supervisor.{id}', function ($user, $id) {
    return $user instanceof User && $user->isSupervisor() && $user->activo && (int) $user->id === (int) $id;
});
