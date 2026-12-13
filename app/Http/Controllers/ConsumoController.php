<?php

namespace App\Http\Controllers;

use App\Models\Consumo;
use App\Models\Producto;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConsumoController extends Controller
{
    public function store(Request $request, Reserva $reserva)
    {
        $data = $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|integer|min:1|max:99',
        ]);

        // Transacción con bloqueo: evita vender la misma unidad dos veces si
        // dos recepcionistas registran consumos al mismo tiempo.
        $resultado = DB::transaction(function () use ($data, $reserva, $request) {
            $producto = Producto::lockForUpdate()->findOrFail($data['producto_id']);

            if ($producto->controla_stock && $producto->stock < $data['cantidad']) {
                return ['error' => $producto->stock > 0
                    ? "Stock insuficiente de {$producto->nombre}: solo quedan {$producto->stock}."
                    : "{$producto->nombre} está agotado."];
            }

            Consumo::create([
                'reserva_id' => $reserva->id,
                'producto_id' => $producto->id,
                'descripcion' => $producto->nombre,
                'cantidad' => $data['cantidad'],
                'precio_unit' => $producto->precio,
                'subtotal' => round((float) $producto->precio * $data['cantidad'], 2),
                'fecha' => now()->toDateString(),
                'user_id' => $request->user()->id,
            ]);

            if ($producto->controla_stock) {
                $producto->decrement('stock', $data['cantidad']);
            }

            return ['producto' => $producto->fresh()];
        });

        if (isset($resultado['error'])) {
            return back()->with('error', $resultado['error'])->withInput();
        }

        $this->recalcularFactura($reserva);

        $producto = $resultado['producto'];
        $mensaje = "Consumo agregado: {$producto->nombre} x{$data['cantidad']}.";
        if ($producto->stockBajo()) {
            $mensaje .= $producto->agotado() ? ' Se agotó el stock.' : " Stock bajo: quedan {$producto->stock}.";
        }

        return back()->with('ok', $mensaje);
    }

    public function destroy(Reserva $reserva, Consumo $consumo)
    {
        abort_unless($consumo->reserva_id === $reserva->id, 404);

        DB::transaction(function () use ($consumo) {
            // Al anular un consumo, las unidades vuelven al inventario.
            $producto = $consumo->producto_id ? Producto::lockForUpdate()->find($consumo->producto_id) : null;
            if ($producto && $producto->controla_stock) {
                $producto->increment('stock', (int) $consumo->cantidad);
            }
            $consumo->delete();
        });
        $this->recalcularFactura($reserva);

        return back()->with('ok', 'Consumo eliminado.');
    }

    /** Recalcula la factura: hospedaje + consumos (IGV 18%). */
    private function recalcularFactura(Reserva $reserva): void
    {
        $factura = $reserva->factura;
        if (! $factura || $factura->estado === 'anulada') {
            return;
        }

        $total = round((float) $reserva->total + $reserva->totalConsumos(), 2);
        $subtotal = round($total / 1.18, 2);

        $factura->update([
            'total' => $total,
            'subtotal' => $subtotal,
            'igv' => round($total - $subtotal, 2),
        ]);
        $factura->actualizarEstadoPorPagos();
    }
}
