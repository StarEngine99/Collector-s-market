<?php
// File tổng, nạp các file định tuyến website theo từng phân hệ.

use App\Http\Controllers\FlappyGameController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/storefront.php';
require __DIR__ . '/admin_products.php';
require __DIR__ . '/admin_content.php';
require __DIR__ . '/admin_reports.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/admin_promotions.php';
require __DIR__ . '/cart_checkout.php';
require __DIR__ . '/admin_orders.php';
require __DIR__ . '/account.php';
require __DIR__ . '/admin_customers.php';
require __DIR__ . '/admin_loyalty.php';
require __DIR__ . '/admin_raffles.php';

Route::middleware(['auth', 'throttle:180,1'])
    ->prefix('mini-game/flappy')
    ->name('mini-game.flappy.')
    ->group(function (): void {
        Route::get('/status', [FlappyGameController::class, 'status'])->name('status');
        Route::post('/start', [FlappyGameController::class, 'start'])->name('start');
        Route::post('/pass', [FlappyGameController::class, 'passGate'])->name('pass');
        Route::post('/finish', [FlappyGameController::class, 'finish'])->name('finish');
    });
