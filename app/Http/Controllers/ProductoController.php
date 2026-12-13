<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $query = Producto::withCount('consumos');
        if ($request->filled('categoria')) {
            $query->where('categoria', $request->categoria);
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($w) use ($q) {
                $w->where('nombre', 'like', '%'.$q.'%')
                    ->orWhere('descripcion', 'like', '%'.$q.'%');
            });
        }
        if ($request->input('stock') === 'bajo') {
            $query->where('controla_stock', true)->whereColumn('stock', '<=', 'stock_minimo');
        }
        $productos = $query->orderBy('categoria')->orderBy('nombre')->paginate(15)->withQueryString();
        $categorias = Producto::CATEGORIAS;
        $resumen = [
            'total' => Producto::count(),
            'activos' => Producto::where('activo', true)->count(),
            'inactivos' => Producto::where('activo', false)->count(),
            'precio_promedio' => (float) Producto::where('activo', true)->avg('precio'),
            'consumos' => \App\Models\Consumo::count(),
            'stock_bajo' => Producto::where('controla_stock', true)->where('activo', true)->whereColumn('stock', '<=', 'stock_minimo')->count(),
        ];
        $porCategoria = Producto::select('categoria', DB::raw('COUNT(*) as total'))
            ->groupBy('categoria')
            ->pluck('total', 'categoria');

        return view('productos.index', compact('productos', 'categorias', 'resumen', 'porCategoria'));
    }

    public function create()
    {
        return view('productos.form', ['producto' => new Producto()]);
    }

    public function store(Request $request)
    {
        Producto::create($this->validar($request));
        return redirect()->route('productos.index')->with('ok', 'Producto creado.');
    }

    public function edit(Producto $producto)
    {
        return view('productos.form', compact('producto'));
    }

    public function update(Request $request, Producto $producto)
    {
        $producto->update($this->validar($request));
        return redirect()->route('productos.index')->with('ok', 'Producto actualizado.');
    }

    public function destroy(Producto $producto)
    {
        if ($producto->consumos()->exists()) {
            return back()->with('error', 'No se puede eliminar: el producto tiene consumos registrados.');
        }
        $producto->delete();
        return back()->with('ok', 'Producto eliminado.');
    }

    private function validar(Request $request): array
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:120',
            'categoria' => 'required|in:minibar,restaurante,lavanderia,servicios,otros',
            'precio' => 'required|numeric|min:0',
            'descripcion' => 'nullable|string',
            'activo' => 'required|boolean',
            'controla_stock' => 'nullable|boolean',
            'stock' => 'nullable|integer|min:0|max:1000000',
            'stock_minimo' => 'nullable|integer|min:0|max:1000000',
        ]);
        $data['controla_stock'] = (bool) ($data['controla_stock'] ?? false);
        $data['stock'] = (int) ($data['stock'] ?? 0);
        $data['stock_minimo'] = (int) ($data['stock_minimo'] ?? 0);

        return $data;
    }
}
