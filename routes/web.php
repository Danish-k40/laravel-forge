<?php

use Illuminate\Support\Facades\Route;

// API-only backend. The React frontend is a separate project (../frontend).
Route::get('/', fn () => response()->json([
    'app' => config('app.name'),
    'api' => url('/api/products'),
]));
