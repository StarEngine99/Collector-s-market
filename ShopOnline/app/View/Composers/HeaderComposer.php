<?php
// Chuẩn bị dữ liệu dùng chung cho phần đầu trang.

namespace App\View\Composers;

use App\Services\CategoryMenuService;
use App\Services\NotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

/**
 * Chia sẻ danh sách danh mục công khai và thông báo cho partial header.
 */
class HeaderComposer
{
    public function __construct(
        private readonly CategoryMenuService $categoryMenuService,
        private readonly ?NotificationService $notificationService = null
    ) {
    }

    /**
     * Gắn biến $menuCategories và danh sách thông báo vào view header.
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

        $notifications = new Collection();
        $notificationUnreadCount = 0;
        try {
            $service = $this->notificationService ?? app(NotificationService::class);
            $userId = Auth::check() ? (int) Auth::id() : null;
            $notifications = $service->latestForUser($userId, null, 15);
            $notificationUnreadCount = $service->unreadCount($userId);
        } catch (Throwable) {
            $notifications = new Collection();
            $notificationUnreadCount = 0;
        }

        $view->with([
            'menuCategories' => $menuCategories,
            'wishlistAlerts' => $wishlistAlerts,
            'wishlistUnreadCount' => $wishlistUnreadCount,
            'headerNotifications' => $notifications,
            'headerNotificationUnreadCount' => $notificationUnreadCount,
            'notificationCategoryTabs' => NotificationService::categoryTabs(),
        ]);
    }
}
