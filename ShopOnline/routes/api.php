<?php

use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/products', [ProductController::class, 'index'])
    ->name('api.v1.products.index');
