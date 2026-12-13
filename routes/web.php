<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\AsistenteController;
use App\Http\Controllers\ChatIaController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CalendarioController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\ConsumoController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DniController;
use App\Http\Controllers\FacturacionElectronicaController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\HabitacionController;
use App\Http\Controllers\HousekeepingController;
use App\Http\Controllers\HuespedController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PortalHuespedController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PeruDevsConfigController;
use App\Http\Controllers\Plataforma\DashboardController as PlataformaDashboard;
use App\Http\Controllers\Plataforma\EmpresaController as PlataformaEmpresa;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\RolPermisoController;
use App\Http\Controllers\SistemaController;
use App\Http\Controllers\SuscripcionController;
use App\Http\Controllers\TarifaTemporadaController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\UserActivityController;
use App\Http\Controllers\UserInvitationController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Autenticación
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/demo', [LandingController::class, 'demo'])->name('marketing.demo');
Route::get('/funciones', [LandingController::class, 'funciones'])->name('marketing.funciones');
Route::get('/precios', [LandingController::class, 'precios'])->name('marketing.precios');
Route::view('/descargar', 'download')->name('download');
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/verificacion-2fa', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
    Route::post('/verificacion-2fa', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:8,1')->name('two-factor.verify');
    Route::delete('/verificacion-2fa', [TwoFactorChallengeController::class, 'cancel'])->name('two-factor.cancel');
    Route::get('/registro', [RegistroController::class, 'show'])->name('registro');
    Route::post('/registro', [RegistroController::class, 'register']);
    Route::get('/invitacion/{token}', [UserInvitationController::class, 'show'])->name('invitaciones.accept');
    Route::post('/invitacion/{token}', [UserInvitationController::class, 'accept'])->name('invitaciones.register');
});
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Portal público para reservas y experiencia del huésped.
Route::get('/reservar/{empresa:slug}', [PortalHuespedController::class, 'index'])->name('portal.index');
Route::get('/reservar/{empresa:slug}/habitacion/{habitacion}', [PortalHuespedController::class, 'habitacion'])->name('portal.habitacion');
Route::post('/reservar/{empresa:slug}/confirmar', [PortalHuespedController::class, 'reservar'])->name('portal.reservar');
Route::get('/portal/reserva/{token}', [PortalHuespedController::class, 'reserva'])->name('portal.reserva');
Route::post('/portal/reserva/{token}/checkin', [PortalHuespedController::class, 'checkin'])->name('portal.checkin');
Route::post('/portal/reserva/{token}/documento', [PortalHuespedController::class, 'documento'])->name('portal.documento');
Route::post('/portal/reserva/{token}/solicitud', [PortalHuespedController::class, 'solicitud'])->name('portal.solicitud');
Route::post('/portal/reserva/{token}/encuesta', [PortalHuespedController::class, 'encuesta'])->name('portal.encuesta');

