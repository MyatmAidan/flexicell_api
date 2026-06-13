<?php

use App\Helpers\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return ApiResponse::success([
        'name' => config('app.name'),
        'api' => url('/api/health'),
        'documentation' => url('/api/documentation'),
    ], 'Flexicell API — JSON backend only. Use /api/* endpoints.');
});
