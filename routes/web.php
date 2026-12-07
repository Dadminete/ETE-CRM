<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientEquipmentServicesController;
use App\Http\Controllers\FirstUserSetupController;
use App\Http\Controllers\ServiceCatalogController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\ServicePlanController;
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

    Route::get('/services', [ServiceCatalogController::class, 'index'])->name('services.index');
    Route::post('/services', [ServiceCatalogController::class, 'store'])->name('services.store');
    Route::patch('/services/{service}', [ServiceCatalogController::class, 'update'])->name('services.update');
    Route::patch('/services/{service}/status', [ServiceCatalogController::class, 'toggleStatus'])
        ->name('services.status.update');

    Route::get('/services/categories', [ServiceCategoryController::class, 'index'])
        ->name('services.categories.index');
    Route::post('/services/categories', [ServiceCategoryController::class, 'store'])
        ->name('services.categories.store');
    Route::patch('/services/categories/{category}', [ServiceCategoryController::class, 'update'])
        ->name('services.categories.update');
    Route::patch('/services/categories/{category}/status', [ServiceCategoryController::class, 'toggleStatus'])
        ->name('services.categories.status.update');

    Route::get('/services/plans', [ServicePlanController::class, 'index'])->name('services.plans.index');
    Route::post('/services/plans', [ServicePlanController::class, 'store'])->name('services.plans.store');
    Route::patch('/services/plans/{plan}', [ServicePlanController::class, 'update'])->name('services.plans.update');
    Route::patch('/services/plans/{plan}/status', [ServicePlanController::class, 'toggleStatus'])
        ->name('services.plans.status.update');
});

require __DIR__.'/settings.php';
