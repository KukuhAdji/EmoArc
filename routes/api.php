<?php

use App\Http\Controllers\EmotionDetectionController;
use Illuminate\Support\Facades\Route;

Route::prefix('emotion')->group(function () {
    Route::get('/health', [EmotionDetectionController::class, 'health'])->name('api.emotion.health');
    Route::post('/predict', [EmotionDetectionController::class, 'predictUpload'])->name('api.emotion.predict');
    Route::post('/predict-frame', [EmotionDetectionController::class, 'predictFrame'])->name('api.emotion.predict-frame');
});
