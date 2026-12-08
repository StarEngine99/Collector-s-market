<?php
// Route quản trị raffle miễn phí.

use App\Http\Controllers\Admin\RaffleController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:raffles.manage'])
    ->group(function (): void {
        Route::get('/raffle', [RaffleController::class, 'index'])->name('raffles.index');
        Route::post('/raffle', [RaffleController::class, 'store'])->name('raffles.store');
        Route::post('/raffle/{id}/rut-tham', [RaffleController::class, 'draw'])
            ->whereNumber('id')
            ->name('raffles.draw');
    });
