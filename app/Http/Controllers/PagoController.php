<?php

namespace App\Http\Controllers;

use App\Models\CajaSesion;
use App\Models\Factura;
use App\Models\Pago;
use Illuminate\Http\Request;

class PagoController extends Controller
{
    public function store(Request $request, Factura $factura)
    {
        abort_if($factura->estado === 'anulada', 422, 'La factura está anulada.');

        $saldo = $factura->saldo();
        $data = $request->validate([
            'monto' => "required|numeric|min:0.01|max:$saldo",
            'metodo_pago' => 'required|in:efectivo,tarjeta,yape,transferencia',
            'nota' => 'nullable|string|max:255',
        ], [
            'monto.max' => "El monto no puede superar el saldo pendiente (S/ ".number_format($saldo, 2).").",
        ]);

        $r = app(\App\Services\OperacionService::class)->registrarPago(
            $factura, (float) $data['monto'], $data['metodo_pago'], $data['nota'] ?? null, $request->user()
        );

        return back()->with($r['ok'] ? 'ok' : 'error', $r['mensaje']);
    }

    public function destroy(Factura $factura, Pago $pago)
    {
        abort_unless($pago->factura_id === $factura->id, 404);
        $pago->delete();
        $factura->actualizarEstadoPorPagos();

        return back()->with('ok', 'Pago eliminado.');
    }
}
