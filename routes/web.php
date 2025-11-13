<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


use App\Http\Controllers\MapController;

Route::get('/map', [MapController::class, 'index']);
Route::get('/map3', [MapController::class, 'map_3']);
Route::get('/map1', [MapController::class, 'map_1']);
Route::get('/map4', [MapController::class, 'map_4']);
Route::get('/map5', [MapController::class, 'map_5']);
Route::get('/last-map', [MapController::class, 'mapTerakhir']);

