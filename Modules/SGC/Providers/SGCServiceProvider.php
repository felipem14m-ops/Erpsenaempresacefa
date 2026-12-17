<?php

declare(strict_types=1);

namespace Modules\SGC\Providers;

use App\Models\Notificacion;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Modules\SGC\Console\AlertarRevisionesCommand;
use Modules\SGC\Contracts\Notificador;
use Modules\SGC\Contracts\ResolvedorRevisores;
use Modules\SGC\Models\Documento;
use Modules\SGC\Models\Solicitud;
use Modules\SGC\Policies\DocumentoPolicy;
use Modules\SGC\Policies\NotificacionPolicy;
use Modules\SGC\Policies\SolicitudPolicy;
use Modules\SGC\Reportes\Exportadores\ExportadorExcel;
use Modules\SGC\Reportes\Exportadores\ExportadorPdf;
use Modules\SGC\Reportes\RegistroDeReportes;
use Modules\SGC\Reportes\ServicioReportes;
use Modules\SGC\Services\Notificaciones\NotificadorBD;
use Modules\SGC\Services\Pdf\FirmaDelSistema;
use Modules\SGC\Services\Solicitudes\ResolvedorRevisoresPorPermiso;
use Modules\SGC\View\Components\InsigniaEstado;
use Nwidart\Modules\Support\ModuleServiceProvider;

class SGCServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'SGC';

    protected string $nameLower = 'sgc';

    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Registra bindings de abstracciones e interfaces del módulo.
     */
    public function register(): void
    {
        parent::register();

        // Bindings existentes
        $this->app->bind(Notificador::class, NotificadorBD::class);
        $this->app->bind(ResolvedorRevisores::class, ResolvedorRevisoresPorPermiso::class);

        // Bindings del módulo de Reportes (HU-12)
        $this->app->singleton(FirmaDelSistema::class);
        $this->app->singleton(RegistroDeReportes::class);
        $this->app->singleton(ExportadorPdf::class);
        $this->app->singleton(ExportadorExcel::class);
        $this->app->singleton(ServicioReportes::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Registrar políticas de autorización
        Gate::policy(Documento::class, DocumentoPolicy::class);
        Gate::policy(Solicitud::class, SolicitudPolicy::class);
        Gate::policy(Notificacion::class, NotificacionPolicy::class);

        // Registrar componentes Blade del módulo SGC
        Blade::component('sgc::insignia-estado', InsigniaEstado::class);
        Blade::componentNamespace('Modules\\SGC\\View\\Components', 'sgc');

        // Registrar comandos de consola
        if ($this->app->runningInConsole()) {
            $this->commands([
                AlertarRevisionesCommand::class,
            ]);
        }

        // Tarea programada en el Scheduler (diaria)
        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);
            $schedule->command('sgc:alertar-revisiones')->daily();
        });
    }
}
