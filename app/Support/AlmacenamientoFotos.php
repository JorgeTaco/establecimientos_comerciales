<?php

namespace App\Support;

use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AlmacenamientoFotos
{
    /**
     * Guarda una fotografía en Supabase Storage si está configurado, o en el disco público local.
     */
    public function guardar(UploadedFile $archivo): ?string
    {
        $urlBase = rtrim((string) config('services.supabase.url'), '/');
        $clave = (string) config('services.supabase.service_key');
        $bucket = trim((string) config('services.supabase.bucket', 'fotos'), '/');

        if ($urlBase !== '' && $clave !== '' && $bucket !== '') {
            return $this->subirASupabase($archivo, $urlBase, $clave, $bucket);
        }

        $ruta = $archivo->store('fotos', 'public');

        return $ruta === false ? null : url('storage/'.$ruta);
    }

    public static function urlVisible(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $partes = parse_url($url);
        $ruta = $partes['path'] ?? '';
        if (in_array(strtolower($partes['host'] ?? ''), ['localhost', '127.0.0.1', '[::1]'], true)
            && preg_match('~^/storage/(fotos/[a-zA-Z0-9]+\.(?:jpe?g|png|webp))$~i', $ruta, $archivo)
            && Storage::disk('public')->exists($archivo[1])) {
            return url($ruta);
        }

        return $url;
    }

    private function subirASupabase(UploadedFile $archivo, string $urlBase, string $clave, string $bucket): ?string
    {
        $extension = strtolower($archivo->extension() ?: $archivo->getClientOriginalExtension() ?: 'jpg');
        $rutaObjeto = 'productos/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;
        $contenido = $archivo->getContent();
        $mime = $archivo->getMimeType() ?: 'application/octet-stream';

        $respuesta = $this->enviarObjeto($urlBase, $clave, $bucket, $rutaObjeto, $contenido, $mime);

        if ($respuesta->status() === 404 || ($respuesta->status() === 400 && str_contains($respuesta->body(), 'Bucket not found'))) {
            $this->asegurarBucketPublico($urlBase, $clave, $bucket);
            $respuesta = $this->enviarObjeto($urlBase, $clave, $bucket, $rutaObjeto, $contenido, $mime);
        }

        if (! $respuesta->successful()) {
            return null;
        }

        return "{$urlBase}/storage/v1/object/public/{$bucket}/{$rutaObjeto}";
    }

    private function enviarObjeto(
        string $urlBase,
        string $clave,
        string $bucket,
        string $rutaObjeto,
        string $contenido,
        string $mime
    ): Response {
        return Http::timeout(20)
            ->withHeaders([
                'apikey' => $clave,
                'Authorization' => "Bearer {$clave}",
                'x-upsert' => 'true',
            ])
            ->withBody($contenido, $mime)
            ->post("{$urlBase}/storage/v1/object/{$bucket}/{$rutaObjeto}");
    }

    private function asegurarBucketPublico(string $urlBase, string $clave, string $bucket): void
    {
        Http::timeout(10)
            ->withHeaders([
                'apikey' => $clave,
                'Authorization' => "Bearer {$clave}",
            ])
            ->post("{$urlBase}/storage/v1/bucket", [
                'id' => $bucket,
                'name' => $bucket,
                'public' => true,
            ]);
    }
}
