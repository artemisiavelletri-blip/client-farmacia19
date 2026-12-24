<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\F19AssistantController;
use App\Http\Middleware\EnsureF19AssistantTester;
Route::middleware(EnsureF19AssistantTester::class)->prefix('assistente-f19')->name('f19.assistant.')->group(function () {
    Route::get('/status',[F19AssistantController::class,'status'])->middleware('throttle:60,1')->name('status');
    Route::post('/message',[F19AssistantController::class,'message'])->middleware('throttle:20,1')->name('message');
});
