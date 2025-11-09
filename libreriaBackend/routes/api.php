<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Catalog\Http\Controllers\CatalogController;

Route::get('ping', fn()=>['pong'=>true]);

Route::get('products', [CatalogController::class, 'products']);
Route::get('products/{id}', [CatalogController::class, 'product']);
Route::get('categories', [CatalogController::class, 'categories']);
