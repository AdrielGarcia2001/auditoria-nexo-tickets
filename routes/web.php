<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\AlertasController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarioController;
use App\Http\Controllers\ControlController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportarTicketsController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\GpsController;
use App\Http\Controllers\GoogleOAuthController;
use App\Http\Controllers\InvitacionController;
use App\Http\Controllers\NotificacionesController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\RegistroInvitadoController;
use App\Http\Controllers\RecuperacionController;
use App\Http\Controllers\SitiosController;
use App\Http\Controllers\TicketCrearController;
use App\Http\Controllers\UsuariosController;
use App\Models\Ticket;
use Illuminate\Support\Facades\Route;

// ====== landing pública ======
Route::view('/', 'landing.index')->name('landing');

// ====== sesion ======
Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/calendario', [CalendarioController::class, 'index'])
        ->middleware('role:admin,supervisor,tecnico,auditor')
        ->name('calendario.index');

    // ====== tickets: todos los roles ======
    Route::get('/tickets-exportar', ExportarTicketsController::class)->name('tickets.exportar');
    Route::view('/tickets', 'tickets.index')->name('tickets.index');

    // ====== crear ticket manual (formulario, solo supervisores) ======
    Route::get('/tickets/crear', [TicketCrearController::class, 'create'])->name('tickets.crear');
    Route::post('/tickets/crear', [TicketCrearController::class, 'store'])->name('tickets.crear.store');

    // ====== fotografias de tickets (servidas con autorizacion, disco privado) ======
    Route::get('/fotos/{foto}/{variante?}', [FotoController::class, 'show'])->name('fotos.archivo');

    Route::get('/tickets/{ticket}', fn (Ticket $ticket) => view('tickets.show', compact('ticket')))
        ->middleware('can:view,ticket')
        ->name('tickets.show');

    // ====== cambio obligatorio de contraseña (primer login) ======
    Route::get('/password/cambiar', [PasswordController::class, 'showCambiar'])->name('password.cambiar');
    Route::post('/password/cambiar', [PasswordController::class, 'cambiar'])->name('password.cambiar.post');

    // ====== perfil del usuario ======
    Route::get('/perfil', [PerfilController::class, 'index'])->name('perfil.index');
    Route::post('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::post('/perfil/google/desconectar', [PerfilController::class, 'desconectarGoogle'])->name('perfil.google.desconectar');
    Route::post('/perfil/google/token', [PerfilController::class, 'guardarTokenGoogle'])->name('perfil.google.token');

    // ====== auditorias de trabajos (auditor/admin) y mis notificaciones ======
    Route::get('/auditorias', [AuditoriaController::class, 'index'])->name('auditorias.index');
    Route::get('/notificaciones', [NotificacionesController::class, 'index'])->name('notificaciones.index');
    Route::post('/notificaciones/{id}/leer', [NotificacionesController::class, 'marcarLeida'])->name('notificaciones.leer');
    Route::post('/notificaciones/leer-todas', [NotificacionesController::class, 'marcarTodasLeidas'])->name('notificaciones.leer-todas');

    // ====== Google Drive OAuth (admin/supervisor) ======
    Route::get('/google/auth', [GoogleOAuthController::class, 'redirect'])->name('google.auth');
    Route::get('/google/callback', [GoogleOAuthController::class, 'callback'])->name('google.callback');

    // ====== control de gasto (admin y supervisor) ======
    Route::get('/gastos', [GastoController::class, 'index'])->name('gastos.index');
    Route::post('/gastos/insumos', [GastoController::class, 'storeArticulo'])->name('gastos.insumos.store');

    // ====== mapa en vivo ======
    Route::view('/mapa', 'mapa.index')->name('mapa.index');
    Route::get('/mapa/datos', [\App\Http\Controllers\MapaController::class, 'datos'])->name('mapa.datos');
    Route::get('/mapa/tickets-disponibles', [\App\Http\Controllers\MapaController::class, 'ticketsDisponibles'])->name('mapa.tickets');
    Route::post('/mapa/asignar', [\App\Http\Controllers\MapaController::class, 'asignar'])->name('mapa.asignar');
    Route::post('/mapa/desasignar', [\App\Http\Controllers\MapaController::class, 'desasignar'])->name('mapa.desasignar');

    // ====== GPS de la cuadrilla ======
    Route::post('/gps/check-in', [GpsController::class, 'checkIn'])->name('gps.checkin')->middleware('throttle:30,1');
    Route::post('/gps/check-out', [GpsController::class, 'checkOut'])->name('gps.checkout')->middleware('throttle:30,1');
    Route::post('/gps/tracking', [GpsController::class, 'tracking'])->name('gps.tracking')->middleware('throttle:60,1');
    Route::get('/gps/posiciones', [GpsController::class, 'posiciones'])->name('gps.posiciones');
    Route::get('/gps/recorrido/{user}', [GpsController::class, 'recorrido'])->name('gps.recorrido');
    Route::get('/gps/km/{user}', [GpsController::class, 'km'])->name('gps.km');

    // ====== gestion: supervisor y admin ======
    Route::middleware('role:admin,supervisor')->group(function () {
        Route::view('/importar', 'importar.index')->name('importar.index');
        Route::get('/sitios', [SitiosController::class, 'index'])->name('sitios.index');
        Route::get('/sitios/crear', [SitiosController::class, 'crear'])->name('sitios.crear');
        Route::post('/sitios', [SitiosController::class, 'store'])->name('sitios.store');
        Route::get('/sitios/{sitio}', [SitiosController::class, 'show'])->name('sitios.show');
        Route::post('/sitios/{sitio}/tecnicos', [SitiosController::class, 'asignarTecnicos'])->name('sitios.tecnicos');
        Route::post('/sitios/{sitio}/contrato', [SitiosController::class, 'guardarContrato'])->name('sitios.contrato');
    });

    // ====== solo admin ======
    Route::middleware('role:admin')->group(function () {
        Route::get('/usuarios', [UsuariosController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/crear', [UsuariosController::class, 'crear'])->name('usuarios.crear');
        Route::post('/usuarios', [UsuariosController::class, 'store'])->name('usuarios.store');
        Route::get('/usuarios/{user}/editar', [UsuariosController::class, 'editar'])->name('usuarios.editar');
        Route::put('/usuarios/{user}', [UsuariosController::class, 'actualizar'])->name('usuarios.actualizar');
        Route::post('/usuarios/{user}/desactivar', [UsuariosController::class, 'desactivar'])->name('usuarios.desactivar');
        Route::post('/usuarios/{user}/reactivar', [UsuariosController::class, 'reactivar'])->name('usuarios.reactivar');
        Route::post('/usuarios/{user}/baja', [UsuariosController::class, 'baja'])->name('usuarios.baja');
        Route::post('/usuarios/{user}/reincorporar', [UsuariosController::class, 'reincorporar'])->name('usuarios.reincorporar');
        Route::delete('/usuarios/{user}', [UsuariosController::class, 'eliminar'])->name('usuarios.eliminar');
        Route::post('/usuarios/{user}/invitacion/reenviar', [UsuariosController::class, 'reenviarInvitacion'])->name('usuarios.invitacion.reenviar');
        Route::post('/usuarios/{user}/invitacion/revocar', [UsuariosController::class, 'revocarInvitacion'])->name('usuarios.invitacion.revocar');

        // ====== asignar zonas a supervisores ======
        Route::get('/usuarios/{user}/zonas', [UsuariosController::class, 'zonas'])->name('usuarios.zonas');
        Route::post('/usuarios/{user}/zonas', [UsuariosController::class, 'zonasStore'])->name('usuarios.zonas.store');

        // ====== panel de control (solo admin, solo lectura) ======
        Route::get('/control', [ControlController::class, '__invoke'])->name('control.index');

        Route::get('/alertas', [AlertasController::class, 'index'])->name('alertas.index');
        Route::post('/alertas/{alerta}/leer', [AlertasController::class, 'marcarLeida'])->name('alertas.leer');
        Route::post('/alertas/leer-todas', [AlertasController::class, 'marcarTodasLeidas'])->name('alertas.leer-todas');

        // ====== invitaciones (solo admin) ======
        Route::get('/invitaciones', [InvitacionController::class, 'index'])->name('invitaciones.index');
        Route::post('/invitaciones/{invitacion}/reenviar', [InvitacionController::class, 'reenviar'])->name('invitaciones.reenviar');
        Route::post('/invitaciones/{invitacion}/revocar', [InvitacionController::class, 'revocar'])->name('invitaciones.revocar');

        // ====== respaldo, restauración y reinicio (solo admin) ======
        Route::get('/admin/backups', [BackupController::class, 'index'])->name('admin.backups.index');
        Route::post('/admin/backups/crear', [BackupController::class, 'crear'])->name('admin.backups.crear');
        Route::post('/admin/backups/configurar-automatico', [BackupController::class, 'configurarAutomatico'])->name('admin.backups.configurar');
        Route::post('/admin/backups/restaurar-servidor/{nombreArchivo}', [BackupController::class, 'restaurarServidor'])->name('admin.backups.restaurar.servidor');
        Route::post('/admin/backups/restaurar-subida', [BackupController::class, 'restaurarSubida'])->name('admin.backups.restaurar.subida');
        Route::post('/admin/backups/eliminar/{nombreArchivo}', [BackupController::class, 'eliminar'])->name('admin.backups.eliminar');
        Route::post('/admin/backups/reiniciar', [BackupController::class, 'reiniciar'])->name('admin.backups.reiniciar');
    });
});

// ====== invitación pública (sin autenticación previa) ======
Route::get('/invitacion/{token}', [RegistroInvitadoController::class, 'mostrar'])->name('invitacion.mostrar')->middleware('throttle:5,1');
Route::post('/invitacion/{token}', [RegistroInvitadoController::class, 'canjar'])->name('invitacion.canjar')->middleware('throttle:5,1');

// ====== recuperación de contraseña pública (sin autenticación previa) ======
Route::get('/password/solicitar', [RecuperacionController::class, 'solicitarMostrar'])->name('password.solicitar.mostrar');
Route::post('/password/solicitar', [RecuperacionController::class, 'solicitar'])->name('password.solicitar')->middleware('throttle:3,1');
Route::get('/password/restablecer/{token}/{email}', [RecuperacionController::class, 'restablecerMostrar'])->name('password.restablecer.mostrar')->middleware('throttle:5,1');
Route::post('/password/restablecer/{token}/{email}', [RecuperacionController::class, 'restablecer'])->name('password.restablecer')->middleware('throttle:5,1');

// ====== recuperación de contraseña (nombres estándar, pública) ======
Route::get('/forgot-password', [RecuperacionController::class, 'pedirMostrar'])->name('password.request')->middleware('guest');
Route::post('/forgot-password', [RecuperacionController::class, 'pedir'])->name('password.request.post')->middleware(['guest', 'throttle:5,1']);
Route::get('/reset-password/{token}', [RecuperacionController::class, 'reestablecerMostrar'])->name('password.reset')->middleware(['guest', 'throttle:5,1']);
Route::post('/reset-password', [RecuperacionController::class, 'reestablecer'])->name('password.reset.store')->middleware(['guest', 'throttle:5,1']);
