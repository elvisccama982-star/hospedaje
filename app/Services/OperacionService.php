<?php

namespace App\Services;

use App\Models\CajaSesion;
use App\Models\Factura;
use App\Models\HousekeepingTask;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de negocio de la operación diaria, compartidas por el panel web
 * y la API de la app móvil, para que ambas se comporten igual.
 *
 * Cada método devuelve ['ok' => bool, 'mensaje' => string].
 */
class OperacionService
{
    public const ESTADOS_RESERVA = ['pendiente', 'confirmada', 'checkin', 'checkout', 'cancelada'];
    public const METODOS_PAGO = ['efectivo', 'tarjeta', 'yape', 'transferencia'];

    public function cambiarEstadoReserva(Reserva $reserva, string $estado, User $user): array
    {
        if (! in_array($estado, self::ESTADOS_RESERVA, true)) {
            return ['ok' => false, 'mensaje' => 'Estado no válido.'];
        }

        if ($estado === 'checkout' && $this->saldoPendiente($reserva) > 0.001) {
            return ['ok' => false, 'mensaje' => "No se puede hacer check-out de {$reserva->codigo}: primero registra el pago pendiente."];
        }

        if ($estado === 'checkin') {
            $reserva->update(['estado' => $estado]);
            $reserva->habitacion?->update(['estado' => 'ocupada']);
        } elseif ($estado === 'checkout') {
            $this->finalizarCheckout($reserva, $user);
        } elseif ($estado === 'cancelada') {
            $reserva->update(['estado' => $estado]);
            $reserva->habitacion?->update(['estado' => 'limpieza']);
        } else {
            $reserva->update(['estado' => $estado]);
        }

        return ['ok' => true, 'mensaje' => "Reserva {$reserva->codigo} marcada como {$estado}."];
    }

    public function registrarPago(Factura $factura, float $monto, string $metodo, ?string $nota, User $user): array
    {
        if ($factura->estado === 'anulada') {
            return ['ok' => false, 'mensaje' => 'La factura está anulada.'];
        }
        if (! in_array($metodo, self::METODOS_PAGO, true)) {
            return ['ok' => false, 'mensaje' => 'Método de pago no válido.'];
        }
        $saldo = $factura->saldo();
        if ($monto <= 0 || $monto > $saldo + 0.001) {
            return ['ok' => false, 'mensaje' => 'El monto no puede superar el saldo pendiente (S/ '.number_format($saldo, 2).').'];
        }

        DB::transaction(function () use ($factura, $monto, $metodo, $nota, $user) {
            $sesion = CajaSesion::where('estado', 'abierta')->latest('id')->first();

            Pago::create([
                'factura_id' => $factura->id,
                'reserva_id' => $factura->reserva_id,
                'caja_sesion_id' => $sesion?->id,
                'user_id' => $user->id,
                'monto' => $monto,
                'metodo_pago' => $metodo,
                'fecha' => now()->toDateString(),
                'nota' => $nota,
            ]);

            $factura->update(['metodo_pago' => $metodo]);
            $factura->actualizarEstadoPorPagos();
        });

        $factura->refresh();

        return ['ok' => true, 'mensaje' => $factura->estaPagada()
            ? "Pago registrado. Factura {$factura->numero} cancelada en su totalidad."
            : 'Pago registrado. Saldo pendiente: S/ '.number_format($factura->saldo(), 2).'.'];
    }

    public function saldoPendiente(Reserva $reserva): float
    {
        $factura = $reserva->factura()->with('pagos')->first();

        return $factura ? $factura->saldo() : 0.0;
    }

    public function finalizarCheckout(Reserva $reserva, User $user): void
    {
        $reserva->update(['estado' => 'checkout']);
        $reserva->habitacion?->update(['estado' => 'limpieza']);

        HousekeepingTask::firstOrCreate([
            'habitacion_id' => $reserva->habitacion_id,
            'estado' => 'pendiente',
            'notas' => "Limpieza posterior al check-out {$reserva->codigo}.",
        ], [
            'creado_por' => $user->id,
            'prioridad' => 'alta',
        ]);
    }
}
