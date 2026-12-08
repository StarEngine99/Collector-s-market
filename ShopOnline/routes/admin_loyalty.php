<?php
// Route quản trị điểm thưởng và hạng thành viên.

use App\Http\Controllers\Admin\LoyaltyController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:loyalty.manage'])
    ->group(function (): void {
        Route::get('/hang-thanh-vien', [LoyaltyController::class, 'index'])->name('loyalty.index');
        Route::put('/hang-thanh-vien', [LoyaltyController::class, 'updateTiers'])->name('loyalty.tiers.update');
    });
