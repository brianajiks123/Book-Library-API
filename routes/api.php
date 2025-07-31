<?php


use App\Http\Controllers\{
    CategoryController,
    BookController,
};
use Illuminate\Support\Facades\Route;

Route::apiResource('categories', CategoryController::class);
Route::apiResource('books', BookController::class);
Route::get('categories-list', fn() => App\Models\Category::all());
