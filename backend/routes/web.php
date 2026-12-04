<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/{any?}', function () {
    $spaIndex = public_path('index.html');
    if (File::exists($spaIndex)) {
        return response()->file($spaIndex, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    return view('welcome');
})->where('any', '^(?!api(?:/|$)|sanctum(?:/|$)|up(?:/|$)).*');
