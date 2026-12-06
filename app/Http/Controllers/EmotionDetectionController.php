<?php

namespace App\Http\Controllers;

use App\Services\FastApiEmotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class EmotionDetectionController extends Controller
{
    public function __construct(
        protected FastApiEmotionService $emotionService
    ) {}

    public function index(): View
    {
        return view('scan');
    }

    public function health(): JsonResponse
    {
        try {
            $data = $this->emotionService->health();

            return response()->json([
                'online' => true,
                'fastapi' => $data,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'online' => false,
                'message' => 'Layanan FastAPI belum aktif pada ' . config('services.fastapi.url'),
                'error' => $e->getMessage(),
            ], 503);
        }
    }

    public function predictUpload(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'max:10240'],
            'use_tta' => ['nullable', 'boolean'],
            'include_gradcam' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $this->emotionService->predictUpload(
                file: $request->file('image'),
                useTta: $request->boolean('use_tta', true),
                includeGradcam: $request->boolean('include_gradcam', true),
                requireFace: false
            );

            return response()->json($result);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi server inferensi FastAPI: ' . $e->getMessage(),
            ], 502);
        }
    }

    public function predictFrame(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'image_base64' => ['required', 'string'],
            'require_face' => ['nullable', 'boolean'],
            'use_tta' => ['nullable', 'boolean'],
            'include_gradcam' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $this->emotionService->predictBase64(
                imageBase64: $validated['image_base64'],
                requireFace: $request->boolean('require_face', true),
                useTta: $request->boolean('use_tta', false),
                includeGradcam: $request->boolean('include_gradcam', false)
            );

            return response()->json($result);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses frame pada FastAPI: ' . $e->getMessage(),
            ], 502);
        }
    }
}
