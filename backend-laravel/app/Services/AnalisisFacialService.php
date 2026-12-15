<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class AnalisisFacialService
{
    public function analizar(string $imagePath): array
    {
        $disk = Storage::disk(config('filesystems.default'));
        $stream = $disk->readStream($imagePath);

        if ($stream === false) {
            throw new \RuntimeException('No se pudo leer la imagen facial almacenada.');
        }

        try {
            $response = $this->client()
                ->attach('image', $stream, basename($imagePath))
                ->post('/v1/facial-analysis');
        } finally {
            fclose($stream);
        }

        $response->throw();
        return $response->json();
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.ia2.url'))
            ->acceptJson()
            ->timeout((int) config('services.ia2.timeout', 30))
            ->connectTimeout(5);
    }
}