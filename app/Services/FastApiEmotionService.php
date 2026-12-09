<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class FastApiEmotionService
{
    protected function client(): PendingRequest
    {
        $baseUrl = rtrim((string) config('services.fastapi.url', 'http://127.0.0.1:8001'), '/');
        $apiKey = (string) config('services.fastapi.api_key', '');
        $timeout = (int) config('services.fastapi.timeout', 30);

        return Http::baseUrl($baseUrl)
            ->timeout($timeout)
            ->acceptJson()
            ->withHeaders([
                'X-API-Key' => $apiKey,
            ]);
    }

    public function health(): array
    {
        $response = $this->client()->timeout(8)->get('/api/v1/health');
        $response->throw();

        return $response->json();
    }

    public function predictUpload(
        UploadedFile $file,
        bool $useTta = true,
        bool $includeGradcam = true,
        bool $requireFace = false
    ): array {
        $response = $this->client()
            ->attach(
                'file',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName() ?: 'face.jpg',
                ['Content-Type' => $file->getMimeType() ?: 'image/jpeg']
            )
            ->post('/api/v1/predict', [
                'use_tta' => $useTta ? 'true' : 'false',
                'include_gradcam' => $includeGradcam ? 'true' : 'false',
                'require_face' => $requireFace ? 'true' : 'false',
            ]);

        if ($response->failed()) {
            $detail = $response->json('detail') ?? $response->body();
            throw new \RuntimeException(is_string($detail) ? $detail : json_encode($detail));
        }

        return $response->json();
    }

    public function predictBase64(
        string $imageBase64,
        bool $requireFace = true,
        bool $useTta = false,
        bool $includeGradcam = false
    ): array {
        $response = $this->client()->post('/api/v1/predict-base64', [
            'image_base64' => $imageBase64,
            'require_face' => $requireFace,
            'use_tta' => $useTta,
            'include_gradcam' => $includeGradcam,
        ]);

        if ($response->failed()) {
            $detail = $response->json('detail') ?? $response->body();
            throw new \RuntimeException(is_string($detail) ? $detail : json_encode($detail));
        }

        return $response->json();
    }
}