Route::middleware('auth')->group(function () {

    // ============ PLATAFORMA (super admin) ============
    Route::middleware('superadmin')->prefix('admin')->name('plataforma.')->group(function () {
        Route::get('/', [PlataformaDashboard::class, 'index'])->name('dashboard');
        Route::post('/asistente/preguntar', [PlataformaDashboard::class, 'askAssistant'])->middleware('throttle:20,1')->name('asistente.ask');
        Route::get('/auditoria', [PlataformaEmpresa::class, 'audit'])->name('auditoria');
        Route::get('/empresas', [PlataformaEmpresa::class, 'index'])->name('empresas.index');
        Route::get('/empresas/exportar', [PlataformaEmpresa::class, 'export'])->name('empresas.export');
        Route::get('/empresas/create', [PlataformaEmpresa::class, 'create'])->name('empresas.create');
        Route::post('/empresas', [PlataformaEmpresa::class, 'store'])->name('empresas.store');
        Route::post('/empresas/masivo', [PlataformaEmpresa::class, 'bulk'])->name('empresas.bulk');
        Route::get('/empresas/{empresa}', [PlataformaEmpresa::class, 'show'])->name('empresas.show');
        Route::put('/empresas/{empresa}', [PlataformaEmpresa::class, 'update'])->name('empresas.update');
        Route::post('/empresas/{empresa}/toggle', [PlataformaEmpresa::class, 'toggle'])->name('empresas.toggle');
        Route::post('/empresas/{empresa}/plan', [PlataformaEmpresa::class, 'cambiarPlan'])->name('empresas.plan');
        Route::post('/empresas/{empresa}/extender', [PlataformaEmpresa::class, 'extender'])->name('empresas.extender');
        Route::post('/empresas/{empresa}/restablecer-password', [PlataformaEmpresa::class, 'resetAdminPassword'])->name('empresas.password.reset');
        Route::post('/empresas/{empresa}/entrar', [PlataformaEmpresa::class, 'impersonate'])->name('empresas.impersonate');
    });

    Route::post('/salir-impersonacion', [PlataformaEmpresa::class, 'stopImpersonation'])->name('plataforma.impersonation.stop');

    // ============ ÁREA TENANT (hoteles) ============
    Route::middleware('tenant')->group(function () {

        // Siempre accesible (aunque la suscripción esté vencida)
        Route::get('/mi-cuenta', [CuentaController::class, 'edit'])->name('cuenta');
        Route::put('/mi-cuenta', [CuentaController::class, 'update'])->name('cuenta.update');
        Route::get('/mi-cuenta/seguridad', [TwoFactorController::class, 'show'])->name('cuenta.2fa');
        Route::post('/mi-cuenta/seguridad/activar', [TwoFactorController::class, 'enable'])->middleware('throttle:8,1')->name('cuenta.2fa.enable');
        Route::delete('/mi-cuenta/seguridad', [TwoFactorController::class, 'disable'])->middleware('throttle:8,1')->name('cuenta.2fa.disable');
        Route::post('/mi-cuenta/seguridad/recuperacion', [TwoFactorController::class, 'regenerate'])->middleware('throttle:8,1')->name('cuenta.2fa.regenerate');
        Route::get('/renovar', [SuscripcionController::class, 'renovar'])->name('suscripcion.renovar');
        Route::post('/renovar/pagar', [SuscripcionController::class, 'pagar'])->name('suscripcion.pagar');

        // Requiere suscripción vigente
        Route::middleware('suscripcion')->group(function () {

            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
            Route::middleware('admin')->group(function () {
                Route::get('/asistente', [AsistenteController::class, 'index'])->name('asistente');
                Route::get('/chat', [ChatIaController::class, 'index'])->name('chat.index');
                Route::get('/ia/asistente/estado', [AsistenteController::class, 'estado'])->name('ia.asistente.estado');
                Route::post('/ia/asistente/config', [AsistenteController::class, 'guardarConfig'])->name('ia.asistente.config');
                Route::post('/ia/asistente/probar', [AsistenteController::class, 'probar'])->name('ia.asistente.probar');
                Route::post('/ia/asistente/preguntar', [AsistenteController::class, 'preguntar'])->middleware('throttle:30,1')->name('ia.asistente.preguntar');
                Route::post('/ia/asistente/ejecutar', [AsistenteController::class, 'ejecutar'])->name('ia.asistente.ejecutar');
                Route::post('/ia/asistente/resumir', [AsistenteController::class, 'resumir'])->name('ia.asistente.resumir');
                Route::post('/ia/asistente/favorito', [AsistenteController::class, 'favorito'])->name('ia.asistente.favorito');
                Route::post('/ia/asistente/borrar', [AsistenteController::class, 'borrar'])->name('ia.asistente.borrar');
                Route::post('/ia/asistente/csv', [AsistenteController::class, 'csv'])->name('ia.asistente.csv');
                Route::get('/ia/asistente/esquema', [AsistenteController::class, 'esquema'])->name('ia.asistente.esquema');
                Route::get('/ia/chat/estado', [ChatIaController::class, 'estado'])->name('ia.chat.estado');
                Route::post('/ia/chat/enviar', [ChatIaController::class, 'enviar'])->middleware('throttle:40,1')->name('ia.chat.enviar');
                Route::post('/ia/chat/limpiar', [ChatIaController::class, 'limpiar'])->name('ia.chat.limpiar');
                Route::post('/asistente/preguntar', [AsistenteController::class, 'ask'])
                    ->middleware('throttle:20,1')->name('asistente.ask');
            });
            Route::post('/consultas/dni', [DniController::class, 'consultar'])
                ->middleware('throttle:15,1')
                ->name('consultas.dni');

            Route::middleware('puede:calendario.ver')->group(function () {
                Route::get('/calendario', [CalendarioController::class, 'index'])->name('calendario');
                Route::get('/calendario/eventos', [CalendarioController::class, 'eventos'])->name('calendario.eventos');
                Route::patch('/calendario/reservas/{reserva}', [CalendarioController::class, 'reprogramar'])->name('calendario.reprogramar');
            });

            Route::middleware('puede:reservas.gestionar')->group(function () {
                Route::get('/reservas-tarifa-sugerida', [ReservaController::class, 'tarifaSugerida'])->name('reservas.tarifa-sugerida');
                Route::get('/reservas-disponibilidad', [ReservaController::class, 'disponibilidad'])->name('reservas.disponibilidad');
                Route::get('reservas/{reserva}/ticket', [ReservaController::class, 'ticket'])->name('reservas.ticket');
                Route::resource('reservas', ReservaController::class);
                Route::patch('reservas/{reserva}/estado', [ReservaController::class, 'cambiarEstado'])->name('reservas.estado');
                Route::post('reservas/{reserva}/cobrar-checkout', [ReservaController::class, 'cobrarYCheckout'])->name('reservas.cobrar-checkout');
                Route::post('reservas/{reserva}/consumos', [ConsumoController::class, 'store'])->name('reservas.consumos.store');
                Route::delete('reservas/{reserva}/consumos/{consumo}', [ConsumoController::class, 'destroy'])->name('reservas.consumos.destroy');
            });

            Route::middleware('puede:huespedes.gestionar')->group(function () {
                Route::resource('huespedes', HuespedController::class)->parameters(['huespedes' => 'huesped']);
            });

            Route::middleware('puede:facturacion.ver')->group(function () {
                Route::get('/facturacion', [FacturaController::class, 'index'])->name('facturacion');
                Route::get('/facturacion/{factura}', [FacturaController::class, 'show'])->name('facturacion.show')->whereNumber('factura');
                Route::get('/facturacion/{factura}/imprimir', [FacturaController::class, 'imprimir'])->name('facturacion.imprimir')->whereNumber('factura');
                Route::patch('/facturacion/{factura}/pagar', [FacturaController::class, 'pagar'])->name('facturacion.pagar');
                Route::post('/facturacion/{factura}/pagos', [PagoController::class, 'store'])->name('facturacion.pago');
                Route::delete('/facturacion/{factura}/pagos/{pago}', [PagoController::class, 'destroy'])->name('facturacion.pago.destroy');

                // Resumen diario de boletas (RC) — antes que las rutas con {factura}
                Route::get('/facturacion/resumen', [FacturacionElectronicaController::class, 'resumenIndex'])->name('facturacion.resumen');
                Route::post('/facturacion/resumen/generar', [FacturacionElectronicaController::class, 'resumenGenerar'])->name('facturacion.resumen.generar');
                Route::post('/facturacion/resumen/{resumen}/consultar', [FacturacionElectronicaController::class, 'resumenConsultar'])->name('facturacion.resumen.consultar')->whereNumber('resumen');
                Route::get('/facturacion/resumen/{resumen}/cdr', [FacturacionElectronicaController::class, 'resumenCdr'])->name('facturacion.resumen.cdr')->whereNumber('resumen');

                // Emisión electrónica del comprobante ante SUNAT
                Route::post('/facturacion/{factura}/emitir-sunat', [FacturacionElectronicaController::class, 'emitir'])->name('facturacion.emitir')->whereNumber('factura');
                Route::get('/facturacion/{factura}/xml', [FacturacionElectronicaController::class, 'descargarXml'])->name('facturacion.xml')->whereNumber('factura');
                Route::get('/facturacion/{factura}/cdr', [FacturacionElectronicaController::class, 'descargarCdr'])->name('facturacion.cdr')->whereNumber('factura');
            });
            Route::patch('/facturacion/{factura}/anular', [FacturaController::class, 'anular'])
                ->name('facturacion.anular')->middleware('puede:facturacion.anular');
            Route::post('/facturacion/{factura}/nota-credito', [FacturacionElectronicaController::class, 'notaCredito'])
                ->name('facturacion.nota-credito')->middleware('puede:facturacion.anular')->whereNumber('factura');

            Route::middleware('puede:housekeeping.gestionar')->group(function () {
                Route::get('/housekeeping', [HousekeepingController::class, 'index'])->name('housekeeping');
                Route::patch('/housekeeping/{habitacion}/estado', [HousekeepingController::class, 'actualizar'])->name('housekeeping.estado');
            });

            Route::middleware('puede:habitaciones.gestionar')->group(function () {
                Route::resource('habitaciones', HabitacionController::class);
                Route::delete('/habitaciones/{habitacione}/imagenes/{imagen}', [HabitacionController::class, 'eliminarImagen'])
                    ->name('habitaciones.imagenes.destroy');
            });

            Route::middleware('puede:productos.gestionar')->group(function () {
                Route::resource('productos', ProductoController::class)->except('show');
            });

            Route::middleware('puede:tarifas.gestionar')->group(function () {
                Route::resource('tarifas', TarifaTemporadaController::class)->parameters(['tarifas' => 'tarifa'])->except('show');
            });

            Route::middleware('puede:caja.gestionar')->group(function () {
                Route::get('/caja', [CajaController::class, 'index'])->name('caja');
                Route::post('/caja/abrir', [CajaController::class, 'abrir'])->name('caja.abrir');
                Route::post('/caja/{caja}/cerrar', [CajaController::class, 'cerrar'])->name('caja.cerrar');
            });

            Route::middleware('puede:reportes.ver')->group(function () {
                Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes');
                Route::get('/reportes/export', [ReporteController::class, 'export'])->name('reportes.export');
                Route::get('/reportes/pdf', [ReporteController::class, 'pdf'])->name('reportes.pdf');
                Route::get('/medallia', [ReporteController::class, 'opiniones'])->name('medallia');
            });

            // Backup & Sistema
            Route::get('/backup', [SistemaController::class, 'index'])->name('backup');
            Route::get('/backup/descargar', [SistemaController::class, 'backup'])->name('sistema.backup');
            Route::get('/backup/{backup}/descargar', [SistemaController::class, 'descargarBackup'])->name('sistema.backup.descargar');
            Route::delete('/backup/{backup}', [SistemaController::class, 'eliminarBackup'])->name('sistema.backup.eliminar');
            Route::post('/backup/cache', [SistemaController::class, 'limpiarCache'])->name('sistema.cache');

            // Sistema (solo administradores)
            Route::middleware('admin')->group(function () {
                Route::resource('usuarios', UsuarioController::class)->except('show');
                Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggle'])->name('usuarios.toggle');
                Route::post('/usuarios/{usuario}/restablecer-password', [UsuarioController::class, 'resetPassword'])->name('usuarios.password.reset');
                Route::delete('/usuarios/{usuario}/2fa', [UsuarioController::class, 'resetTwoFactor'])->name('usuarios.2fa.reset');
                Route::get('/usuarios-actividad', [UserActivityController::class, 'index'])->name('usuarios.activity');
                Route::post('/usuarios-invitaciones', [UserInvitationController::class, 'store'])->name('usuarios.invitations.store');
                Route::post('/usuarios-invitaciones/{invitation}/reenviar', [UserInvitationController::class, 'resend'])->name('usuarios.invitations.resend');
                Route::delete('/usuarios-invitaciones/{invitation}', [UserInvitationController::class, 'destroy'])->name('usuarios.invitations.destroy');
                Route::get('/configuracion', [ConfiguracionController::class, 'edit'])->name('configuracion');
                Route::put('/configuracion', [ConfiguracionController::class, 'update'])->name('configuracion.update');
                Route::get('/configuracion/reniec', [PeruDevsConfigController::class, 'edit'])->name('perudevs.config');
                Route::put('/configuracion/reniec', [PeruDevsConfigController::class, 'update'])->name('perudevs.config.update');
                Route::post('/configuracion/reniec/probar', [PeruDevsConfigController::class, 'probar'])->name('perudevs.config.probar');

                // Facturación Electrónica (SUNAT · Perú)
                Route::get('/facturacion/configuracion', [FacturacionElectronicaController::class, 'edit'])->name('facturacion.config');
                Route::put('/facturacion/configuracion', [FacturacionElectronicaController::class, 'update'])->name('facturacion.config.update');
                Route::post('/facturacion/configuracion/probar', [FacturacionElectronicaController::class, 'probar'])->name('facturacion.config.probar');
                Route::get('/roles', [RolPermisoController::class, 'index'])->name('roles');
                Route::put('/roles', [RolPermisoController::class, 'update'])->name('roles.update');
                Route::get('/mi-plan', [PlanController::class, 'index'])->name('plan');
                Route::post('/mi-plan/cambiar', [PlanController::class, 'cambiar'])->name('plan.cambiar');
            });
        });
    });
});
