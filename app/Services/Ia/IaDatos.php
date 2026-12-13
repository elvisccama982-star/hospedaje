<?php

namespace App\Services\Ia;

use App\Models\CajaSesion;
use App\Models\Consumo;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\GuestRequest;
use App\Models\GuestSurvey;
use App\Models\Habitacion;
use App\Models\HousekeepingTask;
use App\Models\Huesped;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Reserva;
use App\Models\TarifaTemporada;
use App\Models\TipoHabitacion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Motor de consulta de SOLO LECTURA para el agente de IA.
 *
 * La IA no ve tablas ni escribe SQL: elige una entidad de esta lista cerrada,
 * filtra, agrupa y calcula sobre filas ya acotadas a la empresa activa (los
 * modelos aplican el scope de empresa). No expone credenciales ni contraseñas.
 */
class IaDatos
{
    private const MAX_FILAS = 3000;
    private const MAX_RESPUESTA = 100;

    /** @return array<string, array{desc: string, campos: list<string>, cargar: callable}> */
    private function definiciones(): array
    {
        $fecha = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('Y-m-d') : null;
        $fechaHora = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('Y-m-d H:i') : null;
        $si = fn ($v) => $v ? 'si' : 'no';

        return [
            'habitaciones' => [
                'desc' => 'Habitaciones del hotel (estado actual: disponible, ocupada, limpieza, mantenimiento…)',
                'campos' => ['numero', 'tipo', 'piso', 'capacidad', 'precio_noche', 'estado', 'amenidades'],
                'cargar' => fn () => Habitacion::with('tipo')->orderBy('numero')->limit(self::MAX_FILAS)->get()->map(fn ($h) => [
                    'numero' => $h->numero, 'tipo' => $h->tipo?->nombre, 'piso' => $h->piso, 'capacidad' => $h->capacidad,
                    'precio_noche' => (float) $h->precio_noche, 'estado' => $h->estado, 'amenidades' => implode(', ', $h->amenidades ?: []),
                ]),
            ],
            'reservas' => [
                'desc' => 'Reservas (estado: pendiente, confirmada, checkin, checkout, cancelada…)',
                'campos' => ['codigo', 'huesped', 'habitacion', 'tipo_habitacion', 'fecha_checkin', 'fecha_checkout', 'noches', 'adultos', 'ninos', 'tarifa_noche', 'total', 'estado', 'creada'],
                'cargar' => fn () => Reserva::with(['huesped', 'habitacion.tipo'])->latest('fecha_checkin')->limit(self::MAX_FILAS)->get()->map(fn ($r) => [
                    'codigo' => $r->codigo, 'huesped' => $r->huesped?->nombre_completo, 'habitacion' => $r->habitacion?->numero,
                    'tipo_habitacion' => $r->habitacion?->tipo?->nombre, 'fecha_checkin' => $fecha($r->fecha_checkin),
                    'fecha_checkout' => $fecha($r->fecha_checkout), 'noches' => $r->noches, 'adultos' => $r->adultos, 'ninos' => $r->ninos,
                    'tarifa_noche' => (float) $r->tarifa_noche, 'total' => (float) $r->total, 'estado' => $r->estado, 'creada' => $fecha($r->created_at),
                ]),
            ],
            'huespedes' => [
                'desc' => 'Huéspedes registrados',
                'campos' => ['nombre', 'documento_tipo', 'nacionalidad', 'email', 'telefono', 'vip', 'registrado'],
                'cargar' => fn () => Huesped::latest()->limit(self::MAX_FILAS)->get()->map(fn ($h) => [
                    'nombre' => $h->nombre_completo, 'documento_tipo' => $h->documento_tipo, 'nacionalidad' => $h->nacionalidad,
                    'email' => $h->email, 'telefono' => $h->telefono, 'vip' => $si($h->vip), 'registrado' => $fecha($h->created_at),
                ]),
            ],
            'facturas' => [
                'desc' => 'Facturas y comprobantes (estado: pendiente, pagada, anulada…). saldo = lo que falta cobrar',
                'campos' => ['numero', 'fecha', 'subtotal', 'igv', 'total', 'saldo', 'estado', 'metodo_pago', 'tipo_comprobante'],
                'cargar' => fn () => Factura::with('pagos')->latest('fecha')->limit(self::MAX_FILAS)->get()->map(fn ($f) => [
                    'numero' => $f->numero, 'fecha' => $fecha($f->fecha), 'subtotal' => (float) $f->subtotal, 'igv' => (float) $f->igv,
                    'total' => (float) $f->total, 'saldo' => (float) $f->saldo(), 'estado' => $f->estado, 'metodo_pago' => $f->metodo_pago,
                    'tipo_comprobante' => $f->tipo_comprobante,
                ]),
            ],
            'pagos' => [
                'desc' => 'Pagos recibidos (ingresos reales de caja)',
                'campos' => ['fecha', 'monto', 'metodo_pago', 'reserva', 'nota'],
                'cargar' => fn () => Pago::with('reserva')->latest('fecha')->limit(self::MAX_FILAS)->get()->map(fn ($p) => [
                    'fecha' => $fecha($p->fecha), 'monto' => (float) $p->monto, 'metodo_pago' => $p->metodo_pago,
                    'reserva' => $p->reserva?->codigo, 'nota' => $p->nota,
                ]),
            ],
            'productos' => [
                'desc' => 'Catálogo de productos y servicios (minibar, restaurante, lavandería, servicios). controla_stock=si indica que lleva inventario: stock = unidades disponibles, stock_minimo = umbral de alerta, stock_bajo=si cuando stock <= stock_minimo. Con controla_stock=no es un servicio sin inventario (ignora su stock)',
                'campos' => ['nombre', 'categoria', 'precio', 'descripcion', 'activo', 'controla_stock', 'stock', 'stock_minimo', 'stock_bajo'],
                'cargar' => fn () => Producto::orderBy('categoria')->orderBy('nombre')->limit(self::MAX_FILAS)->get()->map(fn ($p) => [
                    'nombre' => $p->nombre, 'categoria' => $p->categoria, 'precio' => (float) $p->precio,
                    'descripcion' => $p->descripcion, 'activo' => $si($p->activo),
                    'controla_stock' => $si($p->controla_stock), 'stock' => $p->controla_stock ? (int) $p->stock : null,
                    'stock_minimo' => $p->controla_stock ? (int) $p->stock_minimo : null, 'stock_bajo' => $si($p->stockBajo()),
                ]),
            ],
            'consumos' => [
                'desc' => 'Consumos de productos/servicios cargados a reservas (lo que se vendió)',
                'campos' => ['fecha', 'producto', 'categoria', 'descripcion', 'cantidad', 'precio_unit', 'subtotal', 'reserva'],
                'cargar' => fn () => Consumo::with(['producto', 'reserva'])->latest('fecha')->limit(self::MAX_FILAS)->get()->map(fn ($c) => [
                    'fecha' => $fecha($c->fecha), 'producto' => $c->producto?->nombre ?? $c->descripcion, 'categoria' => $c->producto?->categoria,
                    'descripcion' => $c->descripcion, 'cantidad' => (int) $c->cantidad, 'precio_unit' => (float) $c->precio_unit,
                    'subtotal' => (float) $c->subtotal, 'reserva' => $c->reserva?->codigo,
                ]),
            ],
            'caja_sesiones' => [
                'desc' => 'Sesiones de caja (apertura/cierre, montos y diferencias)',
                'campos' => ['abierta', 'cerrada', 'estado', 'usuario', 'monto_inicial', 'monto_esperado', 'monto_final', 'diferencia', 'notas'],
                'cargar' => fn () => CajaSesion::with('usuario')->latest('abierta_at')->limit(self::MAX_FILAS)->get()->map(fn ($c) => [
                    'abierta' => $fechaHora($c->abierta_at), 'cerrada' => $fechaHora($c->cerrada_at), 'estado' => $c->estado,
                    'usuario' => $c->usuario?->name, 'monto_inicial' => (float) $c->monto_inicial, 'monto_esperado' => (float) $c->monto_esperado,
                    'monto_final' => $c->monto_final === null ? null : (float) $c->monto_final,
                    'diferencia' => $c->diferencia === null ? null : (float) $c->diferencia, 'notas' => $c->notas,
                ]),
            ],
            'tipos_habitacion' => [
                'desc' => 'Tipos de habitación y su precio base',
                'campos' => ['nombre', 'capacidad', 'precio_base', 'activo', 'habitaciones'],
                'cargar' => function () use ($si) {
                    $conteo = Habitacion::query()->get(['tipo_habitacion_id'])->countBy('tipo_habitacion_id');
                    return TipoHabitacion::orderBy('nombre')->get()->map(fn ($t) => [
                        'nombre' => $t->nombre, 'capacidad' => $t->capacidad, 'precio_base' => (float) $t->precio_base,
                        'activo' => $si($t->activo), 'habitaciones' => (int) ($conteo[$t->id] ?? 0),
                    ]);
                },
            ],
            'tarifas_temporada' => [
                'desc' => 'Tarifas por temporada (ajustes de precio por fechas)',
                'campos' => ['nombre', 'tipo', 'fecha_inicio', 'fecha_fin', 'ajuste_tipo', 'ajuste_valor', 'activo'],
                'cargar' => fn () => TarifaTemporada::orderBy('fecha_inicio')->limit(500)->get()->map(fn ($t) => [
                    'nombre' => $t->nombre, 'tipo' => $t->tipo, 'fecha_inicio' => $fecha($t->fecha_inicio), 'fecha_fin' => $fecha($t->fecha_fin),
                    'ajuste_tipo' => $t->ajuste_tipo, 'ajuste_valor' => (float) $t->ajuste_valor, 'activo' => $si($t->activo),
                ]),
            ],
            'personal' => [
                'desc' => 'Usuarios/personal del hotel (sin credenciales)',
                'campos' => ['nombre', 'rol', 'activo', 'ultimo_acceso'],
                'cargar' => fn () => User::where('empresa_id', auth()->user()->empresa_id)->orderBy('name')->limit(500)->get()->map(fn ($u) => [
                    'nombre' => $u->name, 'rol' => $u->rol, 'activo' => $si($u->activo), 'ultimo_acceso' => $fechaHora($u->last_login_at),
                ]),
            ],
            'housekeeping' => [
                'desc' => 'Tareas de limpieza/mantenimiento (estado: pendiente, en_limpieza, inspeccion, mantenimiento, lista…)',
                'campos' => ['habitacion', 'estado', 'prioridad', 'notas', 'creada', 'iniciada', 'completada'],
                'cargar' => fn () => HousekeepingTask::with('habitacion')->latest()->limit(self::MAX_FILAS)->get()->map(fn ($t) => [
                    'habitacion' => $t->habitacion?->numero, 'estado' => $t->estado, 'prioridad' => $t->prioridad, 'notas' => $t->notas,
                    'creada' => $fecha($t->created_at), 'iniciada' => $fechaHora($t->iniciada_at), 'completada' => $fechaHora($t->completada_at),
                ]),
            ],
            'solicitudes_huespedes' => [
                'desc' => 'Solicitudes que hacen los huéspedes desde su portal',
                'campos' => ['reserva', 'tipo', 'detalle', 'estado', 'creada'],
                'cargar' => fn () => GuestRequest::whereHas('reserva')->with('reserva')->latest()->limit(1000)->get()->map(fn ($s) => [
                    'reserva' => $s->reserva?->codigo, 'tipo' => $s->tipo, 'detalle' => $s->detalle, 'estado' => $s->estado, 'creada' => $fecha($s->created_at),
                ]),
            ],
            'encuestas_huespedes' => [
                'desc' => 'Encuestas de satisfacción (calificación 1 a 5 y comentario)',
                'campos' => ['reserva', 'calificacion', 'comentario', 'fecha'],
                'cargar' => fn () => GuestSurvey::whereHas('reserva')->with('reserva')->latest()->limit(1000)->get()->map(fn ($e) => [
                    'reserva' => $e->reserva?->codigo, 'calificacion' => (int) $e->calificacion, 'comentario' => $e->comentario, 'fecha' => $fecha($e->created_at),
                ]),
            ],
            'empresa' => [
                'desc' => 'Datos del hotel (nombre, RUC, contacto, suscripción)',
                'campos' => ['nombre', 'ruc', 'email', 'telefono', 'direccion', 'suscripcion_hasta'],
                'cargar' => fn () => collect(Empresa::whereKey(auth()->user()->empresa_id)->get())->map(fn ($e) => [
                    'nombre' => $e->nombre, 'ruc' => $e->ruc, 'email' => $e->email, 'telefono' => $e->telefono,
                    'direccion' => $e->direccion, 'suscripcion_hasta' => $fecha($e->suscripcion_hasta),
                ]),
            ],
        ];
    }

