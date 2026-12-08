<?php

namespace App\View\Composers;

use App\Services\CategoryMenuService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

/**
 * Chia sẻ danh sách danh mục công khai cho partial header.
 */
class HeaderComposer
{
    public function __construct(
        private readonly CategoryMenuService $categoryMenuService
    ) {
    }

    /**
     * Gắn biến $menuCategories vào view header.
     */
    public function compose(View $view): void
    {
        try {
            $menuCategories = $this->categoryMenuService->getActiveMenuTree();
        } catch (Throwable) {
            // Tránh làm hỏng trang tĩnh nếu DB chưa sẵn sàng hoặc đang chạy kiểm thử giao diện.
            $menuCategories = new Collection();
        }

        $wishlistAlerts = new Collection();
        $wishlistUnreadCount = 0;
        if (Auth::check() && Schema::hasTable('wishlist_alerts')) {
            $userId = (int) Auth::id();
            $wishlistUnreadCount = DB::table('wishlist_alerts')
                ->where('MaNguoiDung', $userId)
                ->whereNull('DaDocLuc')
                ->count();
            $wishlistAlerts = DB::table('wishlist_alerts')
                ->where('MaNguoiDung', $userId)
                ->orderByDesc('MaThongBao')
                ->limit(5)
                ->get(['MaThongBao', 'MaSanPham', 'NoiDung', 'DaDocLuc', 'NgayTao']);
        }

        $view->with([
            'menuCategories' => $menuCategories,
            'wishlistAlerts' => $wishlistAlerts,
            'wishlistUnreadCount' => $wishlistUnreadCount,
        ]);
    }
}
