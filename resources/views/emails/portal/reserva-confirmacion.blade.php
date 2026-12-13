<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reserva recibida · {{ $empresa->nombre }}</title>
</head>
<body style="margin:0;padding:0;background:#f3f6f7;color:#172033;font-family:Arial,Helvetica,sans-serif;line-height:1.5">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">Hemos recibido tu reserva en {{ $empresa->nombre }}. Consulta todos los detalles desde tu enlace personal.</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#f3f6f7">
        <tr><td align="center" style="padding:34px 14px">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;border-collapse:collapse">
                <tr><td style="padding:0 8px 16px">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
                        <tr>
                            <td><span style="display:inline-block;width:34px;height:34px;border-radius:10px;background:#d5a84d;color:#103c36;text-align:center;line-height:34px;font-size:18px;font-weight:800">▦</span><span style="margin-left:9px;color:#103c36;font-size:15px;font-weight:800;vertical-align:top;line-height:34px">{{ $empresa->nombre }}</span></td>
                            <td align="right" style="color:#6b7a80;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;vertical-align:middle">Reserva online</td>
                        </tr>
                    </table>
                </td></tr>
                <tr><td style="overflow:hidden;border:1px solid #dce5e7;border-radius:18px;background:#fff;box-shadow:0 8px 28px rgba(16,60,54,.08)">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
                        <tr><td style="padding:30px 34px;background:#103c36;color:#fff">
                            <div style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:#d9bd70">Reserva recibida</div>
                            <div style="margin-top:7px;font-size:26px;line-height:1.2;font-weight:800">Tu estadía empieza aquí</div>
                            <div style="margin-top:7px;color:#dce9e7;font-size:13px">Hemos registrado correctamente tu solicitud.</div>
                        </td></tr>
                        <tr><td style="padding:30px 34px 34px">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
                                <tr><td>
                                    <div style="display:inline-block;padding:6px 10px;border-radius:999px;background:#eaf7ef;color:#16804a;font-size:11px;font-weight:800;letter-spacing:.04em">SOLICITUD REGISTRADA</div>
                                    <h1 style="margin:14px 0 7px;color:#172033;font-size:23px;line-height:1.25">¡Gracias, {{ $reserva->huesped->nombres }}!</h1>
                                    <p style="margin:0;color:#687386;font-size:14px">Guarda este correo. Desde tu acceso personal podrás revisar tu reserva, completar el check-in y enviar solicitudes.</p>
                                </td></tr>
                                <tr><td style="padding-top:24px">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border:1px solid #d8e9e5;border-radius:14px;background:#f0f8f6">
                                        <tr><td style="padding:17px 18px">
                                            <div style="color:#24756a;font-size:10px;font-weight:800;letter-spacing:.13em;text-transform:uppercase">Código de reserva</div>
                                            <div style="margin-top:5px;color:#103c36;font-size:23px;font-weight:800;letter-spacing:.1em">{{ $reserva->codigo }}</div>
                                        </td><td align="right" style="padding:17px 18px;color:#16804a;font-size:22px">✓</td></tr>
                                    </table>
                                </td></tr>
                                <tr><td style="padding-top:24px">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse">
                                        <tr>
                                            <td width="50%" style="padding:0 8px 14px 0"><div style="color:#7b8990;font-size:11px">Entrada</div><div style="margin-top:3px;color:#172033;font-size:14px;font-weight:800">{{ $reserva->fecha_checkin->format('d/m/Y') }}</div></td>
                                            <td width="50%" style="padding:0 0 14px 8px"><div style="color:#7b8990;font-size:11px">Salida</div><div style="margin-top:3px;color:#172033;font-size:14px;font-weight:800">{{ $reserva->fecha_checkout->format('d/m/Y') }}</div></td>
                                        </tr>
                                        <tr>
                                            <td width="50%" style="padding:14px 8px 0 0;border-top:1px solid #e6edef"><div style="color:#7b8990;font-size:11px">Habitación</div><div style="margin-top:3px;color:#172033;font-size:14px;font-weight:800">N.º {{ $habitacion->numero }}</div></td>
                                            <td width="50%" style="padding:14px 0 0 8px;border-top:1px solid #e6edef"><div style="color:#7b8990;font-size:11px">Huéspedes</div><div style="margin-top:3px;color:#172033;font-size:14px;font-weight:800">{{ $reserva->adultos }} adultos{{ $reserva->ninos ? ' · '.$reserva->ninos.' niños' : '' }}</div></td>
                                        </tr>
                                    </table>
                                </td></tr>
                                <tr><td style="padding-top:24px">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border-top:1px solid #e6edef;border-bottom:1px solid #e6edef">
                                        <tr><td style="padding:17px 0;color:#687386;font-size:13px">Total estimado de la estadía</td><td align="right" style="padding:17px 0;color:#103c36;font-size:21px;font-weight:800">S/ {{ number_format($reserva->total, 2) }}</td></tr>
                                    </table>
                                </td></tr>
                                <tr><td style="padding-top:26px">
                                    <a href="{{ $url }}" style="display:block;padding:14px 18px;border-radius:10px;background:#d5a84d;color:#103c36;text-align:center;text-decoration:none;font-size:14px;font-weight:800">Ver mi reserva</a>
                                    <div style="margin-top:11px;color:#7b8990;font-size:11px;text-align:center">Tu enlace es personal y seguro. No lo compartas públicamente.</div>
                                </td></tr>
                            </table>
                        </td></tr>
                    </table>
                </td></tr>
                <tr><td style="padding:18px 10px 0;color:#7b8990;font-size:11px;text-align:center">Este mensaje fue enviado automáticamente por {{ $empresa->nombre }}.<br>Si necesitas ayuda, responde a este correo.</td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
