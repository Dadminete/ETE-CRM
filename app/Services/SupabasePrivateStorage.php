<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SupabasePrivateStorage
{
    public function upload(UploadedFile $file, string $directory): string
    {
        $mimeType = $file->getMimeType();
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new RuntimeException('El tipo de imagen no está permitido.'),
        };
        $path = trim($directory, '/').'/'.Str::uuid().'.'.$extension;
        $realPath = $file->getRealPath();

        if (! is_string($realPath)) {
            throw new RuntimeException('No se pudo leer el archivo de imagen.');
        }

        $contents = file_get_contents($realPath);

        if (! is_string($contents)) {
            throw new RuntimeException('No se pudo leer el archivo de imagen.');
        }

        $this->request()
            ->withBody($contents, $mimeType)
            ->post($this->objectUrl($path))
            ->throw();

        return $path;
    }

    public function temporaryUrl(string $path): string
    {
        $response = $this->request()
            ->post($this->signedObjectUrl($path), [
                'expiresIn' => 900,
            ])
            ->throw();
        $signedUrl = $response->json('signedURL');

        if (! is_string($signedUrl) || $signedUrl === '') {
            throw new RuntimeException('Supabase no devolvió una URL firmada para la imagen.');
        }

        if (str_starts_with($signedUrl, 'https://') || str_starts_with($signedUrl, 'http://')) {
            return $signedUrl;
        }

        $storagePath = str_starts_with($signedUrl, '/storage/v1/')
            ? $signedUrl
            : '/storage/v1/'.ltrim($signedUrl, '/');

        return $this->supabaseUrl().$storagePath;
    }

    public function delete(string $path): void
    {
        $this->request()
            ->delete($this->storageApiUrl().'/object/'.rawurlencode($this->bucket()), [
                'prefixes' => [$path],
            ])
            ->throw();
    }

    private function request(): PendingRequest
    {
        $key = config('services.supabase.service_role_key');

        if (! is_string($key) || trim($key) === '') {
            throw new RuntimeException('Configura SUPABASE_SERVICE_ROLE_KEY para habilitar las imágenes privadas.');
        }

        return Http::acceptJson()
            ->withHeaders([
                'apikey' => $key,
                'Authorization' => 'Bearer '.$key,
            ])
            ->timeout(30);
    }

    private function objectUrl(string $path): string
    {
        return $this->storageApiUrl().'/object/'.rawurlencode($this->bucket()).'/'.$this->encodePath($path);
    }

    private function signedObjectUrl(string $path): string
    {
        return $this->storageApiUrl().'/object/sign/'.rawurlencode($this->bucket()).'/'.$this->encodePath($path);
    }

    private function encodePath(string $path): string
    {
        $segments = explode('/', trim($path, '/'));

        if (in_array('', $segments, true) || in_array('.', $segments, true) || in_array('..', $segments, true)) {
            throw new RuntimeException('La ruta de la imagen no es válida.');
        }

        return implode('/', array_map(rawurlencode(...), $segments));
    }

    private function storageApiUrl(): string
    {
        return $this->supabaseUrl().'/storage/v1';
    }

    private function supabaseUrl(): string
    {
        $url = config('services.supabase.url');

        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('Configura SUPABASE_URL para habilitar las imágenes privadas.');
        }

        return rtrim($url, '/');
    }

    private function bucket(): string
    {
        $bucket = config('services.supabase.storage_bucket');

        if (! is_string($bucket) || trim($bucket) === '') {
            throw new RuntimeException('Configura SUPABASE_STORAGE_BUCKET para habilitar las imágenes privadas.');
        }

        return $bucket;
    }
}
