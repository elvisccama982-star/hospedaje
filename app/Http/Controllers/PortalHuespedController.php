<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\GuestDocument;
use App\Models\GuestPortalToken;
use App\Models\GuestRequest;
use App\Models\GuestSurvey;
use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\Reserva;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortalHuespedController extends Controller
{
    public function index(Request $request, Empresa $empresa)
    {
        $checkin = $request->input('fecha_checkin', today()->addDay()->toDateString());
        $checkout = $request->input('fecha_checkout', today()->addDays(2)->toDateString());
        $adultos = max(1, min(10, (int) $request->input('adultos', 1)));
        $habitaciones = $this->habitacionesPortal($empresa, $adultos);
        $ocupaciones = $this->ocupaciones($habitaciones);

        return view('portal.index', compact('empresa', 'habitaciones', 'ocupaciones', 'checkin', 'checkout'));
    }

    public function habitacion(Request $request, Empresa $empresa, int $habitacion)
    {
        $checkin = $request->input('fecha_checkin', today()->addDay()->toDateString());
        $checkout = $request->input('fecha_checkout', today()->addDays(2)->toDateString());
        $adultos = max(1, min(10, (int) $request->input('adultos', 1)));
        $room = Habitacion::with([
            'tipo',
            'imagenes',
            'reservas' => fn ($q) => $q
                ->where('estado', '!=', 'cancelada')
                ->select('id', 'habitacion_id', 'fecha_checkin', 'fecha_checkout', 'estado'),
        ])->where('empresa_id', $empresa->id)->findOrFail($habitacion);
        $noches = Carbon::parse($checkin)->diffInDays(Carbon::parse($checkout));
        $disponible = $noches > 0 && $this->habitacionesDisponibles($empresa, $checkin, $checkout, $adultos)->contains('id', $room->id);
        $roomOcupaciones = $this->ocupaciones(collect([$room]))[$room->id] ?? [];
        $fotoReferencia = $room->foto_path ? null : Habitacion::where('empresa_id', $empresa->id)
            ->where('tipo_habitacion_id', $room->tipo_habitacion_id)
            ->where('id', '!=', $room->id)
            ->whereNotNull('foto_path')
            ->value('foto_path');

        return view('portal.habitacion', compact('empresa', 'room', 'roomOcupaciones', 'checkin', 'checkout', 'adultos', 'noches', 'disponible', 'fotoReferencia'));
    }

    public function reservar(Request $request, Empresa $empresa)
    {
        $data = $request->validate([
            'habitacion_id' => ['required', 'integer'],
            'fecha_checkin' => ['required', 'date', 'after_or_equal:today'],
            'fecha_checkout' => ['required', 'date', 'after:fecha_checkin'],
            'adultos' => ['required', 'integer', 'min:1', 'max:10'],
            'ninos' => ['nullable', 'integer', 'min:0', 'max:10'],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'documento_numero' => ['required', 'string', 'max:30'],
        ]);
        $habitacion = Habitacion::where('empresa_id', $empresa->id)->findOrFail($data['habitacion_id']);
        $habitaciones = $this->habitacionesDisponibles($empresa, $data['fecha_checkin'], $data['fecha_checkout'], $data['adultos']);
        abort_unless($habitaciones->contains('id', $habitacion->id), 422, 'La habitación ya no está disponible para esas fechas.');

        $noches = Carbon::parse($data['fecha_checkin'])->diffInDays(Carbon::parse($data['fecha_checkout']));
        $reserva = DB::transaction(function () use ($data, $empresa, $habitacion, $noches) {
            $huesped = Huesped::create([
                'empresa_id' => $empresa->id, 'nombres' => $data['nombres'], 'apellidos' => $data['apellidos'],
                'documento_tipo' => 'DNI', 'documento_numero' => $data['documento_numero'],
                'email' => $data['email'], 'telefono' => $data['telefono'] ?? null,
            ]);
            $reserva = Reserva::create([
                'empresa_id' => $empresa->id, 'codigo' => $this->codigo(), 'huesped_id' => $huesped->id,
                'habitacion_id' => $habitacion->id, 'fecha_checkin' => $data['fecha_checkin'], 'fecha_checkout' => $data['fecha_checkout'],
                'noches' => $noches, 'adultos' => $data['adultos'], 'ninos' => $data['ninos'] ?? 0,
                'tarifa_noche' => $habitacion->precio_noche, 'total' => round((float) $habitacion->precio_noche * $noches, 2),
                'estado' => 'pendiente', 'notas' => 'Reserva creada desde el portal de huéspedes.',
            ]);
            GuestPortalToken::create(['reserva_id' => $reserva->id, 'token' => Str::random(48), 'expires_at' => now()->addYear()]);
            return $reserva;
        });
        $token = GuestPortalToken::where('reserva_id', $reserva->id)->firstOrFail();
        $url = route('portal.reserva', $token->token);
        $mensaje = 'Reserva recibida. Consulta los detalles desde esta pantalla.';
        try {
            Mail::send('emails.portal.reserva-confirmacion', [
                'empresa' => $empresa,
                'reserva' => $reserva,
                'habitacion' => $habitacion,
                'url' => $url,
            ], function ($mail) use ($data, $empresa) {
                $mail->to($data['email'])->subject('Reserva recibida · '.$empresa->nombre);
            });
            $mensaje = config('mail.default') === 'log'
                ? 'Reserva recibida. El correo está en modo de prueba y fue registrado en los logs.'
                : 'Reserva recibida. Te enviamos la confirmación al correo indicado.';
        } catch (\Throwable $e) {
            report($e);
            $mensaje = 'Reserva recibida, pero no pudimos enviar el correo. Puedes consultar tu reserva desde este enlace.';
        }
        return redirect()->route('portal.reserva', $token->token)->with('ok', $mensaje);
    }

    public function reserva(string $token)
    {
        $access = $this->access($token);
        $reserva = $access->reserva->load(['empresa', 'huesped', 'habitacion.tipo']);
        $documentos = GuestDocument::where('reserva_id', $reserva->id)->latest()->get();
        $solicitudes = GuestRequest::where('reserva_id', $reserva->id)->latest()->get();
        $encuesta = GuestSurvey::where('reserva_id', $reserva->id)->first();
        return view('portal.reserva', compact('access', 'reserva', 'documentos', 'solicitudes', 'encuesta'));
    }

    public function checkin(Request $request, string $token)
    {
        $reserva = $this->access($token)->reserva;
        $data = $request->validate(['documento_tipo' => 'required|in:DNI,CE,Pasaporte,RUC', 'documento_numero' => 'required|string|max:30', 'nacionalidad' => 'required|string|max:60', 'direccion' => 'nullable|string|max:255']);
        $reserva->huesped->update($data);
        $reserva->update(['checkin_online_at' => now()]);
        return back()->with('ok', 'Check-in online completado correctamente.');
    }

    public function documento(Request $request, string $token)
    {
        $reserva = $this->access($token)->reserva;
        $data = $request->validate(['documento' => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096', 'tipo' => 'required|in:documento_identidad,comprobante']);
        $file = $data['documento'];
        GuestDocument::create(['reserva_id' => $reserva->id, 'tipo' => $data['tipo'], 'ruta' => $file->store('guest-documents'), 'nombre_original' => $file->getClientOriginalName(), 'estado' => 'pendiente']);
        return back()->with('ok', 'Documento enviado para revisión.');
    }

    public function solicitud(Request $request, string $token)
    {
        $reserva = $this->access($token)->reserva;
        $data = $request->validate(['tipo' => 'required|in:toallas,limpieza,mantenimiento,restaurante,otro', 'detalle' => 'nullable|string|max:500']);
        GuestRequest::create(['reserva_id' => $reserva->id, ...$data]);
        return back()->with('ok', 'Solicitud enviada al equipo del hospedaje.');
    }

    public function encuesta(Request $request, string $token)
    {
        $reserva = $this->access($token)->reserva;
        $data = $request->validate(['calificacion' => 'required|integer|min:1|max:5', 'comentario' => 'nullable|string|max:1000']);

        if (GuestSurvey::where('reserva_id', $reserva->id)->exists()) {
            return back()->with('error', 'Esta reserva ya tiene una calificación registrada. Solo se permite una opinión por reserva.');
        }

        GuestSurvey::create(['reserva_id' => $reserva->id, ...$data]);
        return back()->with('ok', 'Gracias por compartir tu experiencia.');
    }

    private function access(string $token): GuestPortalToken
    {
        $access = GuestPortalToken::with('reserva')->where('token', $token)->firstOrFail();
        abort_if($access->expires_at && $access->expires_at->isPast(), 410, 'Este enlace de reserva ya expiró.');
        return $access;
    }

    private function habitacionesDisponibles(Empresa $empresa, string $checkin, string $checkout, int $adultos = 1)
    {
        return Habitacion::with('tipo')->where('empresa_id', $empresa->id)->where('estado', '!=', 'mantenimiento')->where('capacidad', '>=', $adultos)->whereDoesntHave('reservas', fn ($q) => $q->where('estado', '!=', 'cancelada')->whereDate('fecha_checkin', '<', $checkout)->whereDate('fecha_checkout', '>', $checkin))->orderBy('numero')->get();
    }

    private function habitacionesPortal(Empresa $empresa, int $adultos)
    {
        return Habitacion::with([
            'tipo',
            'reservas' => fn ($q) => $q
                ->where('estado', '!=', 'cancelada')
                ->select('id', 'habitacion_id', 'fecha_checkin', 'fecha_checkout', 'estado'),
        ])->where('empresa_id', $empresa->id)
            ->where('capacidad', '>=', $adultos)
            ->orderBy('numero')
            ->get();
    }

    private function ocupaciones($habitaciones): array
    {
        return $habitaciones->mapWithKeys(fn ($room) => [
            $room->id => $room->reservas->map(fn ($reserva) => [
                'checkin' => $reserva->fecha_checkin->toDateString(),
                'checkout' => $reserva->fecha_checkout->toDateString(),
                'estado' => $reserva->estado,
            ])->values()->all(),
        ])->all();
    }

    private function codigo(): string
    {
        do { $codigo = 'WEB-'.strtoupper(Str::random(8)); } while (Reserva::where('codigo', $codigo)->exists());
        return $codigo;
    }
}
