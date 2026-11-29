<?php

use App\Http\Controllers\AnatomyManifestController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'anatomy')->name('anatomy.index');
Route::view('/attribution', 'attribution')->name('anatomy.attribution');

Route::get('/api/anatomy/manifest', AnatomyManifestController::class)
    ->middleware('throttle:60,1')
    ->name('anatomy.manifest');
