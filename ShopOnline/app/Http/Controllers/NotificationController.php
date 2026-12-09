<?php
// Điều phối trang thông báo trung tâm và thao tác đánh dấu đã đọc.

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $userId = $user !== null ? (int) $user->getKey() : null;
        $category = (string) $request->query('category', NotificationService::CATEGORY_ALL);
        if (! array_key_exists($category, NotificationService::categoryTabs())) {
            $category = NotificationService::CATEGORY_ALL;
        }

        return view('notifications.index', [
            'notifications' => $this->notificationService->paginateForUser($userId, $category, 20),
            'unreadCount' => $this->notificationService->unreadCount($userId),
            'activeCategory' => $category,
            'categoryTabs' => NotificationService::categoryTabs(),
        ]);
    }

    public function open(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $userId = $user !== null ? (int) $user->getKey() : null;
        $notification = $this->notificationService->findVisibleForUser($userId, $id);
        abort_if($notification === null, 404);

        if ($userId !== null) {
            $this->notificationService->markOneRead($userId, $id);
        }

        $target = (string) ($notification->DuongDanDich ?? '');
        if ($target !== '' && str_starts_with($target, '/') && ! str_starts_with($target, '//')) {
            return redirect($target);
        }

        return redirect()->route('notifications.index');
    }

    public function markOneRead(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $userId = (int) $user->getKey();
        $marked = $this->notificationService->markOneRead($userId, $id);
        abort_if(! $marked, 404);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $this->notificationService->unreadCount($userId),
            ]);
        }

        return back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $userId = (int) $user->getKey();
        $this->notificationService->markAllRead($userId);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
}
