<?php

namespace App\Http\Controllers\Api;

use App\Support\AlmacenamientoFotos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FotoController
{
    public function __construct(private readonly AlmacenamientoFotos $almacenamiento)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=4096,max_height=4096'],
        ]);
        $fotoUrl = $this->almacenamiento->guardar($datos['foto']);
        abort_if($fotoUrl === null, 503, 'No se pudo guardar la foto.');

        return response()->json(['foto_url' => $fotoUrl], 201);
    }
}
