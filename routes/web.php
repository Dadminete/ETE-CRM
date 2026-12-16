<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\ClientEquipmentServicesController;
use App\Http\Controllers\ClientProfileController;
use App\Http\Controllers\ClientSubscriptionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FirstUserSetupController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\ServiceCatalogController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\ServicePlanController;
use App\Http\Controllers\StationeryController;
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
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('/security/roles', [RoleManagementController::class, 'index'])->name('security.roles.index');
    Route::post('/security/roles', [RoleManagementController::class, 'store'])->name('security.roles.store');
    Route::patch('/security/roles/{role}', [RoleManagementController::class, 'update'])
        ->name('security.roles.update');
    Route::patch('/security/roles/{role}/status', [RoleManagementController::class, 'updateStatus'])
        ->name('security.roles.status.update');
    Route::get('/security/permissions', [RoleManagementController::class, 'permissions'])
        ->name('security.permissions.index');
    Route::patch('/security/permissions/{permission}/status', [
        RoleManagementController::class,
        'updatePermissionStatus',
    ])->name('security.permissions.status.update');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.roles.update');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/inactive', [ClientController::class, 'index'])->name('clients.inactive');
    Route::get('/clients/dashboard', ClientDashboardController::class)->name('clients.dashboard');
    Route::get('/clients/subscriptions', [ClientSubscriptionController::class, 'index'])
        ->name('clients.subscriptions.index');
    Route::get('/clients/equipment-services', [ClientEquipmentServicesController::class, 'index'])
        ->name('clients.equipment-services.index');
    Route::get('/clients/{client}', [ClientProfileController::class, 'show'])->name('clients.show');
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

    Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
    Route::post('/accounting/financial-accounts', [AccountingController::class, 'storeFinancialAccount'])
        ->name('accounting.financial-accounts.store');
    Route::patch('/accounting/financial-accounts/{financialAccount}', [AccountingController::class, 'updateFinancialAccount'])
        ->name('accounting.financial-accounts.update');
    Route::delete('/accounting/financial-accounts/{financialAccount}', [AccountingController::class, 'destroyFinancialAccount'])
        ->name('accounting.financial-accounts.destroy');
    Route::post('/accounting/transfers', [AccountingController::class, 'storeTransfer'])
        ->name('accounting.transfers.store');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::post('/invoices/payments', [InvoiceController::class, 'storePayment'])->name('invoices.payments.store');

    Route::get('/stationery', [StationeryController::class, 'index'])->name('stationery.index');
    Route::post('/stationery/products', [StationeryController::class, 'storeProduct'])->name('stationery.products.store');
    Route::post('/stationery/sales', [StationeryController::class, 'storeSale'])->name('stationery.sales.store');

    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::post('/expenses/incomes', [ExpenseController::class, 'storeIncome'])->name('expenses.incomes.store');
    Route::patch('/expenses/incomes/{income}', [ExpenseController::class, 'updateIncome'])->name('expenses.incomes.update');
    Route::delete('/expenses/incomes/{income}', [ExpenseController::class, 'destroyIncome'])->name('expenses.incomes.destroy');
    Route::post('/expenses/categories', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');
    Route::patch('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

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
