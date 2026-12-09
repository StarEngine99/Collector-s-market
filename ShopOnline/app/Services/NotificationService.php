<?php
// Quản lý thông báo trung tâm cho khách hàng: sản phẩm mới, đơn hàng, gacha, sự kiện, mã giảm giá và yêu thích.

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    public const CATEGORY_ALL = 'all';
    public const CATEGORY_PRODUCT = 'product';
    public const CATEGORY_ORDER = 'order';
    public const CATEGORY_GACHA = 'gacha';
    public const CATEGORY_EVENT = 'event';
    public const CATEGORY_COUPON = 'coupon';
    public const CATEGORY_OTHER = 'other';

    /**
     * Metadata hiển thị và gom nhóm cho từng loại thông báo.
     *
     * @return array<string, array{category: string, label: string, icon: string, badge_class: string}>
     */
    public static function typeMetaMap(): array
    {
        return [
            'new_product' => [
                'category' => self::CATEGORY_PRODUCT,
                'label' => 'Sản phẩm mới',
                'icon' => 'bi-box-seam-fill',
                'badge_class' => 'text-bg-primary',
            ],
            'order_status' => [
                'category' => self::CATEGORY_ORDER,
                'label' => 'Trạng thái đơn',
                'icon' => 'bi-truck',
                'badge_class' => 'text-bg-info',
            ],
            'gacha_item' => [
                'category' => self::CATEGORY_GACHA,
                'label' => 'Banner Gacha',
                'icon' => 'bi-stars',
                'badge_class' => 'text-bg-warning',
            ],
            'wish_claim' => [
                'category' => self::CATEGORY_ORDER,
                'label' => 'Quà Gacha',
                'icon' => 'bi-gift-fill',
                'badge_class' => 'text-bg-warning',
            ],
            'event' => [
                'category' => self::CATEGORY_EVENT,
                'label' => 'Sự kiện',
                'icon' => 'bi-calendar-event-fill',
                'badge_class' => 'text-bg-danger',
            ],
            'coupon' => [
                'category' => self::CATEGORY_COUPON,
                'label' => 'Phiếu mã giảm',
                'icon' => 'bi-ticket-perforated-fill',
                'badge_class' => 'text-bg-success',
            ],
            'wishlist_restock' => [
                'category' => self::CATEGORY_PRODUCT,
                'label' => 'Có hàng lại',
                'icon' => 'bi-bag-check-fill',
                'badge_class' => 'text-bg-primary',
            ],
            'wishlist_price_drop' => [
                'category' => self::CATEGORY_PRODUCT,
                'label' => 'Giảm giá yêu thích',
                'icon' => 'bi-heart-fill',
                'badge_class' => 'text-bg-danger',
            ],
            'loyalty' => [
                'category' => self::CATEGORY_OTHER,
                'label' => 'Hạng thành viên',
                'icon' => 'bi-award-fill',
                'badge_class' => 'text-bg-secondary',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categoryTabs(): array
    {
        return [
            self::CATEGORY_ALL => 'Tất cả',
            self::CATEGORY_PRODUCT => 'Sản phẩm',
            self::CATEGORY_ORDER => 'Đơn hàng',
            self::CATEGORY_GACHA => 'Gacha',
            self::CATEGORY_EVENT => 'Sự kiện',
            self::CATEGORY_COUPON => 'Mã giảm',
        ];
    }

    /**
     * @return array{category: string, label: string, icon: string, badge_class: string}
     */
    public static function metaForType(string $type): array
    {
        return self::typeMetaMap()[$type] ?? [
            'category' => self::CATEGORY_OTHER,
            'label' => 'Thông báo',
            'icon' => 'bi-bell-fill',
            'badge_class' => 'text-bg-secondary',
        ];
    }

    /**
     * @return list<string>
     */
    public static function typesForCategory(?string $category): array
    {
        if ($category === null || $category === '' || $category === self::CATEGORY_ALL) {
            return [];
        }

        $types = [];
        foreach (self::typeMetaMap() as $type => $meta) {
            if ($meta['category'] === $category) {
                $types[] = $type;
            }
        }

        return $types;
    }

    public function create(
        ?int $userId,
        string $type,
        string $title,
        string $message,
        ?string $targetUrl = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?Carbon $now = null,
        ?int $dedupeHours = null
    ): ?int {
        if (! Schema::hasTable('notifications')) {
            return null;
        }

        $timestamp = $now ?? Carbon::now();

        if ($dedupeHours !== null && $subjectType !== null && $subjectId !== null) {
            $query = DB::table('notifications')
                ->where('LoaiThongBao', $type)
                ->where('LoaiDoiTuong', $subjectType)
                ->where('MaDoiTuong', $subjectId)
                ->where('NgayTao', '>=', $timestamp->copy()->subHours($dedupeHours));

            if ($userId === null) {
                $query->whereNull('MaNguoiDung');
            } else {
                $query->where('MaNguoiDung', $userId);
            }

            if ($query->exists()) {
                return null;
            }
        }

        return (int) DB::table('notifications')->insertGetId([
            'MaNguoiDung' => $userId,
            'LoaiThongBao' => mb_substr($type, 0, 40),
            'TieuDe' => mb_substr(trim($title), 0, 180),
            'NoiDung' => mb_substr(trim($message), 0, 500),
            'DuongDanDich' => $targetUrl !== null ? mb_substr($targetUrl, 0, 500) : null,
            'LoaiDoiTuong' => $subjectType !== null ? mb_substr($subjectType, 0, 50) : null,
            'MaDoiTuong' => $subjectId,
            'NgayTao' => $timestamp,
        ]);
    }

    public function notifyNewProduct(int $productId, string $name, string $slug, float $price, ?Carbon $now = null): void
    {
        $this->create(
            null,
            'new_product',
            'Sản phẩm mới vừa lên kệ',
            sprintf('"%s" đã có mặt tại cửa hàng với giá %s đ.', $name, number_format($price, 0, ',', '.')),
            $this->relativeRoute('products.show', $slug, '/san-pham/' . $slug),
            'product',
            $productId,
            $now,
            24 * 365
        );
    }

    public function notifyOrderStatus(?int $userId, int $orderId, string $orderNumber, string $title, string $message, ?Carbon $now = null): void
    {
        if ($userId === null) {
            return;
        }

        $this->create(
            $userId,
            'order_status',
            $title,
            $message,
            $this->relativeRoute('account.orders.show', $orderNumber, '/tai-khoan/don-hang/' . $orderNumber),
            'order',
            $orderId,
            $now
        );
    }

    public function notifyGachaNewItem(int $productId, string $productName, bool $isNewAddition = true, ?Carbon $now = null): void
    {
        $title = $isNewAddition ? 'Banner Gacha có sản phẩm mới' : 'Banner Gacha cập nhật phần thưởng';
        $message = $isNewAddition
            ? sprintf('"%s" vừa được thêm vào pool Đặc biệt của Cầu Nguyện!', $productName)
            : sprintf('Phần thưởng "%s" đã mở lại trong pool Cầu Nguyện.', $productName);

        $this->create(
            null,
            'gacha_item',
            $title,
            $message,
            $this->relativeRoute('wish.index', [], '/wish'),
            'wish_product',
            $productId,
            $now,
            1
        );
    }

    public function notifyWishClaim(int $userId, int $claimId, string $title, string $message, ?Carbon $now = null): void
    {
        $this->create(
            $userId,
            'wish_claim',
            $title,
            $message,
            $this->relativeRoute('account.index', [], '/tai-khoan') . '#tabWishClaims',
            'wish_claim',
            $claimId,
            $now
        );
    }

    public function notifyEvent(string $title, string $message, ?string $targetUrl, string $subjectType, int $subjectId, ?Carbon $now = null): void
    {
        $this->create(
            null,
            'event',
            $title,
            $message,
            $targetUrl ?: $this->relativeRoute('events.index', [], '/su-kien'),
            $subjectType,
            $subjectId,
            $now,
            1
        );
    }

    public function notifyPublicCoupon(int $couponId, string $code, string $discountType, float $value, string $couponType = 'san_pham', ?Carbon $now = null): void
    {
        $discountText = $discountType === 'percent'
            ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '%'
            : number_format($value, 0, ',', '.') . ' đ';
        $scopeLabel = $couponType === 'van_chuyen' ? 'phí vận chuyển' : 'đơn hàng';

        $this->create(
            null,
            'coupon',
            'Phiếu mã giảm giá mới',
            sprintf('Mã %s giảm %s cho %s vừa phát hành. Lưu ngay!', $code, $discountText, $scopeLabel),
            $this->relativeRoute('coupons.index', [], '/phieu-giam-gia'),
            'coupon',
            $couponId,
            $now,
            24
        );
    }

    public function notifyPersonalCoupon(int $userId, int $couponId, string $code, string $sourceLabel, float $discountPercent, ?Carbon $now = null): void
    {
        $formatted = rtrim(rtrim(number_format($discountPercent, 2, '.', ''), '0'), '.');

        $this->create(
            $userId,
            'coupon',
            'Bạn nhận được phiếu mã giảm mới',
            sprintf('Nhận mã %s (giảm %s%%) từ %s.', $code, $formatted, $sourceLabel),
            $this->relativeRoute('coupons.index', [], '/phieu-giam-gia'),
            'coupon',
            $couponId,
            $now
        );
    }

    public function notifyTierUpgrade(int $userId, int $tierId, string $tierName, float $discountPercent, ?Carbon $now = null): void
    {
        $formatted = rtrim(rtrim(number_format($discountPercent, 2, '.', ''), '0'), '.');

        $this->create(
            $userId,
            'loyalty',
            'Thăng hạng thành viên mới',
            sprintf('Chúc mừng! Bạn đã đạt hạng %s (ưu đãi giảm %s%% mọi đơn hàng).', $tierName, $formatted),
            $this->relativeRoute('loyalty.tiers', [], '/hang-thanh-vien'),
            'tier',
            $tierId,
            $now
        );
    }

    public function notifyWishlistAlert(int $userId, int $productId, string $alertType, string $message, ?string $productSlug, ?Carbon $now = null): void
    {
        $type = $alertType === 'restock' ? 'wishlist_restock' : 'wishlist_price_drop';
        $title = $alertType === 'restock' ? 'Sản phẩm yêu thích có hàng lại' : 'Sản phẩm yêu thích đang giảm giá';
        $url = $productSlug
            ? $this->relativeRoute('products.show', $productSlug, '/san-pham/' . $productSlug)
            : $this->relativeRoute('account.index', [], '/tai-khoan');

        $this->create(
            $userId,
            $type,
            $title,
            $message,
            $url,
            'wishlist_product',
            $productId,
            $now,
            24
        );
    }

    /**
     * @return Collection<int, object>
     */
    public function latestForUser(?int $userId, ?string $category = null, int $limit = 15): Collection
    {
        if (! Schema::hasTable('notifications')) {
            return collect();
        }

        return $this->decorateRows(
            $this->visibleQuery($userId, $category)
                ->orderByDesc('n.NgayTao')
                ->orderByDesc('n.MaThongBao')
                ->limit($limit)
                ->get()
        );
    }

    public function paginateForUser(?int $userId, ?string $category = null, int $perPage = 20): LengthAwarePaginator
    {
        if (! Schema::hasTable('notifications')) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage);
        }

        $paginator = $this->visibleQuery($userId, $category)
            ->orderByDesc('n.NgayTao')
            ->orderByDesc('n.MaThongBao')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->setCollection($this->decorateRows($paginator->getCollection()));

        return $paginator;
    }

    public function unreadCount(?int $userId): int
    {
        if (! Schema::hasTable('notifications')) {
            return 0;
        }

        if ($userId === null) {
            return (int) DB::table('notifications')
                ->whereNull('MaNguoiDung')
                ->where('NgayTao', '>=', Carbon::now()->subDays(7))
                ->count();
        }

        $query = $this->visibleQuery($userId);

        if (Schema::hasTable('notification_reads')) {
            $query->whereNull('nr.DaDocLuc');
        }

        return (int) $query->count();
    }

    public function findVisibleForUser(?int $userId, int $notificationId): ?object
    {
        if (! Schema::hasTable('notifications')) {
            return null;
        }

        $row = $this->visibleQuery($userId)
            ->where('n.MaThongBao', $notificationId)
            ->first();

        return $row !== null ? $this->decorateRow($row) : null;
    }

    public function markOneRead(int $userId, int $notificationId): bool
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasTable('notification_reads')) {
            return false;
        }

        $visible = $this->visibleQuery($userId)
            ->where('n.MaThongBao', $notificationId)
            ->exists();

        if (! $visible) {
            return false;
        }

        $now = Carbon::now();
        DB::table('notification_reads')->updateOrInsert(
            [
                'MaThongBao' => $notificationId,
                'MaNguoiDung' => $userId,
            ],
            [
                'DaDocLuc' => $now,
            ]
        );

        return true;
    }

    public function markAllRead(int $userId): void
    {
        $now = Carbon::now();

        if (Schema::hasTable('notifications') && Schema::hasTable('notification_reads')) {
            $unreadIds = $this->visibleQuery($userId)
                ->whereNull('nr.DaDocLuc')
                ->pluck('n.MaThongBao');

            if ($unreadIds->isNotEmpty()) {
                $rows = $unreadIds->map(static fn ($id): array => [
                    'MaThongBao' => (int) $id,
                    'MaNguoiDung' => $userId,
                    'DaDocLuc' => $now,
                ])->all();

                DB::table('notification_reads')->insertOrIgnore($rows);
            }
        }

        if (Schema::hasTable('wishlist_alerts')) {
            DB::table('wishlist_alerts')
                ->where('MaNguoiDung', $userId)
                ->whereNull('DaDocLuc')
                ->update(['DaDocLuc' => $now]);
        }
    }

    private function visibleQuery(?int $userId, ?string $category = null): Builder
    {
        $query = DB::table('notifications as n')
            ->select([
                'n.MaThongBao',
                'n.MaNguoiDung',
                'n.LoaiThongBao',
                'n.TieuDe',
                'n.NoiDung',
                'n.DuongDanDich',
                'n.LoaiDoiTuong',
                'n.MaDoiTuong',
                'n.NgayTao',
            ]);

        if ($userId !== null) {
            $userCreatedAt = Schema::hasTable('users') && Schema::hasColumn('users', 'NgayTao')
                ? DB::table('users')->where('MaNguoiDung', $userId)->value('NgayTao')
                : null;

            $query->where(function (Builder $scope) use ($userId, $userCreatedAt): void {
                $scope->where('n.MaNguoiDung', $userId)
                    ->orWhere(function (Builder $broadcast) use ($userCreatedAt): void {
                        $broadcast->whereNull('n.MaNguoiDung');
                        if ($userCreatedAt !== null) {
                            $broadcast->where('n.NgayTao', '>=', $userCreatedAt);
                        }
                    });
            });

            if (Schema::hasTable('notification_reads')) {
                $query->leftJoin('notification_reads as nr', function ($join) use ($userId): void {
                    $join->on('nr.MaThongBao', '=', 'n.MaThongBao')
                        ->where('nr.MaNguoiDung', '=', $userId);
                })->addSelect('nr.DaDocLuc');
            } else {
                $query->addSelect(DB::raw('NULL as DaDocLuc'));
            }
        } else {
            $query->whereNull('n.MaNguoiDung')
                ->addSelect(DB::raw('NULL as DaDocLuc'));
        }

        $types = self::typesForCategory($category);
        if ($types !== []) {
            $query->whereIn('n.LoaiThongBao', $types);
        }

        return $query;
    }

    /**
     * @param Collection<int, object> $rows
     * @return Collection<int, object>
     */
    private function decorateRows(Collection $rows): Collection
    {
        return $rows->map(fn (object $row): object => $this->decorateRow($row));
    }

    private function decorateRow(object $row): object
    {
        $meta = self::metaForType((string) $row->LoaiThongBao);
        $row->NhomThongBao = $meta['category'];
        $row->NhanLoai = $meta['label'];
        $row->Icon = $meta['icon'];
        $row->BadgeClass = $meta['badge_class'];
        $row->DaDoc = $row->DaDocLuc !== null;

        return $row;
    }

    private function relativeRoute(string $routeName, mixed $parameters, string $fallback): string
    {
        try {
            if (\Illuminate\Support\Facades\Route::has($routeName)) {
                return route($routeName, $parameters, false);
            }
        } catch (\Throwable) {
            // Dự phòng cho môi trường chạy tối giản không nạp đầy đủ route.
        }

        return $fallback;
    }
}
