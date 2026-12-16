<?php

use App\Http\Controllers\StudioPostController;
use App\Http\Controllers\UploadController;
use App\Http\Middleware\StudioToken;
use Illuminate\Support\Facades\Route;

// The local studio sends finished videos here.
Route::middleware([StudioToken::class, 'throttle:600,1'])->prefix('studio')->group(function () {
    Route::post('/upload', [UploadController::class, 'start']);
    Route::post('/upload/{video}/chunk', [UploadController::class, 'chunk']);
    Route::post('/upload/{video}/finish', [UploadController::class, 'finish']);
    Route::get('/channels', [StudioPostController::class, 'channels']);
    Route::post('/posts', [StudioPostController::class, 'content']);
    Route::post('/videos/{video}/posts', [StudioPostController::class, 'video']);
    Route::post('/videos/{video}/thumbnail', [StudioPostController::class, 'thumbnail']);
});
