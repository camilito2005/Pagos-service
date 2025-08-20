<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PagosController;

Route::get('/', function () {
    return view('welcome');
});
Route::post('/test-route', function () {
    return 'Ruta web funciona';
});

Route::get('/hola', function () {
    return 'Hola mundo desde Laravel';
});


