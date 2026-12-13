<?php

namespace App\Providers;

use App\Models\Factura;
use App\Models\Habitacion;
use App\Models\HousekeepingTask;
use App\Models\Reserva;
use App\Support\Permisos;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Expone el catálogo del hotel como Gates estándar de Laravel. Así las
        // vistas pueden usar @can/@cannot y las rutas siguen usando `puede:`.
        foreach (Permisos::todos() as $permiso) {
            Gate::define($permiso, fn ($user) => $user->puede($permiso));
        }

        View::composer('partials.topbar', function ($view) {
            if (! auth()->check() || ! auth()->user()->empresa_id) {
                return;
            }

            $hoy = today();
            $notificaciones = [
                [
                    'titulo' => 'Llegadas programadas',
                    'detalle' => 'Reservas que requieren preparación o check-in hoy.',
                    'icono' => 'box-arrow-in-right',
                    'tono' => 'success',
                    'cantidad' => Reserva::whereDate('fecha_checkin', $hoy)->whereIn('estado', ['pendiente', 'confirmada'])->count(),
                    'url' => route('calendario'),
                    'permiso' => 'calendario.ver',
                ],
                [
                    'titulo' => 'Salidas pendientes',
                    'detalle' => 'Habitaciones con check-out programado para hoy.',
                    'icono' => 'box-arrow-right',
                    'tono' => 'info',
                    'cantidad' => Reserva::whereDate('fecha_checkout', $hoy)->where('estado', 'checkin')->count(),
                    'url' => route('calendario'),
                    'permiso' => 'calendario.ver',
                ],
                [
                    'titulo' => 'Habitaciones por preparar',
                    'detalle' => 'Tareas abiertas de limpieza, inspección o mantenimiento.',
                    'icono' => 'stars',
                    'tono' => 'warning',
                    'cantidad' => Schema::hasTable('housekeeping_tasks')
                        ? max(
                            HousekeepingTask::whereIn('estado', ['pendiente', 'en_limpieza', 'inspeccion', 'mantenimiento'])->count(),
                            Habitacion::whereIn('estado', ['limpieza', 'mantenimiento'])->count()
                        )
                        : Habitacion::whereIn('estado', ['limpieza', 'mantenimiento'])->count(),
                    'url' => route('housekeeping'),
                    'permiso' => 'housekeeping.gestionar',
                ],
                [
                    'titulo' => 'Pagos pendientes',
                    'detalle' => 'Comprobantes con saldo todavía por cobrar.',
                    'icono' => 'credit-card',
                    'tono' => 'danger',
                    'cantidad' => Factura::where('estado', 'pendiente')->count(),
                    'url' => route('facturacion'),
                    'permiso' => 'facturacion.ver',
                ],
            ];

            $view->with('hpNotificaciones', collect($notificaciones)
                ->filter(fn ($item) => $item['cantidad'] > 0 && auth()->user()->puede($item['permiso']))
                ->values());
        });
    }
}