    /** Descripción compacta de las entidades para el prompt de la IA. */
    public function catalogo(): string
    {
        return collect($this->definiciones())->map(fn (array $d, string $nombre) => '- '.$nombre.': '.$d['desc'].'. Campos: '.implode(', ', $d['campos']))->implode("\n");
    }

    public function nombresEntidades(): array
    {
        return array_keys($this->definiciones());
    }

    public function ejecutar(string $herramienta, array $args): array
    {
        if ($herramienta !== 'consultar_datos') {
            return ['error' => 'Herramienta desconocida: '.$herramienta];
        }
        try {
            return $this->consultar($args);
        } catch (\Throwable $e) {
            report($e);
            return ['error' => 'No se pudo ejecutar la consulta: '.Str::limit($e->getMessage(), 200)];
        }
    }

    private function consultar(array $args): array
    {
        $defs = $this->definiciones();
        $entidad = (string) ($args['entidad'] ?? '');
        if (! isset($defs[$entidad])) {
            return ['error' => 'Entidad inválida. Usa una de: '.implode(', ', array_keys($defs))];
        }
        $campos = $defs[$entidad]['campos'];

        /** @var Collection<int, array> $filas */
        $filas = collect(($defs[$entidad]['cargar'])())->values();
        $cargadas = $filas->count();

        // Filtros
        foreach ((array) ($args['filtros'] ?? []) as $filtro) {
            $campo = (string) ($filtro['campo'] ?? '');
            $op = (string) ($filtro['operador'] ?? '=');
            if (! in_array($campo, $campos, true)) return ['error' => "Campo inválido en filtros: {$campo}. Campos de {$entidad}: ".implode(', ', $campos)];
            if (! in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'contiene', 'en'], true)) return ['error' => "Operador inválido: {$op}"];
            $valor = (string) ($filtro['valor'] ?? '');
            $filas = $filas->filter(fn (array $fila) => $this->comparar($fila[$campo] ?? null, $op, $valor))->values();
        }
        $coincidentes = $filas->count();

        $avisos = [];
        $agrupar = array_slice(array_values(array_filter((array) ($args['agrupar_por'] ?? []), 'is_string')), 0, 2);
        $metricas = array_slice(array_values(array_filter((array) ($args['metricas'] ?? []), 'is_array')), 0, 6);

        foreach ($agrupar as $g) {
            [$base] = explode(':', $g.':');
            if (! in_array($base, $campos, true)) return ['error' => "Campo inválido en agrupar_por: {$g}"];
        }
        foreach ($metricas as $m) {
            $fn = (string) ($m['funcion'] ?? '');
            if (! in_array($fn, ['contar', 'sumar', 'promedio', 'minimo', 'maximo'], true)) return ['error' => "Función inválida: {$fn}"];
            if ($fn !== 'contar' && ! in_array((string) ($m['campo'] ?? ''), $campos, true)) return ['error' => "La métrica {$fn} requiere un campo válido de {$entidad}"];
        }

        if ($agrupar || $metricas) {
            if (! $metricas) $metricas = [['funcion' => 'contar']];
            $grupos = $agrupar
                ? $filas->groupBy(fn (array $fila) => implode(' | ', array_map(fn ($g) => (string) $this->valorAgrupado($fila, $g), $agrupar)))
                : collect(['total' => $filas]);
            $salida = $grupos->map(function (Collection $items, $clave) use ($agrupar, $metricas) {
                $fila = [];
                foreach ($agrupar as $i => $g) {
                    $fila[$g] = $this->valorAgrupado($items->first(), $g);
                }
                foreach ($metricas as $m) {
                    $fn = $m['funcion'];
                    $campo = $m['campo'] ?? null;
                    $fila[$fn === 'contar' ? 'contar'.($campo ? '_'.$campo : '') : $fn.'_'.$campo] = $this->metrica($items, $fn, $campo);
                }
                return $fila;
            })->values();
        } else {
            $pedidos = array_values(array_filter((array) ($args['campos'] ?? []), 'is_string'));
            $seleccion = array_values(array_intersect($pedidos, $campos)) ?: $campos;
            $inexistentes = array_values(array_diff($pedidos, $campos));
            if ($inexistentes) $avisos[] = 'Estos campos NO existen en '.$entidad.' y se ignoraron: '.implode(', ', $inexistentes).'. Campos reales: '.implode(', ', $campos).'.';
            $salida = $filas->map(fn (array $fila) => array_intersect_key($fila, array_flip($seleccion)))->values();
        }

        // Orden
        if ($orden = (string) ($args['ordenar_por'] ?? '')) {
            $desc = strtolower((string) ($args['orden'] ?? 'asc')) === 'desc';
            $salida = $salida->sort(function ($a, $b) use ($orden, $desc) {
                $x = $a[$orden] ?? null;
                $y = $b[$orden] ?? null;
                $r = (is_numeric($x) && is_numeric($y)) ? $x <=> $y : strcmp((string) $x, (string) $y);
                return $desc ? -$r : $r;
            })->values();
        }

        $limite = max(1, min(self::MAX_RESPUESTA, (int) ($args['limite'] ?? 50)));

        return [
            'entidad' => $entidad,
            'total_filas_coincidentes' => $coincidentes,
            'filas_devueltas' => min($limite, $salida->count()),
            'nota' => trim(($cargadas >= self::MAX_FILAS ? 'Se analizaron solo las '.self::MAX_FILAS.' filas más recientes. ' : '').implode(' ', $avisos)) ?: null,
            'filas' => $salida->take($limite)->all(),
        ];
    }

    private function norm(mixed $v): string
    {
        return Str::lower(Str::ascii(trim((string) $v)));
    }

    private function comparar(mixed $a, string $op, string $valor): bool
    {
        if ($op === 'contiene') return str_contains($this->norm($a), $this->norm($valor));
        if ($op === 'en') {
            foreach (explode(',', $valor) as $opcion) {
                if ($this->norm($a) === $this->norm($opcion)) return true;
            }
            return false;
        }
        if (in_array($op, ['>', '>=', '<', '<='], true) && ($a === null || $a === '')) return false;

        if (is_numeric($a) && is_numeric($valor)) {
            $x = (float) $a;
            $y = (float) $valor;
        } else {
            $x = $this->norm($a);
            $y = $this->norm($valor);
        }

        return match ($op) {
            '=' => $x == $y,
            '!=' => $x != $y,
            '>' => $x > $y,
            '>=' => $x >= $y,
            '<' => $x < $y,
            '<=' => $x <= $y,
            default => false,
        };
    }

    private function valorAgrupado(array $fila, string $g): mixed
    {
        [$base, $parte] = array_pad(explode(':', $g, 2), 2, null);
        $v = $fila[$base] ?? null;
        if ($v === null || $v === '') return 'sin dato';
        return match ($parte) {
            'mes' => substr((string) $v, 0, 7),
            'anio' => substr((string) $v, 0, 4),
            'dia' => substr((string) $v, 0, 10),
            default => $v,
        };
    }

    private function metrica(Collection $items, string $fn, ?string $campo): mixed
    {
        if ($fn === 'contar') {
            return $campo ? $items->filter(fn ($f) => ($f[$campo] ?? null) !== null && $f[$campo] !== '')->count() : $items->count();
        }
        $valores = $items->pluck($campo)->filter(fn ($v) => $v !== null && $v !== '')->values();
        if ($valores->isEmpty()) return null;
        if ($valores->every(fn ($v) => is_numeric($v))) {
            $n = $valores->map(fn ($v) => (float) $v);
            return round((float) match ($fn) { 'sumar' => $n->sum(), 'promedio' => $n->avg(), 'minimo' => $n->min(), 'maximo' => $n->max() }, 2);
        }
        return match ($fn) { 'minimo' => $valores->min(), 'maximo' => $valores->max(), default => null };
    }
}
