<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

if (file_exists(__DIR__ . '/examples.php')) {
    require __DIR__ . '/examples.php';
}

if (file_exists(__DIR__ . '/broadcasting.php')) {
    require __DIR__ . '/broadcasting.php';
}

require __DIR__ . '/settings.php';
