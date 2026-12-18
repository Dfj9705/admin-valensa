<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use HasFactory;

    public function scopeCatalog($query)
    {
        return $query->select(['pro_id', 'pro_nombre', 'pro_sku', 'pro_descripcion', 'pro_precio_venta_max', 'pro_imagenes', 'slug'])
            ->where('pro_activo', true)->whereJsonLength('pro_imagenes', '>', 0)
            ->whereHas('movimientos')
            ->addSelect(['balance' => ProductoMovimiento::selectRaw(
                "SUM(CASE WHEN mop_tipo IN ('entrada','devolucion') THEN mop_cantidad
                    WHEN mop_tipo IN ('salida','venta') THEN -mop_cantidad ELSE 0 END)"
            )->whereColumn('movimientos_productos.pro_id', 'productos.pro_id')]);
    }

    public function publicPrice(): string
    {
        return is_numeric($this->pro_precio_venta_max)
            ? 'Q '.number_format($this->pro_precio_venta_max, 2) : 'Consultar precio';
    }

    public function newSlug(): string
    {
        $base = rtrim(substr(\Illuminate\Support\Str::slug($this->pro_nombre), 0, 160), '-') ?: 'equipo';
        $slug = $base;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.bin2hex(random_bytes(4));
        }
        return $slug;
    }
    protected $primaryKey = 'pro_id';

    protected $fillable = [
        'pro_nombre',
        'pro_sku',
        'pro_descripcion',
        'pro_stock',
        'pro_precio_costo',
        'pro_precio_venta_min',
        'pro_precio_venta_max',
        'pro_imagenes',
        'pro_activo',
    ];

    protected $casts = [
        'pro_imagenes' => 'array',
        'pro_activo' => 'boolean',
    ];

    public function movimientos()
    {
        return $this->hasMany(ProductoMovimiento::class, 'pro_id', 'pro_id');
    }

    public function getProStockAttribute(): int
    {
        return (int) $this->movimientos()
            ->selectRaw("
            COALESCE(SUM(CASE WHEN mop_tipo = 'entrada' THEN mop_cantidad ELSE 0 END), 0)
            +
            COALESCE(SUM(CASE WHEN mop_tipo = 'devolucion' THEN mop_cantidad ELSE 0 END), 0)
            -
            COALESCE(SUM(CASE WHEN mop_tipo = 'salida' THEN mop_cantidad ELSE 0 END), 0)
            -
            COALESCE(SUM(CASE WHEN mop_tipo = 'venta' THEN mop_cantidad ELSE 0 END), 0)
            AS stock
        ")
            ->value('stock') ?? 0;
    }

    protected static function booted(): void
    {
        // Registrar usuario al crear
        static::creating(function (Producto $producto) {
            $producto->slug = $producto->newSlug();
            if (auth()->check()) {
                $producto->pro_created_by = auth()->id();
            }
        });

        // Registrar usuario al modificar
        static::updating(function (Producto $producto) {
            if (auth()->check()) {
                $producto->pro_updated_by = auth()->id();
            }
        });

        // Conservar validación de eliminación existente
        static::deleting(function ($record) {
            if (
                !(
                    !$record->movimientos()->exists()
                    && !\App\Models\VentaProducto::where(
                        'pro_id',
                        $record->getKey()
                    )->exists()
                )
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'registro' => 'Este registro tiene historial asociado. Desactívalo en lugar de eliminarlo.',
                ]);
            }
        });
    }

}
