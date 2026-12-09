<?php
// Route cửa hàng công khai: trang chủ, tìm kiếm, sản phẩm và nội dung.

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\ProductReviewReactionController;
use App\Http\Controllers\ProductSearchController;
use App\Http\Controllers\StaticPageController;
use App\Http\Controllers\TierController;
use App\Http\Controllers\UserAvatarController;
use App\Http\Controllers\WishController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront Routes (TV2)
|--------------------------------------------------------------------------
| Nhúng file này vào routes/web.php bằng: require __DIR__.'/storefront.php';
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/thong-bao', [NotificationController::class, 'index'])->name('notifications.index');
Route::get('/thong-bao/{id}', [NotificationController::class, 'open'])
    ->whereNumber('id')
    ->name('notifications.open');
Route::middleware('auth')->group(function (): void {
    Route::patch('/thong-bao/{id}/doc', [NotificationController::class, 'markOneRead'])
        ->whereNumber('id')
        ->name('notifications.read-one');
    Route::patch('/thong-bao/doc-tat-ca', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
});
Route::get('/su-kien', [EventController::class, 'index'])->name('events.index');
Route::get('/su-kien/{slug}', [EventController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('events.show');
Route::get('/hang-thanh-vien', [TierController::class, 'index'])->name('loyalty.tiers');
Route::get('/wish/ti-le', [WishController::class, 'terms'])->name('wish.terms');
Route::middleware(['auth', 'throttle:10,1'])
    ->prefix('wish')
    ->name('wish.')
    ->group(function (): void {
        Route::get('/', [WishController::class, 'index'])->name('index');
        Route::post('/doi-diem', [WishController::class, 'exchange'])->name('exchange');
        Route::post('/quay', [WishController::class, 'draw'])->name('draw');
    });
Route::get('/san-pham', [ProductSearchController::class, 'index'])->name('products.all');
Route::get('/phieu-giam-gia', [\App\Http\Controllers\CouponStorefrontController::class, 'index'])->name('coupons.index');
Route::post('/phieu-giam-gia/luu/{id}', [\App\Http\Controllers\CouponStorefrontController::class, 'claim'])
    ->whereNumber('id')
    ->name('coupons.claim');
Route::get('/danh-muc/{slug}', [CategoryController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('categories.show');
Route::get('/san-pham/{slug}', [ProductController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('products.show');
Route::get('/product-images/{id}', [ProductImageController::class, 'show'])
    ->whereNumber('id')
    ->name('product-images.show');
Route::get('/anh-dai-dien/{userId}', [UserAvatarController::class, 'show'])
    ->whereNumber('userId')
    ->name('user-avatars.show');
Route::get('/tim-kiem', [ProductSearchController::class, 'index'])
    ->name('products.search');
Route::post('/tim-kiem-bang-anh', [\App\Http\Controllers\ImageSearchController::class, 'search'])
    ->name('products.image-search');
Route::post('/san-pham/{id}/yeu-thich', [\App\Http\Controllers\WishlistController::class, 'toggle'])
    ->whereNumber('id')
    ->name('products.favorite');
Route::put('/san-pham/{id}/thong-bao-yeu-thich', [\App\Http\Controllers\WishlistController::class, 'updateSettings'])
    ->middleware('auth')
    ->whereNumber('id')
    ->name('products.favorite.settings');
Route::post('/san-pham/{id}/danh-gia', [\App\Http\Controllers\ProductReviewController::class, 'store'])
    ->whereNumber('id')
    ->name('products.reviews.store');
Route::post('/san-pham/{id}/danh-gia/{reviewId}/reaction', [ProductReviewReactionController::class, 'store'])
    ->middleware('auth')
    ->whereNumber('id')
    ->whereNumber('reviewId')
    ->name('products.reviews.reaction');

Route::get('/gioi-thieu', [StaticPageController::class, 'about'])->name('pages.about');
Route::get('/chinh-sach-doi-tra', [StaticPageController::class, 'returnPolicy'])->name('pages.policy.return');
Route::get('/chinh-sach-van-chuyen', [StaticPageController::class, 'shippingPolicy'])->name('pages.policy.shipping');
Route::get('/chinh-sach-bao-mat', [StaticPageController::class, 'privacyPolicy'])->name('pages.policy.privacy');
Route::get('/lien-he', [StaticPageController::class, 'contact'])->name('pages.contact');
Route::post('/lien-he', [StaticPageController::class, 'submitContact'])->name('pages.contact.submit');
