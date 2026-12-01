<?php

use App\Http\LabControllers\LabController;
use App\Http\LabControllers\LabRequestController;
use App\Http\LabControllers\LabInventoryController;
use App\Http\LabControllers\LabInventoryTransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'can:staff', 'throttle:api'])->prefix('laboratory')->name('lab.')->group(function () {
    // Results
    Route::post('/results/{id}', [LabController::class, 'storeResult'])->name('results.store');
    Route::patch('/results/{id}/release', [LabController::class, 'releaseResult'])->name('results.release');

    // Requests
    Route::get('/requests', [LabRequestController::class, 'index'])->name('requests.index');
    Route::post('/requests', [LabRequestController::class, 'store'])->name('requests.store');
    Route::patch('/requests/{id}/status', [LabRequestController::class, 'updateStatus'])->name('requests.status'); // Restored from your local version

    // Inventory Items
    Route::get('/inventory-stats', [LabInventoryController::class, 'stats'])->name('inventory.stats');
    Route::apiResource('inventory-items', LabInventoryController::class, ['names' => 'inventory']);

    // Inventory Transactions
    Route::get('/inventory-transactions/items', [LabInventoryTransactionController::class, 'items'])->name('inventory.transactions.items');
    Route::get('/inventory-transactions', [LabInventoryTransactionController::class, 'index'])->name('inventory.transactions.index');
    Route::post('/inventory-transactions', [LabInventoryTransactionController::class, 'store'])->name('inventory.transactions.store');
    // Correcting a recorded movement is an administrative override, so it is
    // limited to admins even though the rest of the group is open to staff.
    Route::get('/inventory-transactions/{inventoryTransaction}', [LabInventoryTransactionController::class, 'show'])
        ->name('inventory.transactions.show');
    Route::patch('/inventory-transactions/{inventoryTransaction}/override', [LabInventoryTransactionController::class, 'override'])
        ->middleware('can:admin')
        ->name('inventory.transactions.override');

});