<?php
// Xử lý lượt quay, phần thưởng và bảo hiểm Cầu Nguyện.

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class WishService
{
    private const DEFAULTS = [
        'points_per_spin' => 160,
        'special_percent' => 1,
        'rare_percent' => 15,
        'pity_threshold' => 100,
        'rare_expiry_days' => 30,
        'daily_login_spins' => 1,
        'completed_order_spins' => 1,
    ];

    public function __construct(
        private readonly LoyaltyService $loyaltyService,
        private readonly ?NotificationService $notificationService = null
    ) {
    }

    private function notifications(): NotificationService
    {
        return $this->notificationService ?? app(NotificationService::class);
    }

    /**
     * @return array<string, int|float>
     */
    public function settings(): array
    {
        $settings = self::DEFAULTS;
        foreach (DB::table('wish_settings')->get(['TenCauHinh', 'GiaTri']) as $row) {
            if (array_key_exists($row->TenCauHinh, $settings)) {
                $settings[$row->TenCauHinh] = in_array($row->TenCauHinh, ['special_percent', 'rare_percent'], true)
                    ? (float) $row->GiaTri
                    : (int) $row->GiaTri;
            }
        }

        return $settings;
    }

    /**
     * @return array{spins: int, points: int, pity: int, pity_remaining: int, history: LengthAwarePaginator, settings: array<string, int|float>, special_available: bool}
     */
    public function accountPage(int $userId): array
    {
        $settings = $this->settings();
        $pity = DB::table('wish_pity')->where('MaNguoiDung', $userId)->first();
        $currentPity = (int) ($pity->SoLuotChuaTrungDacBiet ?? 0);

        return [
            'spins' => (int) ($pity->SoLuotCoSan ?? 0),
            'points' => (int) DB::table('users')->where('MaNguoiDung', $userId)->value('DiemThuong'),
            'pity' => $currentPity,
            'pity_remaining' => max(0, (int) $settings['pity_threshold'] - $currentPity),
            'history' => $this->historyForUser($userId),
            'settings' => $settings,
            'special_available' => $this->hasAvailableSpecialItem(),
        ];
    }

    /**
     * @return array{spins: int, pity: int, pity_remaining: int, settings: array<string, int|float>, special_available: bool}
     */
    public function publicRules(): array
    {
        $settings = $this->settings();
        $specialAvailable = $this->hasAvailableSpecialItem();

        return [
            'spins' => 0,
            'pity' => 0,
            'pity_remaining' => (int) $settings['pity_threshold'],
            'settings' => $settings,
            'special_available' => $specialAvailable,
        ];
    }

    public function grantDailyLoginSpin(int $userId, Carbon $now): int
    {
        return DB::transaction(function () use ($userId, $now): int {
            $this->lockUser($userId);
            $pity = $this->lockPity($userId, $now);
            $quantity = (int) $this->settings()['daily_login_spins'];

            return $this->grantSpins($userId, $pity, 'daily', $now->toDateString(), $quantity, $now);
        });
    }

    public function grantCompletedOrderSpins(int $orderId, Carbon $now): int
    {
        return DB::transaction(function () use ($orderId, $now): int {
            $order = DB::table('orders')->where('MaDonHang', $orderId)->lockForUpdate()->first();
            if ($order === null || $order->MaNguoiDung === null || $order->TrangThai !== 'completed') {
                return 0;
            }

            $userId = (int) $order->MaNguoiDung;
            $this->lockUser($userId);
            $pity = $this->lockPity($userId, $now);

            return $this->grantSpins(
                $userId,
                $pity,
                'order',
                (string) $orderId,
                (int) $this->settings()['completed_order_spins'],
                $now
            );
        });
    }

    public function revokeUnusedOrderSpins(int $orderId, Carbon $now): int
    {
        return DB::transaction(function () use ($orderId, $now): int {
            $order = DB::table('orders')->where('MaDonHang', $orderId)->lockForUpdate()->first();
            if ($order === null || $order->MaNguoiDung === null || $order->TrangThai !== 'completed') {
                return 0;
            }

            $userId = (int) $order->MaNguoiDung;
            $this->lockUser($userId);
            $pity = $this->lockPity($userId, $now);
            $grant = DB::table('wish_spin_grants')
                ->where('MaNguoiDung', $userId)
                ->where('LoaiNguon', 'order')
                ->where('MaNguon', (string) $orderId)
                ->lockForUpdate()
                ->first();

            if ($grant === null || (int) $grant->SoLuotConLai === 0) {
                return 0;
            }

            $revoked = (int) $grant->SoLuotConLai;
            if ((int) $pity->SoLuotCoSan < $revoked) {
                throw new RuntimeException('Số lượt cầu nguyện không khớp với sổ cấp lượt.');
            }

            DB::table('wish_spin_grants')->where('MaWishSpinGrant', $grant->MaWishSpinGrant)->update([
                'SoLuotConLai' => 0,
                'SoLuotThuHoi' => (int) $grant->SoLuotThuHoi + $revoked,
            ]);
            DB::table('wish_pity')->where('MaNguoiDung', $userId)->update([
                'SoLuotCoSan' => (int) $pity->SoLuotCoSan - $revoked,
                'NgayCapNhat' => $now,
            ]);

            return $revoked;
        });
    }

    public function exchangePoints(int $userId, int $spinCount, Carbon $now): int
    {
        if ($spinCount < 1 || $spinCount > 10) {
            throw new RuntimeException('Mỗi lần đổi điểm chỉ được đổi từ 1 đến 10 lượt.');
        }

        return DB::transaction(function () use ($userId, $spinCount, $now): int {
            $this->lockUser($userId);
            $pity = $this->lockPity($userId, $now);
            $cost = (int) $this->settings()['points_per_spin'] * $spinCount;
            $this->loyaltyService->redeemWishPoints($userId, $cost, $now);
            $granted = $this->grantSpins($userId, $pity, 'points', (string) Str::uuid(), $spinCount, $now);

            if ($granted !== $spinCount) {
                throw new RuntimeException('Không thể cấp lượt cầu nguyện sau khi đổi điểm.');
            }

            return $cost;
        });
    }

    /**
     * @return array{spins_remaining: int, points_remaining: int, pity_remaining: int, results: array<int, array<string, mixed>>, highest_rarity: string}
     */
    public function draw(int $userId, int $spinCount, Carbon $now, bool $exchangeMissingPoints = false): array
    {
        if (! in_array($spinCount, [1, 10], true)) {
            throw new RuntimeException('Chỉ có thể quay 1 lần hoặc 10 lần.');
        }

        return DB::transaction(function () use ($userId, $spinCount, $now, $exchangeMissingPoints): array {
            $this->lockUser($userId);
            $pity = $this->lockPity($userId, $now);
            $settings = $this->settings();

            if ($exchangeMissingPoints && (int) $pity->SoLuotCoSan < $spinCount) {
                $missingSpins = $spinCount - (int) $pity->SoLuotCoSan;
                $pointsCost = (int) $settings['points_per_spin'] * $missingSpins;
                $this->loyaltyService->redeemWishPoints($userId, $pointsCost, $now);
                $granted = $this->grantSpins($userId, $pity, 'points', (string) Str::uuid(), $missingSpins, $now);

                if ($granted !== $missingSpins) {
                    throw new RuntimeException('Không thể cấp lượt cầu nguyện sau khi đổi điểm.');
                }

                $pity->SoLuotCoSan = (int) $pity->SoLuotCoSan + $granted;
            }

            if ((int) $pity->SoLuotCoSan < $spinCount) {
                throw new RuntimeException('Bạn không đủ lượt cầu nguyện.');
            }

            $grants = DB::table('wish_spin_grants')
                ->where('MaNguoiDung', $userId)
                ->where('SoLuotConLai', '>', 0)
                ->orderBy('MaWishSpinGrant')
                ->lockForUpdate()
                ->get();
            $grantIds = [];
            $needed = $spinCount;
            foreach ($grants as $grant) {
                $take = min($needed, (int) $grant->SoLuotConLai);
                if ($take > 0) {
                    DB::table('wish_spin_grants')->where('MaWishSpinGrant', $grant->MaWishSpinGrant)->update([
                        'SoLuotConLai' => (int) $grant->SoLuotConLai - $take,
                    ]);
                    for ($index = 0; $index < $take; $index++) {
                        $grantIds[] = (int) $grant->MaWishSpinGrant;
                    }
                    $needed -= $take;
                }
                if ($needed === 0) {
                    break;
                }
            }
            if ($needed > 0) {
                throw new RuntimeException('Sổ cấp lượt không đủ để thực hiện lượt quay.');
            }

            $pityCount = (int) $pity->SoLuotChuaTrungDacBiet;
            $batchId = (string) Str::uuid();
            $results = [];
            $hasRareOrBetter = false;
            $highestRarity = 'common';

            for ($index = 0; $index < $spinCount; $index++) {
                $nextPity = $pityCount + 1;
                $specialAvailable = $this->hasAvailableSpecialItem();

                if ($nextPity >= (int) $settings['pity_threshold']) {
                    if (! $specialAvailable) {
                        throw new RuntimeException('Phần thưởng Đặc biệt đang hết tồn kho; lượt và bảo hiểm của bạn chưa bị trừ.');
                    }
                    $rarity = 'special';
                } else {
                    $rarity = $this->rollRarity(
                        (float) $settings['special_percent'],
                        (float) $settings['rare_percent'],
                        $specialAvailable
                    );
                    if ($spinCount === 10 && $index === 9 && ! $hasRareOrBetter && $rarity === 'common') {
                        $rarity = 'rare';
                    }
                }

                $reward = match ($rarity) {
                    'special' => $this->takeSpecialItem($now),
                    'rare' => $this->createRareVoucher($userId, (int) $settings['rare_expiry_days'], $now),
                    default => [
                        'rarity' => 'common',
                        'title' => 'Chúc bạn may mắn lần sau',
                        'caption' => '',
                        'image_url' => null,
                        'item_id' => null,
                        'coupon_id' => null,
                        'claim_id' => null,
                    ],
                };
                $hasRareOrBetter = $hasRareOrBetter || in_array($rarity, ['rare', 'special'], true);
                if ($rarity === 'special' || ($rarity === 'rare' && $highestRarity === 'common')) {
                    $highestRarity = $rarity;
                }

                $historyId = DB::table('wish_history')->insertGetId([
                    'MaNguoiDung' => $userId,
                    'MaWishSpinGrant' => $grantIds[$index],
                    'MaWishItem' => $reward['item_id'],
                    'MaPhieuGiamGia' => $reward['coupon_id'],
                    'MaNhomQuay' => $batchId,
                    'LuotTrongNhom' => $index + 1,
                    'HangThuong' => $rarity,
                    'TenPhanThuong' => $reward['title'],
                    'SoThuTuPity' => min($nextPity, 65535),
                    'NgayQuay' => $now,
                ]);

                if ($rarity === 'special') {
                    $reward['claim_id'] = (int) DB::table('wish_claims')->insertGetId([
                        'MaNguoiDung' => $userId,
                        'MaWishHistory' => $historyId,
                        'MaWishItem' => $reward['item_id'],
                        'TrangThai' => 'pending',
                        'NgayTao' => $now,
                        'NgayCapNhat' => $now,
                    ]);
                    $this->notifications()->notifyWishClaim(
                        $userId,
                        $reward['claim_id'],
                        'Trúng thưởng Đặc biệt Cầu Nguyện!',
                        sprintf('Bạn vừa trúng "%s"! Hãy cập nhật địa chỉ nhận thưởng.', $reward['title']),
                        $now
                    );
                    $pityCount = 0;
                } else {
                    $pityCount = min($nextPity, 65535);
                }

                $reward['pity_step'] = min($nextPity, 65535);
                $reward['history_id'] = (int) $historyId;
                $results[] = $reward;
            }

            $spinsRemaining = (int) $pity->SoLuotCoSan - $spinCount;
            DB::table('wish_pity')->where('MaNguoiDung', $userId)->update([
                'SoLuotCoSan' => $spinsRemaining,
                'SoLuotChuaTrungDacBiet' => $pityCount,
                'NgayCapNhat' => $now,
            ]);

            return [
                'spins_remaining' => $spinsRemaining,
                'points_remaining' => (int) DB::table('users')->where('MaNguoiDung', $userId)->value('DiemThuong'),
                'pity_remaining' => max(0, (int) $settings['pity_threshold'] - $pityCount),
                'results' => $results,
                'highest_rarity' => $highestRarity,
            ];
        });
    }

    /**
     * @param array<string, int|float> $values
     */
    public function updateSettings(array $values, Carbon $now): void
    {
        if ((float) $values['special_percent'] + (float) $values['rare_percent'] > 100) {
            throw new RuntimeException('Tổng tỉ lệ Đặc biệt và Hiếm không được vượt quá 100%.');
        }

        DB::transaction(function () use ($values, $now): void {
            foreach ($values as $key => $value) {
                DB::table('wish_settings')->updateOrInsert(
                    ['TenCauHinh' => $key],
                    ['GiaTri' => (string) $value, 'NgayCapNhat' => $now]
                );
            }
        });
    }

    public function createPoolItem(int $productId, ?int $stock, Carbon $now): void
    {
        DB::transaction(function () use ($productId, $stock, $now): void {
            $product = DB::table('products')->where('MaSanPham', $productId)->lockForUpdate()->first();
            if ($product === null || $product->NgayXoa !== null || ! in_array($product->TrangThai, ['active', 'out_of_stock'], true)) {
                throw new RuntimeException('Không tìm thấy sản phẩm hợp lệ để thêm vào pool.');
            }
            if (DB::table('wish_items')->where('MaSanPham', $productId)->exists()) {
                throw new RuntimeException('Sản phẩm đã có trong pool Cầu Nguyện.');
            }

            DB::table('wish_items')->insert([
                'MaSanPham' => $productId,
                'SoLuongTon' => $stock,
                'TrangThai' => 'active',
                'NgayTao' => $now,
                'NgayCapNhat' => $now,
            ]);

            $this->notifications()->notifyGachaNewItem($productId, (string) $product->TenSanPham, true, $now);
        });
    }

    public function updatePoolItem(int $itemId, ?int $stock, string $status, Carbon $now): void
    {
        DB::transaction(function () use ($itemId, $stock, $status, $now): void {
            $item = DB::table('wish_items')->where('MaWishItem', $itemId)->lockForUpdate()->first();
            if ($item === null) {
                throw new RuntimeException('Không tìm thấy vật phẩm trong pool.');
            }

            DB::table('wish_items')->where('MaWishItem', $itemId)->update([
                'SoLuongTon' => $stock,
                'TrangThai' => $status,
                'NgayCapNhat' => $now,
            ]);

            $becameAvailable = $status === 'active'
                && ($stock === null || $stock > 0)
                && ($item->TrangThai !== 'active' || ($item->SoLuongTon !== null && (int) $item->SoLuongTon === 0));

            if ($becameAvailable) {
                $productName = DB::table('products')->where('MaSanPham', $item->MaSanPham)->value('TenSanPham');
                if ($productName !== null) {
                    $this->notifications()->notifyGachaNewItem((int) $item->MaSanPham, (string) $productName, false, $now);
                }
            }
        });
    }

    public function removePoolItem(int $itemId, Carbon $now): void
    {
        DB::transaction(function () use ($itemId, $now): void {
            $item = DB::table('wish_items')->where('MaWishItem', $itemId)->lockForUpdate()->first();
            if ($item === null) {
                throw new RuntimeException('Không tìm thấy vật phẩm trong pool.');
            }

            if (DB::table('wish_history')->where('MaWishItem', $itemId)->exists()) {
                DB::table('wish_items')->where('MaWishItem', $itemId)->update([
                    'TrangThai' => 'inactive',
                    'NgayCapNhat' => $now,
                ]);
                return;
            }

            DB::table('wish_items')->where('MaWishItem', $itemId)->delete();
        });
    }

    public function updateClaimAddress(int $userId, int $claimId, array $data, Carbon $now): void
    {
        DB::transaction(function () use ($userId, $claimId, $data, $now): void {
            $claim = DB::table('wish_claims')
                ->where('MaWishClaim', $claimId)
                ->where('MaNguoiDung', $userId)
                ->lockForUpdate()
                ->first();
            if ($claim === null) {
                throw new RuntimeException('Không tìm thấy phiếu nhận thưởng.');
            }
            if (! in_array($claim->TrangThai, ['pending', 'approved'], true)) {
                throw new RuntimeException('Phiếu này không còn cho phép thay đổi địa chỉ giao hàng.');
            }

            DB::table('wish_claims')->where('MaWishClaim', $claimId)->update([
                'TenNguoiNhan' => trim((string) $data['TenNguoiNhan']),
                'SoDienThoai' => trim((string) $data['SoDienThoai']),
                'DiaChiGiaoHang' => trim((string) $data['DiaChiGiaoHang']),
                'NgayCapNhat' => $now,
            ]);
        });
    }

    /**
     * @return Collection<int, object>
     */
    public function claimsForUser(int $userId): Collection
    {
        return DB::table('wish_claims as wc')
            ->join('wish_items as wi', 'wi.MaWishItem', '=', 'wc.MaWishItem')
            ->join('products as p', 'p.MaSanPham', '=', 'wi.MaSanPham')
            ->where('wc.MaNguoiDung', $userId)
            ->orderByDesc('wc.MaWishClaim')
            ->get([
                'wc.*',
                'p.TenSanPham',
                'p.DuongDan',
                DB::raw('(SELECT DuongDanHinhAnh FROM product_images WHERE product_images.MaSanPham = p.MaSanPham ORDER BY ThuTuSapXep, MaHinhAnh LIMIT 1) as HinhAnh'),
            ]);
    }

    public function updateClaimStatus(int $claimId, int $adminId, array $data, Carbon $now): void
    {
        DB::transaction(function () use ($claimId, $adminId, $data, $now): void {
            $claim = DB::table('wish_claims')->where('MaWishClaim', $claimId)->lockForUpdate()->first();
            if ($claim === null) {
                throw new RuntimeException('Không tìm thấy phiếu nhận thưởng.');
            }
            if ($claim->TrangThai === 'delivered' && $data['TrangThai'] !== 'delivered') {
                throw new RuntimeException('Phiếu đã giao hàng không thể chuyển ngược trạng thái.');
            }
            if (in_array($data['TrangThai'], ['shipped', 'delivered'], true)
                && (! $claim->TenNguoiNhan || ! $claim->SoDienThoai || ! $claim->DiaChiGiaoHang)) {
                throw new RuntimeException('Khách hàng cần cung cấp đủ thông tin nhận hàng trước khi giao.');
            }

            DB::table('wish_claims')->where('MaWishClaim', $claimId)->update([
                'TrangThai' => $data['TrangThai'],
                'GhiChuAdmin' => $data['GhiChuAdmin'] ?? null,
                'MaVanDon' => $data['MaVanDon'] ?? null,
                'MaNguoiXuLy' => $adminId,
                'NgayCapNhat' => $now,
            ]);

            $productName = DB::table('wish_items as wi')
                ->join('products as p', 'p.MaSanPham', '=', 'wi.MaSanPham')
                ->where('wi.MaWishItem', $claim->MaWishItem)
                ->value('p.TenSanPham');
            $claimStatusLabel = match ($data['TrangThai']) {
                'approved' => 'Đã duyệt',
                'shipped' => 'Đang giao',
                'delivered' => 'Đã giao',
                'rejected' => 'Từ chối',
                default => (string) $data['TrangThai'],
            };

            $this->notifications()->notifyWishClaim(
                (int) $claim->MaNguoiDung,
                $claimId,
                'Cập nhật phiếu nhận thưởng',
                sprintf('Phiếu nhận thưởng "%s" đã chuyển sang trạng thái: %s.', $productName ?? 'Cầu Nguyện', $claimStatusLabel),
                $now
            );
        });
    }

    /**
     * @return array{settings: array<string, int|float>, items: Collection<int, object>, products: Collection<int, object>, history: LengthAwarePaginator, claims: LengthAwarePaginator, stats: array<string, int>}
     */
    public function adminDashboard(): array
    {
        $items = DB::table('wish_items as wi')
            ->join('products as p', 'p.MaSanPham', '=', 'wi.MaSanPham')
            ->select([
                'wi.MaWishItem',
                'wi.MaSanPham',
                'wi.SoLuongTon',
                'wi.TrangThai',
                'p.TenSanPham',
                'p.DuongDan',
                DB::raw('(SELECT DuongDanHinhAnh FROM product_images WHERE product_images.MaSanPham = p.MaSanPham ORDER BY ThuTuSapXep, MaHinhAnh LIMIT 1) as HinhAnh'),
            ])
            ->orderBy('p.TenSanPham')
            ->get();

        $products = DB::table('products')
            ->whereNull('NgayXoa')
            ->whereIn('TrangThai', ['active', 'out_of_stock'])
            ->orderBy('TenSanPham')
            ->get(['MaSanPham', 'TenSanPham']);

        $history = DB::table('wish_history as wh')
            ->join('users as u', 'u.MaNguoiDung', '=', 'wh.MaNguoiDung')
            ->leftJoin('wish_items as wi', 'wi.MaWishItem', '=', 'wh.MaWishItem')
            ->leftJoin('products as p', 'p.MaSanPham', '=', 'wi.MaSanPham')
            ->orderByDesc('wh.MaWishHistory')
            ->select([
                'wh.*',
                'u.HoTen',
                'u.Email',
                'p.DuongDan',
                DB::raw('(SELECT DuongDanHinhAnh FROM product_images WHERE product_images.MaSanPham = p.MaSanPham ORDER BY ThuTuSapXep, MaHinhAnh LIMIT 1) as HinhAnh'),
            ])
            ->paginate(15, ['*'], 'history_page')
            ->withQueryString();

        $claims = DB::table('wish_claims as wc')
            ->join('users as u', 'u.MaNguoiDung', '=', 'wc.MaNguoiDung')
            ->join('wish_items as wi', 'wi.MaWishItem', '=', 'wc.MaWishItem')
            ->join('products as p', 'p.MaSanPham', '=', 'wi.MaSanPham')
            ->orderByDesc('wc.MaWishClaim')
            ->select([
                'wc.*',
                'u.HoTen as TenTaiKhoan',
                'u.Email',
                'p.TenSanPham',
            ])
            ->paginate(15, ['*'], 'claims_page')
            ->withQueryString();

        $stats = [
            'spins' => (int) DB::table('wish_history')->count(),
            'special_wins' => (int) DB::table('wish_history')->where('HangThuong', 'special')->count(),
            'rare_wins' => (int) DB::table('wish_history')->where('HangThuong', 'rare')->count(),
            'finite_stock' => (int) DB::table('wish_items')->whereNotNull('SoLuongTon')->sum('SoLuongTon'),
            'unlimited_items' => (int) DB::table('wish_items')->whereNull('SoLuongTon')->where('TrangThai', 'active')->count(),
            'pending_claims' => (int) DB::table('wish_claims')->where('TrangThai', 'pending')->count(),
        ];

        return [
            'settings' => $this->settings(),
            'items' => $items,
            'products' => $products,
            'history' => $history,
            'claims' => $claims,
            'stats' => $stats,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, object>
     */
    private function historyForUser(int $userId): LengthAwarePaginator
    {
        return DB::table('wish_history as wh')
            ->leftJoin('wish_items as wi', 'wi.MaWishItem', '=', 'wh.MaWishItem')
            ->leftJoin('products as p', 'p.MaSanPham', '=', 'wi.MaSanPham')
            ->leftJoin('wish_claims as wc', 'wc.MaWishHistory', '=', 'wh.MaWishHistory')
            ->where('wh.MaNguoiDung', $userId)
            ->orderByDesc('wh.MaWishHistory')
            ->select([
                'wh.*',
                'p.DuongDan',
                'wc.TrangThai as TrangThaiPhieu',
                DB::raw('(SELECT DuongDanHinhAnh FROM product_images WHERE product_images.MaSanPham = p.MaSanPham ORDER BY ThuTuSapXep, MaHinhAnh LIMIT 1) as HinhAnh'),
            ])
            ->paginate(10)
            ->withQueryString();
    }

    private function lockUser(int $userId): object
    {
        $user = DB::table('users')->where('MaNguoiDung', $userId)->lockForUpdate()->first();
        if ($user === null) {
            throw new RuntimeException('Không tìm thấy tài khoản người dùng.');
        }

        return $user;
    }

    private function lockPity(int $userId, Carbon $now): object
    {
        DB::table('wish_pity')->insertOrIgnore([
            'MaNguoiDung' => $userId,
            'SoLuotCoSan' => 0,
            'SoLuotChuaTrungDacBiet' => 0,
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        $pity = DB::table('wish_pity')->where('MaNguoiDung', $userId)->lockForUpdate()->first();
        if ($pity === null) {
            throw new RuntimeException('Không thể khởi tạo dữ liệu Cầu Nguyện cho tài khoản.');
        }

        return $pity;
    }

    private function grantSpins(
        int $userId,
        object $pity,
        string $source,
        string $sourceId,
        int $quantity,
        Carbon $now
    ): int {
        if ($quantity <= 0) {
            return 0;
        }
        if (DB::table('wish_spin_grants')
            ->where('MaNguoiDung', $userId)
            ->where('LoaiNguon', $source)
            ->where('MaNguon', $sourceId)
            ->exists()) {
            return 0;
        }

        DB::table('wish_spin_grants')->insert([
            'MaNguoiDung' => $userId,
            'LoaiNguon' => $source,
            'MaNguon' => $sourceId,
            'SoLuotDuocCap' => $quantity,
            'SoLuotConLai' => $quantity,
            'SoLuotThuHoi' => 0,
            'NgayTao' => $now,
        ]);
        DB::table('wish_pity')->where('MaNguoiDung', $userId)->update([
            'SoLuotCoSan' => (int) $pity->SoLuotCoSan + $quantity,
            'NgayCapNhat' => $now,
        ]);

        return $quantity;
    }

    private function rollRarity(float $specialPercent, float $rarePercent, bool $specialAvailable): string
    {
        $specialBasisPoints = $specialAvailable ? (int) round($specialPercent * 100) : 0;
        $rareBasisPoints = (int) round($rarePercent * 100);
        $roll = random_int(1, 10000);

        if ($roll <= $specialBasisPoints) {
            return 'special';
        }
        if ($roll <= $specialBasisPoints + $rareBasisPoints) {
            return 'rare';
        }

        return 'common';
    }

    private function hasAvailableSpecialItem(): bool
    {
        return DB::table('wish_items as wi')
            ->join('products as p', 'p.MaSanPham', '=', 'wi.MaSanPham')
            ->where('wi.TrangThai', 'active')
            ->whereNull('p.NgayXoa')
            ->whereIn('p.TrangThai', ['active', 'out_of_stock'])
            ->where(function ($query): void {
                $query->whereNull('wi.SoLuongTon')->orWhere('wi.SoLuongTon', '>', 0);
            })
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function takeSpecialItem(Carbon $now): array
    {
        $items = DB::table('wish_items as wi')
            ->join('products as p', 'p.MaSanPham', '=', 'wi.MaSanPham')
            ->where('wi.TrangThai', 'active')
            ->whereNull('p.NgayXoa')
            ->whereIn('p.TrangThai', ['active', 'out_of_stock'])
            ->where(function ($query): void {
                $query->whereNull('wi.SoLuongTon')->orWhere('wi.SoLuongTon', '>', 0);
            })
            ->orderBy('wi.MaWishItem')
            ->lockForUpdate()
            ->get([
                'wi.MaWishItem',
                'wi.SoLuongTon',
                'p.TenSanPham',
                'p.DuongDan',
                DB::raw('(SELECT DuongDanHinhAnh FROM product_images WHERE product_images.MaSanPham = p.MaSanPham ORDER BY ThuTuSapXep, MaHinhAnh LIMIT 1) as HinhAnh'),
            ]);

        if ($items->isEmpty()) {
            throw new RuntimeException('Không còn phần thưởng Đặc biệt khả dụng.');
        }

        $item = $items[random_int(0, $items->count() - 1)];
        if ($item->SoLuongTon !== null) {
            $updated = DB::table('wish_items')
                ->where('MaWishItem', $item->MaWishItem)
                ->where('SoLuongTon', '>', 0)
                ->decrement('SoLuongTon', 1, ['NgayCapNhat' => $now]);
            if ($updated !== 1) {
                throw new RuntimeException('Tồn kho phần thưởng vừa thay đổi; vui lòng quay lại.');
            }
        }

        return [
            'rarity' => 'special',
            'title' => (string) $item->TenSanPham,
            'caption' => 'Phiếu nhận thưởng đang chờ xử lý',
            'image_url' => $item->HinhAnh ? asset($item->HinhAnh) : null,
            'item_id' => (int) $item->MaWishItem,
            'coupon_id' => null,
            'claim_id' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function createRareVoucher(int $userId, int $expiryDays, Carbon $now): array
    {
        $code = 'WISH-' . mb_strtoupper(Str::random(8));
        while (DB::table('coupons')->where('MaUuDai', $code)->exists()) {
            $code = 'WISH-' . mb_strtoupper(Str::random(8));
        }
        $couponId = (int) DB::table('coupons')->insertGetId([
            'MaUuDai' => $code,
            'LoaiPhieu' => 'san_pham',
            'LoaiGiamGia' => 'percent',
            'GiaTriGiam' => 10,
            'DonHangToiThieu' => 0,
            'SoLanSuDungToiDa' => 1,
            'SoLanSuDungToiDaMoiNguoi' => 1,
            'SoLanDaSuDung' => 0,
            'BatDauLuc' => $now,
            'KetThucLuc' => $now->copy()->addDays($expiryDays),
            'TrangThai' => 'active',
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        DB::table('user_coupons')->insert([
            'MaNguoiDung' => $userId,
            'MaPhieuGiamGia' => $couponId,
            'NgayLuu' => $now,
        ]);

        $this->notifications()->notifyPersonalCoupon($userId, $couponId, $code, 'Cầu Nguyện', 10, $now);

        return [
            'rarity' => 'rare',
            'title' => 'Voucher giảm 10%',
            'caption' => $code . ' · Hạn dùng đến ' . $now->copy()->addDays($expiryDays)->format('d/m/Y'),
            'image_url' => null,
            'item_id' => null,
            'coupon_id' => $couponId,
            'claim_id' => null,
        ];
    }
}
