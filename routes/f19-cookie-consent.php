<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// Web middleware (including CSRF) is inherited from routes/web.php.
// Refresh the session token after a 419 without bypassing CSRF protection.
Route::get('/cookie-preferences', function () {
    return response()->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, private');
})->middleware('throttle:30,1')->name('f19.cookie.preferences.token');

Route::post('/cookie-preferences', function (Request $request) {
    $data = $request->validate([
        'version' => 'required|string|max:128',
        'analytics' => 'required|boolean',
        'previous' => 'nullable|uuid',
    ]);
    $version = (string) config('f19-cookies.version');
    if ($data['version'] !== $version) {
        return response()->json(['message' => 'Preferenze aggiornate. Ricarica la pagina.'], 409);
    }
    $analytics = (bool) config('f19-cookies.analytics_enabled', false) && (bool) $data['analytics'];
    $receipt = (string) Str::uuid();
    $record = [
        'receipt' => $receipt,
        'previous' => $data['previous'] ?? null,
        'version' => $version,
        'analytics' => $analytics,
        'date' => now()->toIso8601String(),
    ];
    // Dedicated rotating log: no customer ID, session ID, IP or product data.
    Log::build([
        'driver' => 'daily',
        'path' => storage_path('logs/f19-cookie-consent.log'),
        'level' => 'info',
        'days' => (int) config('f19-cookies.receipt_days', 365),
        'permission' => 0640,
    ])->info('cookie_preferences', $record);

    return response()->json([
        'receipt' => $receipt,
        'version' => $version,
        'analytics' => $analytics,
        'expires' => now()->addDays((int) config('f19-cookies.days', 185))->getTimestamp() * 1000,
    ])->header('Cache-Control', 'no-store');
})->middleware('throttle:30,1')->name('f19.cookie.preferences');
