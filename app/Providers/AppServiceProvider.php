<?php

namespace App\Providers;

use App\Models\ArticuloInventario;
use App\Models\AuditoriaTrabajo;
use App\Models\ConsumibleTicket;
use App\Models\ImportacionExcel;
use App\Models\RegistroGps;
use App\Models\Sitio;
use App\Models\Ticket;
use App\Models\TicketFoto;
use App\Models\User;
use App\Policies\ArticuloInventarioPolicy;
use App\Policies\AuditoriaTrabajoPolicy;
use App\Policies\ConsumibleTicketPolicy;
use App\Policies\ImportacionPolicy;
use App\Policies\RegistroGpsPolicy;
use App\Policies\SitioPolicy;
use App\Policies\TicketFotoPolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(AuditoriaTrabajo::class, AuditoriaTrabajoPolicy::class);
        Gate::policy(TicketFoto::class, TicketFotoPolicy::class);
        Gate::policy(Sitio::class, SitioPolicy::class);
        Gate::policy(ConsumibleTicket::class, ConsumibleTicketPolicy::class);
        Gate::policy(RegistroGps::class, RegistroGpsPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(ArticuloInventario::class, ArticuloInventarioPolicy::class);
        Gate::policy(ImportacionExcel::class, ImportacionPolicy::class);

        Gate::define('backup', function (User $user) {
            return $user->isAdmin();
        });

        // Mensaje claro en castellano para el tope de subida de archivos
        // (la validacion de subida temporal de Livewire no acepta mensajes
        // por componente: usa las lineas de lang de la aplicacion).
        Lang::addLines([
            'validation.max.file' => 'El archivo supera el máximo de 10 MB.',
        ], app()->getLocale());
        Lang::addLines([
            'validation.max.file' => 'El archivo supera el máximo de 10 MB.',
        ], 'en');
    }
}
