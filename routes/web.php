<?php

use App\Http\Controllers\FirstUserSetupController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $isLocalRequest = in_array($request->ip(), ['127.0.0.1', '::1'], true);

    return User::query()->doesntExist() && $isLocalRequest
        ? to_route('setup.create')
        : to_route('login');
})->name('home');

Route::middleware('throttle:5,1')->group(function () {
    Route::get('/setup', [FirstUserSetupController::class, 'create'])->name('setup.create');
    Route::post('/setup', [FirstUserSetupController::class, 'store'])->name('setup.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
});

require __DIR__.'/settings.php';
