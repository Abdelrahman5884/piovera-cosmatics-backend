<?php

use Illuminate\Support\Facades\Route;

Route::get('/', static fn () => response()->json([
    'success' => true,
    'service' => 'piovera-cosmatics-api',
    'version' => '1.0.0',
    'health' => '/api/v1/health',
]));
