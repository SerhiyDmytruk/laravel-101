<?php

use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/stock-demo', function () {
    return response()->json(['sku' => 'DEMO-001', 'qty' => 10, 'time' => now()]);
});
