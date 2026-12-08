<?php
// Kiểm thử luật bảo hiểm, lượt quay, đổi điểm và tồn kho Cầu Nguyện.

namespace Tests\Feature;

use App\Services\WishService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class WishServiceTest extends TestCase
{
    private int $userId;
    private int $itemId;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-09 12:00:00');

        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('MaNguoiDung');
            $table->string('HoTen');
            $table->string('Email')->unique();
            $table->bigInteger('DiemThuong')->default(0);
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('MaSanPham');
            $table->string('TenSanPham');
            $table->string('DuongDan');
            $table->string('TrangThai')->default('active');
            $table->timestamp('NgayXoa')->nullable();
        });
        Schema::create('product_images', function (Blueprint $table): void {
            $table->bigIncrements('MaHinhAnh');
            $table->unsignedBigInteger('MaSanPham');
            $table->string('DuongDanHinhAnh');
            $table->unsignedInteger('ThuTuSapXep')->default(0);
        });
        Schema::create('coupons', function (Blueprint $table): void {
            $table->bigIncrements('MaPhieuGiamGia');
            $table->string('MaUuDai')->unique();
            $table->string('LoaiPhieu');
            $table->string('LoaiGiamGia');
            $table->decimal('GiaTriGiam', 12, 2);
            $table->decimal('DonHangToiThieu', 12, 2)->default(0);
            $table->unsignedInteger('SoLanSuDungToiDa')->nullable();
            $table->unsignedInteger('SoLanSuDungToiDaMoiNguoi')->nullable();
            $table->unsignedInteger('SoLanDaSuDung')->default(0);
            $table->dateTime('BatDauLuc');
            $table->dateTime('KetThucLuc');
            $table->string('TrangThai')->default('active');
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('MaDonHang');
            $table->unsignedBigInteger('MaNguoiDung')->nullable();
            $table->decimal('TongTien', 12, 2);
            $table->string('TrangThai');
        });
        Schema::create('coupon_redemptions', function (Blueprint $table): void {
            $table->bigIncrements('MaLuotSuDung');
            $table->unsignedBigInteger('MaPhieuGiamGia');
            $table->unsignedBigInteger('MaNguoiDung')->nullable();
            $table->unsignedBigInteger('MaDonHang');
        });
        Schema::create('point_logs', function (Blueprint $table): void {
            $table->bigIncrements('MaLog');
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaDonHang')->nullable();
            $table->string('LoaiThayDoi');
            $table->bigInteger('DiemThayDoi');
            $table->bigInteger('SoDuSauThayDoi');
            $table->string('GhiChu')->nullable();
            $table->timestamp('NgayTao')->nullable();
        });
        Schema::create('raffle_campaigns', function (Blueprint $table): void {
            $table->bigIncrements('MaRaffle');
            $table->string('TieuDe');
        });
        Schema::create('raffle_entries', function (Blueprint $table): void {
            $table->bigIncrements('MaThamGia');
            $table->unsignedBigInteger('MaRaffle');
        });
        DB::table('raffle_campaigns')->insert(['TieuDe' => 'Lịch sử raffle cũ']);
        DB::table('raffle_entries')->insert(['MaRaffle' => 1]);

        $migration = require database_path('migrations/2026_12_09_000001_replace_raffles_with_wish.php');
        $migration->up();
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->userId = (int) DB::table('users')->insertGetId([
            'HoTen' => 'Người chơi',
            'Email' => 'wish-player@example.test',
            'DiemThuong' => 1600,
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);
        $productId = (int) DB::table('products')->insertGetId([
            'TenSanPham' => 'Mô hình đặc biệt',
            'DuongDan' => 'mo-hinh-dac-biet',
            'TrangThai' => 'active',
        ]);
        DB::table('product_images')->insert([
            'MaSanPham' => $productId,
            'DuongDanHinhAnh' => 'images/reward.png',
            'ThuTuSapXep' => 0,
        ]);
        $this->itemId = (int) DB::table('wish_items')->insertGetId([
            'MaSanPham' => $productId,
            'SoLuongTon' => 20,
            'TrangThai' => 'active',
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_hundredth_draw_is_guaranteed_special_and_resets_pity(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 0, 'rare_percent' => 100]);
        DB::table('wish_pity')->insert([
            'MaNguoiDung' => $this->userId,
            'SoLuotCoSan' => 1,
            'SoLuotChuaTrungDacBiet' => 99,
        ]);
        $this->grantLedgerSpin($now);

        $result = app(WishService::class)->draw($this->userId, 1, $now);

        $this->assertSame('special', $result['results'][0]['rarity']);
        $this->assertSame(100, $result['results'][0]['pity_step']);
        $this->assertSame(0, (int) DB::table('wish_pity')->where('MaNguoiDung', $this->userId)->value('SoLuotChuaTrungDacBiet'));
        $this->assertSame(19, (int) DB::table('wish_items')->where('MaWishItem', $this->itemId)->value('SoLuongTon'));
        $this->assertSame(1, DB::table('wish_claims')->where('MaNguoiDung', $this->userId)->count());
    }

    public function test_migration_archives_old_raffle_tables_without_losing_records(): void
    {
        $this->assertFalse(Schema::hasTable('raffle_campaigns'));
        $this->assertFalse(Schema::hasTable('raffle_entries'));
        $this->assertSame('Lịch sử raffle cũ', DB::table('archived_raffle_campaigns')->value('TieuDe'));
        $this->assertSame(1, DB::table('archived_raffle_entries')->count());
    }

    public function test_a_natural_special_win_also_resets_pity(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 100, 'rare_percent' => 0]);
        DB::table('wish_pity')->insert([
            'MaNguoiDung' => $this->userId,
            'SoLuotCoSan' => 1,
            'SoLuotChuaTrungDacBiet' => 24,
        ]);
        $this->grantLedgerSpin($now);

        $result = app(WishService::class)->draw($this->userId, 1, $now);

        $this->assertSame('special', $result['results'][0]['rarity']);
        $this->assertSame(25, $result['results'][0]['pity_step']);
        $this->assertSame(0, (int) DB::table('wish_pity')->where('MaNguoiDung', $this->userId)->value('SoLuotChuaTrungDacBiet'));
    }

    public function test_a_ten_draw_batch_always_contains_rare_or_better(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 0, 'rare_percent' => 0]);
        DB::table('wish_pity')->insert([
            'MaNguoiDung' => $this->userId,
            'SoLuotCoSan' => 10,
            'SoLuotChuaTrungDacBiet' => 0,
        ]);
        $this->grantLedgerSpin($now, 10);

        $result = app(WishService::class)->draw($this->userId, 10, $now);

        $this->assertSame('rare', $result['results'][9]['rarity']);
        $this->assertSame(1, DB::table('wish_history')->where('HangThuong', 'rare')->count());
        $this->assertSame(1, DB::table('user_coupons')->where('MaNguoiDung', $this->userId)->count());
    }

    public function test_rare_voucher_is_private_to_the_user_who_won_it(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 0, 'rare_percent' => 100]);
        DB::table('wish_pity')->insert([
            'MaNguoiDung' => $this->userId,
            'SoLuotCoSan' => 1,
            'SoLuotChuaTrungDacBiet' => 0,
        ]);
        $this->grantLedgerSpin($now);
        $otherUserId = (int) DB::table('users')->insertGetId([
            'HoTen' => 'Người khác',
            'Email' => 'wish-other@example.test',
            'DiemThuong' => 0,
        ]);
        $code = app(WishService::class)->draw($this->userId, 1, $now)['results'][0]['caption'];
        $couponCode = explode(' · ', $code)[0];
        $coupons = app(\App\Services\CouponManagementService::class);

        $this->assertTrue($coupons->validateAndCalculateDiscount($couponCode, 100000, $this->userId, 'san_pham')['valid']);
        $this->assertFalse($coupons->validateAndCalculateDiscount($couponCode, 100000, $otherUserId, 'san_pham')['valid']);
        $this->assertFalse($coupons->validateAndCalculateDiscount($couponCode, 100000, null, 'san_pham')['valid']);
    }

    public function test_point_exchange_debits_once_and_empty_balance_cannot_draw(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 0, 'rare_percent' => 0]);

        $pointsSpent = app(WishService::class)->exchangePoints($this->userId, 2, $now);

        $this->assertSame(320, $pointsSpent);
        $this->assertSame(1280, (int) DB::table('users')->where('MaNguoiDung', $this->userId)->value('DiemThuong'));
        $this->assertSame(2, (int) DB::table('wish_pity')->where('MaNguoiDung', $this->userId)->value('SoLuotCoSan'));
        $this->assertDatabaseHas('point_logs', [
            'MaNguoiDung' => $this->userId,
            'MaDonHang' => null,
            'DiemThayDoi' => -320,
        ]);

        app(WishService::class)->draw($this->userId, 1, $now);
        app(WishService::class)->draw($this->userId, 1, $now);
        $this->expectException(RuntimeException::class);
        app(WishService::class)->draw($this->userId, 1, $now);
    }

    public function test_single_draws_can_continue_until_all_granted_spins_are_used(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 0, 'rare_percent' => 0]);
        DB::table('wish_pity')->insert([
            'MaNguoiDung' => $this->userId,
            'SoLuotCoSan' => 12,
            'SoLuotChuaTrungDacBiet' => 0,
        ]);
        $this->grantLedgerSpin($now, 12);

        for ($draw = 0; $draw < 12; $draw++) {
            $result = app(WishService::class)->draw($this->userId, 1, $now);
            $this->assertSame(11 - $draw, $result['spins_remaining']);
        }

        $this->assertSame(12, DB::table('wish_history')->count());
        $this->expectException(RuntimeException::class);
        app(WishService::class)->draw($this->userId, 1, $now);
    }

    public function test_draw_can_atomically_exchange_points_for_missing_spins(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 0, 'rare_percent' => 0]);
        DB::table('wish_pity')->insert([
            'MaNguoiDung' => $this->userId,
            'SoLuotCoSan' => 2,
            'SoLuotChuaTrungDacBiet' => 0,
        ]);
        DB::table('wish_spin_grants')->insert([
            'MaNguoiDung' => $this->userId,
            'LoaiNguon' => 'daily_login',
            'MaNguon' => '2026-12-09',
            'SoLuotDuocCap' => 2,
            'SoLuotConLai' => 2,
            'SoLuotThuHoi' => 0,
            'NgayTao' => $now,
        ]);

        $result = app(WishService::class)->draw($this->userId, 10, $now, true);

        $this->assertSame(0, $result['spins_remaining']);
        $this->assertSame(320, $result['points_remaining']);
        $this->assertSame(320, (int) DB::table('users')->where('MaNguoiDung', $this->userId)->value('DiemThuong'));
        $this->assertSame(10, DB::table('wish_history')->count());
        $this->assertDatabaseHas('point_logs', [
            'MaNguoiDung' => $this->userId,
            'MaDonHang' => null,
            'DiemThayDoi' => -1280,
        ]);
        $this->assertDatabaseHas('wish_spin_grants', [
            'MaNguoiDung' => $this->userId,
            'LoaiNguon' => 'points',
            'SoLuotDuocCap' => 8,
            'SoLuotConLai' => 0,
        ]);
    }

    public function test_auto_exchange_does_not_charge_or_grant_spins_when_points_are_insufficient(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        DB::table('users')->where('MaNguoiDung', $this->userId)->update(['DiemThuong' => 159]);

        try {
            app(WishService::class)->draw($this->userId, 1, $now, true);
            $this->fail('Expected point redemption to fail.');
        } catch (RuntimeException) {
            // Insufficient points must leave the account and draw ledger untouched.
        }

        $this->assertSame(159, (int) DB::table('users')->where('MaNguoiDung', $this->userId)->value('DiemThuong'));
        $this->assertSame(0, DB::table('wish_history')->count());
        $this->assertSame(0, DB::table('wish_spin_grants')->count());
        $this->assertSame(0, DB::table('point_logs')->count());
    }

    public function test_daily_login_spin_is_granted_only_once_per_local_date(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');

        $this->assertSame(1, app(WishService::class)->grantDailyLoginSpin($this->userId, $now));
        $this->assertSame(0, app(WishService::class)->grantDailyLoginSpin($this->userId, $now));
        $this->assertSame(1, (int) DB::table('wish_pity')->where('MaNguoiDung', $this->userId)->value('SoLuotCoSan'));
    }

    public function test_spent_order_spins_are_not_granted_twice_and_unused_spins_are_revoked_on_return(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['completed_order_spins' => 3]);
        $orderId = (int) DB::table('orders')->insertGetId([
            'MaNguoiDung' => $this->userId,
            'TongTien' => 20000,
            'TrangThai' => 'processing',
        ]);

        $this->assertSame(0, app(WishService::class)->grantCompletedOrderSpins($orderId, $now));
        DB::table('orders')->where('MaDonHang', $orderId)->update(['TrangThai' => 'completed']);
        $this->assertSame(3, app(WishService::class)->grantCompletedOrderSpins($orderId, $now));
        $this->assertSame(0, app(WishService::class)->grantCompletedOrderSpins($orderId, $now));
        app(WishService::class)->draw($this->userId, 1, $now);
        $this->assertSame(2, app(WishService::class)->revokeUnusedOrderSpins($orderId, $now));
        $this->assertSame(0, (int) DB::table('wish_pity')->where('MaNguoiDung', $this->userId)->value('SoLuotCoSan'));
        $this->assertSame(2, (int) DB::table('wish_spin_grants')->where('LoaiNguon', 'order')->value('SoLuotThuHoi'));
    }

    public function test_exhausted_special_inventory_is_excluded_from_pool(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 100, 'rare_percent' => 0]);
        DB::table('wish_items')->where('MaWishItem', $this->itemId)->update(['SoLuongTon' => 0]);
        DB::table('wish_pity')->insert([
            'MaNguoiDung' => $this->userId,
            'SoLuotCoSan' => 1,
            'SoLuotChuaTrungDacBiet' => 0,
        ]);
        $this->grantLedgerSpin($now);

        $result = app(WishService::class)->draw($this->userId, 1, $now);

        $this->assertSame('common', $result['results'][0]['rarity']);
        $this->assertSame(0, DB::table('wish_history')->where('HangThuong', 'special')->count());
    }

    public function test_pity_draw_with_no_special_inventory_rolls_back_the_spin_and_counter(): void
    {
        $now = Carbon::parse('2026-12-09 12:00:00');
        $this->configure(['special_percent' => 0, 'rare_percent' => 0]);
        DB::table('wish_items')->where('MaWishItem', $this->itemId)->update(['SoLuongTon' => 0]);
        DB::table('wish_pity')->insert([
            'MaNguoiDung' => $this->userId,
            'SoLuotCoSan' => 1,
            'SoLuotChuaTrungDacBiet' => 99,
        ]);
        $this->grantLedgerSpin($now);

        try {
            app(WishService::class)->draw($this->userId, 1, $now);
            $this->fail('A pity draw must wait for an available special reward.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('hết tồn kho', $exception->getMessage());
        }

        $this->assertSame(1, (int) DB::table('wish_pity')->where('MaNguoiDung', $this->userId)->value('SoLuotCoSan'));
        $this->assertSame(99, (int) DB::table('wish_pity')->where('MaNguoiDung', $this->userId)->value('SoLuotChuaTrungDacBiet'));
        $this->assertSame(1, (int) DB::table('wish_spin_grants')->where('MaNguoiDung', $this->userId)->value('SoLuotConLai'));
        $this->assertSame(0, DB::table('wish_history')->count());
    }

    private function configure(array $values): void
    {
        app(WishService::class)->updateSettings(array_merge([
            'points_per_spin' => 160,
            'special_percent' => 1,
            'rare_percent' => 15,
            'pity_threshold' => 100,
            'rare_expiry_days' => 30,
            'daily_login_spins' => 1,
            'completed_order_spins' => 1,
        ], $values), Carbon::parse('2026-12-09 12:00:00'));
    }

    private function grantLedgerSpin(Carbon $now, int $quantity = 1): void
    {
        DB::table('wish_spin_grants')->insert([
            'MaNguoiDung' => $this->userId,
            'LoaiNguon' => 'daily',
            'MaNguon' => $now->toDateString(),
            'SoLuotDuocCap' => $quantity,
            'SoLuotConLai' => $quantity,
            'SoLuotThuHoi' => 0,
            'NgayTao' => $now,
        ]);
    }
}
