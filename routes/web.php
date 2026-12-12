<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): JsonResponse {
    return response()->json([
        'success' => true,
        'name' => config('app.name'),
        'status' => 'ok',
        'documentation' => url('/api/documentation'),
        'health' => url('/up'),
    ]);
});
