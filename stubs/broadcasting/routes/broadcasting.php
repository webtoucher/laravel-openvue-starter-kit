<?php

use App\Http\Controllers\Broadcasting\AuthController;
use App\Http\Controllers\Broadcasting\IdentityController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/broadcasting/identity', IdentityController::class)->name('broadcasting.identity');

Route::post('/broadcasting/auth', AuthController::class)->name('broadcasting.auth');

Route::get('/broadcasting', function () {
    return Inertia::render('broadcasting/Index');
})->middleware(['auth', 'verified'])->name('broadcasting.index');
