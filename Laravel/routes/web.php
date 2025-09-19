<?php

use Illuminate\Support\Facades\Route;

// Redirect root path to admin dashboard
Route::get('/', function () {
    return redirect('/admin');
});
