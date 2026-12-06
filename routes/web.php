<?php

use App\Http\Controllers\EmotionDetectionController;
use Illuminate\Support\Facades\Route;

// Public Access Routes (No Authentication / Login Required)
Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::get('/scan', [EmotionDetectionController::class, 'index'])->name('scan');
