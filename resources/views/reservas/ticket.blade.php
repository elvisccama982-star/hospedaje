@php
    $h = $reserva->huesped;
    $hab = $reserva->habitacion;
    $saldo = max(0, $total - $pagado);
    $estadoPago = $factura?->estado === 'anulada' ? 'Anulado' : ($saldo <= 0.009 ? 'Pagado' : ($pagado > 0 ? 'Pago parcial' : 'Pendiente'));
    $metodoLabel = $metodos->map(fn ($m) => ucfirst($m))->implode(', ') ?: '—';
    $numero = $factura?->comprobanteNumero() ?? $factura?->numero ?? str_pad($reserva->id, 6, '0', STR_PAD_LEFT);
    $embed = request()->boolean('embed');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket {{ $reserva->codigo }}</title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: {{ $embed ? '#2b2b2b' : '#e9e9ee' }}; }
        body { font-family: 'Courier New', Courier, monospace; color: #111; font-size: 12px; line-height: 1.35; }
        .tk { width: 80mm; margin: 16px auto; padding: 5mm 4mm 8mm; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.25); }
        .c { text-align: center; }
        .title { font-size: 15px; font-weight: 700; letter-spacing: 1px; margin: 0; text-transform: uppercase; }
        .sub { font-size: 10.5px; color: #333; }
        .hr { border: 0; border-top: 1px dashed #111; margin: 6px 0; }
        .row { margin: 3px 0; word-break: break-word; }
        .row b { font-weight: 700; }
        .items { width: 100%; border-collapse: collapse; font-size: 11px; }
        .items td { padding: 2px 0; vertical-align: top; }
        .items td.n { text-align: right; white-space: nowrap; padding-left: 6px; }
        .tot td { font-weight: 700; font-size: 13px; padding-top: 4px; }
        .qr { display: flex; justify-content: center; margin: 8px 0 4px; }
        .qr > div { padding: 4px; border: 1px solid #ccc; border-radius: 3px; }
        .foot { font-size: 11px; }
        .bar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 10px; background: #fff; border-bottom: 1px solid #ddd; font-family: system-ui, sans-serif; }
        .bar button, .bar a { border: 0; border-radius: 8px; padding: 8px 14px; font-size: 14px; cursor: pointer; text-decoration: none; background: #eee; color: #222; }
        .bar .pri { background: #6d28d9; color: #fff; }
        @media print {
            html, body { background: #fff; }
            .bar { display: none; }
            .tk { margin: 0; box-shadow: none; width: 80mm; }
        }
    </style>
</head>
<body>
@unless($embed)
    <div class="bar">
        <button class="pri" onclick="window.print()">🖨 Imprimir</button>
        <a href="{{ route('reservas.show', $reserva) }}">Volver a la reserva</a>
    </div>
@endunless

<div class="tk">
    <p class="title c">{{ $hotel['nombre'] }}</p>
    <div class="sub c">
        @if($hotel['ruc'])RUC: {{ $hotel['ruc'] }}<br>@endif
        @if($hotel['direccion']){{ $hotel['direccion'] }}<br>@endif
        @if($hotel['telefono'])Tel: {{ $hotel['telefono'] }}@endif
    </div>
    <hr class="hr">

    <div class="row"><b>N° Ticket:</b> {{ $numero }}</div>
    <div class="row"><b>Fecha:</b> {{ now()->format('d/m/Y H:i') }}</div>
    <div class="row"><b>Cliente:</b> {{ mb_strtoupper($h->nombre_completo ?? 'Sin huésped') }}</div>
    @if($h?->documento_numero)
        <div class="row"><b>{{ $h->documento_tipo ?: 'Doc' }}:</b> {{ $h->documento_numero }}</div>
    @endif
    <div class="row"><b>Habitación:</b> {{ $hab->numero ?? '—' }}@if($hab?->tipo) - {{ mb_strtoupper($hab->tipo->nombre) }}@endif</div>
    <div class="row"><b>Entrada:</b> {{ optional($reserva->fecha_checkin)->format('d/m/Y') }}</div>
    <div class="row"><b>Salida:</b> {{ optional($reserva->fecha_checkout)->format('d/m/Y') }}</div>
    <div class="row"><b>Noches:</b> {{ $reserva->noches }} &nbsp; <b>Huéspedes:</b> {{ (int) $reserva->adultos + (int) $reserva->ninos }}</div>
    <hr class="hr">

    <table class="items">
        <tr>
            <td>Hospedaje {{ $reserva->noches }} x S/ {{ number_format($reserva->tarifa_noche, 2) }}</td>
            <td class="n">{{ number_format($reserva->total, 2) }}</td>
        </tr>
        @foreach($reserva->consumos as $c)
            <tr>
                <td>{{ $c->cantidad }} x {{ $c->descripcion }}</td>
                <td class="n">{{ number_format($c->subtotal, 2) }}</td>
            </tr>
        @endforeach
        @if($factura && (float) $factura->igv > 0)
            <tr><td>Op. gravada</td><td class="n">{{ number_format($factura->subtotal, 2) }}</td></tr>
            <tr><td>IGV (18%)</td><td class="n">{{ number_format($factura->igv, 2) }}</td></tr>
        @endif
        <tr class="tot"><td>TOTAL</td><td class="n">S/ {{ number_format($total, 2) }}</td></tr>
        @if($pagado > 0 && $saldo > 0.009)
            <tr><td>Pagado</td><td class="n">{{ number_format($pagado, 2) }}</td></tr>
            <tr><td><b>Saldo</b></td><td class="n"><b>{{ number_format($saldo, 2) }}</b></td></tr>
        @endif
    </table>
    <hr class="hr">

    <div class="row"><b>Método de pago:</b> {{ $metodoLabel }}</div>
    <div class="row"><b>Estado:</b> {{ $estadoPago }}</div>
    <div class="row"><b>Código:</b> {{ $reserva->codigo }}</div>
    @if($reserva->usuario)
        <div class="row"><b>Atendido por:</b> {{ $reserva->usuario->name }}</div>
    @endif
    <hr class="hr">

    <div class="qr"><div id="qr"></div></div>
    <div class="c foot">Escanea para validar tu reserva</div>
    <hr class="hr">
    <div class="c foot">Gracias por su preferencia</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    try {
        new QRCode(document.getElementById('qr'), {
            text: @json($reserva->codigo . ' | ' . route('reservas.show', $reserva)),
            width: 96, height: 96, correctLevel: QRCode.CorrectLevel.M
        });
    } catch (e) { document.querySelector('.qr').style.display = 'none'; }
    @if(request()->boolean('print'))
        window.addEventListener('load', () => setTimeout(() => window.print(), 300));
    @endif
</script>
</body>
</html>
