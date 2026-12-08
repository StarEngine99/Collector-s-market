<?php
// Route quản trị Cầu Nguyện Gacha.

use App\Http\Controllers\Admin\WishController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:wishes.manage'])
    ->group(function (): void {
        Route::get('/wish', [WishController::class, 'index'])->name('wishes.index');
        Route::put('/wish/settings', [WishController::class, 'updateSettings'])->name('wishes.settings.update');
        Route::post('/wish/items', [WishController::class, 'storeItem'])->name('wishes.items.store');
        Route::put('/wish/items/{id}', [WishController::class, 'updateItem'])
            ->whereNumber('id')
            ->name('wishes.items.update');
        Route::delete('/wish/items/{id}', [WishController::class, 'removeItem'])
            ->whereNumber('id')
            ->name('wishes.items.destroy');
        Route::put('/wish/claims/{id}', [WishController::class, 'updateClaim'])
            ->whereNumber('id')
            ->name('wishes.claims.update');
    });
