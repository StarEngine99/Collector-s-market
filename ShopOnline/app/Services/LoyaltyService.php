<?php
// Xử lý điểm thưởng và hạng thành viên.

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class LoyaltyService
{
    public function __construct(
        private readonly ?NotificationService $notificationService = null
    ) {
    }

    private function notifications(): NotificationService
    {
        return $this->notificationService ?? app(NotificationService::class);
    }

    public function checkoutInfo(int $userId): object
    {
        $user = DB::table('users as u')
            ->join('tiers as t', 't.MaHang', '=', 'u.MaHang')
            ->where('u.MaNguoiDung', $userId)
            ->first([
                'u.DiemThuong',
                'u.TongChiTieu',
                't.TenHang',
                't.PhanTramGiam',
            ]);

        if ($user === null) {
            throw new RuntimeException('Không tìm thấy hạng thành viên của tài khoản.');
        }

        return $user;
    }

    /**
     * Tính ưu đãi theo hạng và giới hạn số điểm được đổi.
     *
     * @return array{tier: object, tier_discount: float, points_redeemed: int, points_discount: float, total: float, max_points: int}
     */
    public function quoteCheckout(
        object $user,
        float $subtotal,
        float $couponDiscount,
        float $shippingFee,
        int $pointsRequested = 0
    ): array {
        $tierDiscount = round($subtotal * (float) $user->PhanTramGiam / 100, 2);
        $beforePoints = max(0, round($subtotal - $tierDiscount - $couponDiscount + $shippingFee, 2));
        $maxByOrderValue = (int) floor(($beforePoints * 0.5) / 100);
        $maxPoints = min(max(0, (int) $user->DiemThuong), $maxByOrderValue);

        if ($pointsRequested < 0 || $pointsRequested > $maxPoints) {
            throw new RuntimeException(sprintf(
                'Bạn chỉ có thể đổi tối đa %s điểm cho đơn hàng này.',
                number_format($maxPoints, 0, ',', '.')
            ));
        }

        $pointsDiscount = $pointsRequested * 100;

        return [
            'tier' => $user,
            'tier_discount' => $tierDiscount,
            'points_redeemed' => $pointsRequested,
            'points_discount' => (float) $pointsDiscount,
            'total' => max(0, round($beforePoints - $pointsDiscount, 2)),
            'max_points' => $maxPoints,
        ];
    }

    public function redeemPoints(int $userId, int $orderId, int $points, Carbon $now): void
    {
        if ($points <= 0) {
            return;
        }

        $user = DB::table('users')->where('MaNguoiDung', $userId)->lockForUpdate()->first();
        if ($user === null || (int) $user->DiemThuong < $points) {
            throw new RuntimeException('Số dư điểm đã thay đổi. Vui lòng kiểm tra lại trước khi đặt hàng.');
        }

        $balance = (int) $user->DiemThuong - $points;
        DB::table('users')->where('MaNguoiDung', $userId)->update([
            'DiemThuong' => $balance,
            'NgayCapNhat' => $now,
        ]);
        $this->writePointLog($userId, $orderId, 'redeemed', -$points, $balance, 'Đổi điểm khi thanh toán', $now);
    }

    public function redeemWishPoints(int $userId, int $points, Carbon $now): void
    {
        if ($points <= 0) {
            throw new RuntimeException('Số điểm đổi phải lớn hơn 0.');
        }

        $user = DB::table('users')->where('MaNguoiDung', $userId)->lockForUpdate()->first();
        if ($user === null || (int) $user->DiemThuong < $points) {
            throw new RuntimeException('Bạn không đủ điểm thưởng để đổi lượt cầu nguyện.');
        }

        $balance = (int) $user->DiemThuong - $points;
        DB::table('users')->where('MaNguoiDung', $userId)->update([
            'DiemThuong' => $balance,
            'NgayCapNhat' => $now,
        ]);
        $this->writePointLog($userId, null, 'redeemed', -$points, $balance, 'Đổi điểm lấy lượt Cầu Nguyện', $now);
    }

    public function awardCompletedOrder(int $orderId, Carbon $now): void
    {
        $order = DB::table('orders')->where('MaDonHang', $orderId)->lockForUpdate()->first();
        if ($order === null || $order->MaNguoiDung === null || $order->points_given !== null) {
            return;
        }

        $user = DB::table('users')->where('MaNguoiDung', $order->MaNguoiDung)->lockForUpdate()->first();
        if ($user === null) {
            return;
        }

        $earned = (int) floor(max(0, (float) $order->TongTien) / 10000);
        $balance = (int) $user->DiemThuong + $earned;
        $totalSpent = round((float) $user->TongChiTieu + (float) $order->TongTien, 2);
        $tierId = $this->tierIdForSpend($totalSpent);

        DB::table('orders')->where('MaDonHang', $orderId)->whereNull('points_given')->update([
            'points_given' => $earned,
        ]);
        DB::table('users')->where('MaNguoiDung', $user->MaNguoiDung)->update([
            'DiemThuong' => $balance,
            'TongChiTieu' => $totalSpent,
            'MaHang' => $tierId,
            'NgayCapNhat' => $now,
        ]);

        if ($earned > 0) {
            $this->writePointLog((int) $user->MaNguoiDung, $orderId, 'earned', $earned, $balance, 'Tích điểm đơn hàng hoàn tất', $now);
        }

        if ($tierId !== (int) $user->MaHang && Schema::hasTable('tiers')) {
            $newTier = DB::table('tiers')->where('MaHang', $tierId)->first(['TenHang', 'PhanTramGiam']);
            if ($newTier !== null) {
                $this->notifications()->notifyTierUpgrade(
                    (int) $user->MaNguoiDung,
                    $tierId,
                    (string) $newTier->TenHang,
                    (float) $newTier->PhanTramGiam,
                    $now
                );
            }
        }
    }

    public function reverseOrderPoints(object $order, bool $wasCompleted, Carbon $now): void
    {
        if ($order->MaNguoiDung === null) {
            return;
        }

        $user = DB::table('users')->where('MaNguoiDung', $order->MaNguoiDung)->lockForUpdate()->first();
        if ($user === null) {
            return;
        }

        $balance = (int) $user->DiemThuong;
        $totalSpent = (float) $user->TongChiTieu;

        if ($wasCompleted) {
            $earned = max(0, (int) ($order->points_given ?? 0));
            if ($earned > 0) {
                $balance -= $earned;
                $this->writePointLog((int) $user->MaNguoiDung, (int) $order->MaDonHang, 'reversed_earned', -$earned, $balance, 'Thu hồi điểm do hoàn trả đơn hàng', $now);
            }
            $totalSpent = max(0, round($totalSpent - (float) $order->TongTien, 2));
        }

        $redeemed = max(0, (int) ($order->points_redeemed ?? 0));
        if ($redeemed > 0) {
            $balance += $redeemed;
            $this->writePointLog((int) $user->MaNguoiDung, (int) $order->MaDonHang, 'restored_redeemed', $redeemed, $balance, 'Hoàn điểm đã đổi do đơn bị hủy/hoàn trả', $now);
        }

        $tierId = $this->tierIdForSpend($totalSpent);
        DB::table('users')->where('MaNguoiDung', $user->MaNguoiDung)->update([
            'DiemThuong' => $balance,
            'TongChiTieu' => $totalSpent,
            'MaHang' => $tierId,
            'NgayCapNhat' => $now,
        ]);
    }

    /**
     * @return array{member: object, next_tier: ?object, progress: int, remaining: float, logs: \Illuminate\Support\Collection}
     */
    public function accountOverview(int $userId): array
    {
        $member = DB::table('users as u')
            ->join('tiers as t', 't.MaHang', '=', 'u.MaHang')
            ->where('u.MaNguoiDung', $userId)
            ->first([
                'u.DiemThuong',
                'u.TongChiTieu',
                't.MaHang',
                't.TenHang',
                't.MocChiTieu',
                't.ThuTu',
                't.PhanTramGiam',
            ]);

        if ($member === null) {
            throw new RuntimeException('Không tìm thấy hạng thành viên của tài khoản.');
        }

        $nextTier = DB::table('tiers')
            ->where('ThuTu', '>', $member->ThuTu)
            ->orderBy('ThuTu')
            ->first();

        $progress = 100;
        $remaining = 0.0;
        if ($nextTier !== null) {
            $range = (float) $nextTier->MocChiTieu - (float) $member->MocChiTieu;
            $progress = $range > 0
                ? (int) min(100, max(0, floor((((float) $member->TongChiTieu - (float) $member->MocChiTieu) / $range) * 100)))
                : 0;
            $remaining = max(0, (float) $nextTier->MocChiTieu - (float) $member->TongChiTieu);
        }

        $logs = DB::table('point_logs as pl')
            ->leftJoin('orders as o', 'o.MaDonHang', '=', 'pl.MaDonHang')
            ->where('pl.MaNguoiDung', $userId)
            ->orderByDesc('pl.MaLog')
            ->limit(10)
            ->get([
                'pl.DiemThayDoi',
                'pl.SoDuSauThayDoi',
                'pl.LoaiThayDoi',
                'pl.GhiChu',
                'pl.NgayTao',
                'o.SoDonHang',
            ]);

        return [
            'member' => $member,
            'next_tier' => $nextTier,
            'progress' => $progress,
            'remaining' => $remaining,
            'logs' => $logs,
        ];
    }

    /**
     * @return array{tiers: \Illuminate\Support\Collection, distribution: \Illuminate\Support\Collection, top_customers: \Illuminate\Support\Collection, customers: LengthAwarePaginator, selected_tier: ?int}
     */
    public function adminDashboard(?int $tierId = null): array
    {
        $tiers = DB::table('tiers')->orderBy('ThuTu')->get();
        $distribution = $tiers->map(function (object $tier): object {
            $tier->customer_count = $this->customerQuery()
                ->where('u.MaHang', $tier->MaHang)
                ->count();

            return $tier;
        });

        $customers = $this->customerQuery()
            ->join('tiers as t', 't.MaHang', '=', 'u.MaHang')
            ->select([
                'u.MaNguoiDung',
                'u.HoTen',
                'u.Email',
                'u.DiemThuong',
                'u.TongChiTieu',
                't.TenHang',
            ])
            ->when($tierId !== null, fn ($query) => $query->where('u.MaHang', $tierId))
            ->orderByDesc('u.TongChiTieu')
            ->paginate(15)
            ->withQueryString();

        $topCustomers = $this->customerQuery()
            ->join('tiers as t', 't.MaHang', '=', 'u.MaHang')
            ->orderByDesc('u.TongChiTieu')
            ->limit(10)
            ->get([
                'u.MaNguoiDung',
                'u.HoTen',
                'u.Email',
                'u.TongChiTieu',
                't.TenHang',
            ]);

        return [
            'tiers' => $tiers,
            'distribution' => $distribution,
            'top_customers' => $topCustomers,
            'customers' => $customers,
            'selected_tier' => $tierId,
        ];
    }

    /**
     * @param array<int, array{MaHang: int, MocChiTieu: float, PhanTramGiam: float}> $values
     */
    public function updateTiers(array $values): void
    {
        $tiers = DB::table('tiers')->orderBy('ThuTu')->get();
        if (count($values) !== $tiers->count()) {
            throw new RuntimeException('Danh sách hạng không đầy đủ.');
        }

        $byId = collect($values)->keyBy(static fn (array $row): int => (int) $row['MaHang']);
        $previousThreshold = -1.0;
        $previousDiscount = -1.0;

        foreach ($tiers as $index => $tier) {
            $row = $byId->get((int) $tier->MaHang);
            if ($row === null) {
                throw new RuntimeException('Không thể thay đổi hoặc bỏ thiếu một hạng thành viên.');
            }

            $threshold = (float) $row['MocChiTieu'];
            $discount = (float) $row['PhanTramGiam'];
            if (
                ($index === 0 && $threshold !== 0.0) ||
                $threshold <= $previousThreshold ||
                $discount < $previousDiscount ||
                $discount < 0 ||
                $discount > 100
            ) {
                throw new RuntimeException('Mốc chi tiêu phải tăng dần từ 0 và phần trăm giảm không được giảm theo hạng.');
            }

            $previousThreshold = $threshold;
            $previousDiscount = $discount;
        }

        DB::transaction(function () use ($byId, $tiers): void {
            foreach ($tiers as $tier) {
                $row = $byId->get((int) $tier->MaHang);
                DB::table('tiers')->where('MaHang', $tier->MaHang)->update([
                    'MocChiTieu' => $row['MocChiTieu'],
                    'PhanTramGiam' => $row['PhanTramGiam'],
                    'NgayCapNhat' => Carbon::now(),
                ]);
            }

            $thresholds = DB::table('tiers')->orderByDesc('MocChiTieu')->get(['MaHang', 'MocChiTieu']);
            DB::table('users')->orderBy('MaNguoiDung')->chunkById(500, function ($users) use ($thresholds): void {
                foreach ($users as $user) {
                    $tierId = $thresholds
                        ->first(static fn (object $tier): bool => (float) $tier->MocChiTieu <= (float) $user->TongChiTieu)
                        ?->MaHang;
                    if ($tierId === null) {
                        throw new RuntimeException('Chưa cấu hình hạng thành viên cơ bản.');
                    }
                    if ((int) $user->MaHang !== (int) $tierId) {
                        DB::table('users')->where('MaNguoiDung', $user->MaNguoiDung)->update([
                            'MaHang' => (int) $tierId,
                            'NgayCapNhat' => Carbon::now(),
                        ]);
                    }
                }
            }, 'MaNguoiDung');
        });
    }

    private function tierIdForSpend(float $totalSpent): int
    {
        $tierId = DB::table('tiers')
            ->where('MocChiTieu', '<=', max(0, $totalSpent))
            ->orderByDesc('MocChiTieu')
            ->value('MaHang');

        if ($tierId === null) {
            throw new RuntimeException('Chưa cấu hình hạng thành viên cơ bản.');
        }

        return (int) $tierId;
    }

    private function customerQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('users as u')
            ->whereNull('u.NgayXoa')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('user_roles as ur')
                    ->join('roles as r', 'r.MaVaiTro', '=', 'ur.MaVaiTro')
                    ->whereColumn('ur.MaNguoiDung', 'u.MaNguoiDung')
                    ->where('r.TenVaiTro', 'customer');
            })
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('user_roles as ur')
                    ->join('roles as r', 'r.MaVaiTro', '=', 'ur.MaVaiTro')
                    ->whereColumn('ur.MaNguoiDung', 'u.MaNguoiDung')
                    ->where('r.TenVaiTro', '<>', 'customer');
            });
    }

    private function writePointLog(
        int $userId,
        ?int $orderId,
        string $changeType,
        int $change,
        int $balance,
        string $description,
        Carbon $now
    ): void {
        DB::table('point_logs')->insert([
            'MaNguoiDung' => $userId,
            'MaDonHang' => $orderId,
            'LoaiThayDoi' => $changeType,
            'DiemThayDoi' => $change,
            'SoDuSauThayDoi' => $balance,
            'GhiChu' => $description,
            'NgayTao' => $now,
        ]);
    }
}
