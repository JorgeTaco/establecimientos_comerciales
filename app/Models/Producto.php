<?php

namespace App\Models;

use App\Support\AlmacenamientoFotos;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'categoria_id', 'nombre', 'descripcion', 'foto_url', 'presentacion', 'precio_comercio',
    'precio_sugerido', 'pedido_minimo', 'capacidad_semanal', 'vida_util_dias',
    'requiere_refrigeracion', 'conservacion', 'zonas_entrega', 'frecuencia_entrega',
    'documentacion', 'archivado_en',
])]
#[Hidden(['user_id'])]
class Producto extends Model
{
    protected $table = 'productos';

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    protected function fotoUrl(): Attribute
    {
        return Attribute::get(AlmacenamientoFotos::urlVisible(...));
    }

    protected function casts(): array
    {
        return [
            'precio_comercio' => 'decimal:2',
            'precio_sugerido' => 'decimal:2',
            'requiere_refrigeracion' => 'boolean',
            'zonas_entrega' => 'array',
            'documentacion' => 'array',
            'archivado_en' => 'datetime',
        ];
    }
}
