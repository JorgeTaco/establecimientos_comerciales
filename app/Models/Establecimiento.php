<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['nombre', 'tipo', 'parroquia', 'latitud', 'longitud', 'recepcion_proveedores'])]
class Establecimiento extends Model
{
    protected function casts(): array
    {
        return [
            'latitud' => 'float',
            'longitud' => 'float',
        ];
    }

    #[Scope]
    protected function coincideConTexto(Builder $consulta, string $texto): void
    {
        $patron = '%'.$texto.'%';
        $postgres = $consulta->getConnection()->getDriverName() === 'pgsql';

        $coincidencias = function (Builder $filtro, array $columnas) use ($postgres, $patron): void {
            foreach ($columnas as $indice => $columna) {
                $union = $indice === 0 ? 'and' : 'or';
                if ($postgres) {
                    // PostgreSQL 17 no admite LIKE sobre la intercalación insensible a acentos.
                    $campo = $filtro->getQuery()->getGrammar()->wrap($columna);
                    $normalizar = fn (string $expresion) => "translate(lower({$expresion} COLLATE \"default\"), 'áéíóúüñ', 'aeiouun')";
                    $filtro->whereRaw($normalizar($campo).' LIKE '.$normalizar('CAST(? AS text)'), [$patron], $union);
                } else {
                    $filtro->whereLike($columna, $patron, boolean: $union);
                }
            }
        };

        $consulta->where(function (Builder $filtro) use ($coincidencias): void {
            $coincidencias($filtro, ['nombre', 'parroquia']);
            $filtro->orWhereHas('perfilComercial', fn (Builder $perfil) => $coincidencias($perfil, ['direccion', 'sector', 'canton']));
        });
    }

    public function perfilComercial(): HasOne
    {
        return $this->hasOne(PerfilComercial::class);
    }

    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'categoria_establecimiento')->orderBy('nombre');
    }
}
