<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/examples', function () {
    return Inertia::render('examples/Index');
})->middleware(['auth', 'verified'])->name('examples.index');
