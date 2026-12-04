<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientEquipmentServicesController;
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
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/inactive', [ClientController::class, 'index'])->name('clients.inactive');
    Route::get('/clients/equipment-services', [ClientEquipmentServicesController::class, 'index'])
        ->name('clients.equipment-services.index');
    Route::get('/clients/{client}/equipment-services', [ClientEquipmentServicesController::class, 'show'])
        ->name('clients.equipment-services.show');
    Route::post('/clients/{client}/subscriptions', [ClientEquipmentServicesController::class, 'storeSubscription'])
        ->name('clients.subscriptions.store');
    Route::post('/clients/{client}/equipment', [ClientEquipmentServicesController::class, 'storeEquipment'])
        ->name('clients.equipment.store');
    Route::post('/clients/{client}/equipment/{equipment}/photos', [
        ClientEquipmentServicesController::class,
        'updateEquipmentPhotos',
    ])->name('clients.equipment.photos.update');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::patch('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::patch('/clients/{client}/status', [ClientController::class, 'updateStatus'])->name('clients.status.update');
});

require __DIR__.'/settings.php';
