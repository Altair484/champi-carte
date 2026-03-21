<?php

use App\Http\Controllers\GeoFileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MapGenerationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/fichiers', [GeoFileController::class, 'index'])->name('geo-files.index');
Route::post('/fichiers', [GeoFileController::class, 'store'])->name('geo-files.store');
Route::delete('/fichiers/{geoFile}', [GeoFileController::class, 'destroy'])->name('geo-files.destroy');

Route::get('/cartes', [MapGenerationController::class, 'index'])->name('maps.index');
Route::post('/cartes/generer', [MapGenerationController::class, 'store'])->name('maps.store');
Route::get('/cartes/{mapGeneration}', [MapGenerationController::class, 'show'])->name('maps.show');
Route::get('/cartes/{mapGeneration}/status', [MapGenerationController::class, 'status'])->name('maps.status');
Route::get('/cartes/{mapGeneration}/meteo/{location}', [MapGenerationController::class, 'weather'])->name('maps.weather');
