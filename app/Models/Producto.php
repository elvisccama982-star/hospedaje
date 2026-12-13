<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use BelongsToEmpresa;

    protected $table = 'productos';

    protected $fillable = [
        'empresa_id', 'nombre', 'categoria', 'precio', 'descripcion', 'activo',
        'controla_stock', 'stock', 'stock_minimo',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'activo' => 'boolean',
        'controla_stock' => 'boolean',
        'stock' => 'integer',
        'stock_minimo' => 'integer',
    ];

    /** Sin unidades disponibles (solo aplica si el producto controla stock). */
    public function agotado(): bool
    {
        return $this->controla_stock && $this->stock <= 0;
    }

    /** En o por debajo del mínimo configurado. */
    public function stockBajo(): bool
    {
        return $this->controla_stock && $this->stock <= $this->stock_minimo;
    }

    public const CATEGORIAS = ['minibar', 'restaurante', 'lavanderia', 'servicios', 'otros'];

    public function consumos()
    {
        return $this->hasMany(Consumo::class);
    }

    public function badgeColor(): string
    {
        return match ($this->categoria) {
            'minibar'     => 'info',
            'restaurante' => 'warning',
            'lavanderia'  => 'primary',
            'servicios'   => 'success',
            default       => 'secondary',
        };
    }
}
