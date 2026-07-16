<?php

use Illuminate\Support\Facades\Route;

Route::get('/{any}', function () {
    $index = public_path('app/index.html');

    abort_unless(file_exists($index), 404, 'Frontend not built. Run ./build.sh first.');

    return response()->file($index);
})->where('any', '.*');
