<?php

namespace Tests\Feature;

use App\Services\LoyaltyService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoyaltyProgramTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('point_logs');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('users');
        Schema::dropIfExists('tiers');

        Schema::create('tiers', function (Blueprint $table): void {
            $table->bigIncrements('MaHang');
            $table->string('TenHang');
            $table->decimal('MocChiTieu', 14, 2);
            $table->decimal('PhanTramGiam', 5, 2);
            $table->unsignedTinyInteger('ThuTu');
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('MaNguoiDung');
            $table->unsignedBigInteger('MaHang');
            $table->bigInteger('DiemThuong')->default(0);
            $table->decimal('TongChiTieu', 14, 2)->default(0);
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('MaDonHang');
            $table->unsignedBigInteger('MaNguoiDung')->nullable();
            $table->decimal('TongTien', 12, 2);
            $table->unsignedInteger('points_given')->nullable();
            $table->unsignedInteger('points_redeemed')->default(0);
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

        foreach ([
            ['TenHang' => 'Đồng', 'MocChiTieu' => 0, 'PhanTramGiam' => 0, 'ThuTu' => 1],
            ['TenHang' => 'Bạc', 'MocChiTieu' => 2000000, 'PhanTramGiam' => 3, 'ThuTu' => 2],
            ['TenHang' => 'Vàng', 'MocChiTieu' => 5000000, 'PhanTramGiam' => 5, 'ThuTu' => 3],
            ['TenHang' => 'Kim cương', 'MocChiTieu' => 10000000, 'PhanTramGiam' => 8, 'ThuTu' => 4],
        ] as $tier) {
            DB::table('tiers')->insert($tier);
        }
    }

    public function test_order_completion_awards_points_once_and_updates_tier(): void
    {
        $userId = $this->createUser();
        $orderId = (int) DB::table('orders')->insertGetId([
            'MaNguoiDung' => $userId,
            'TongTien' => 2000000,
            'points_given' => null,
            'points_redeemed' => 0,
        ]);
        $service = app(LoyaltyService::class);
        $now = Carbon::now();

        $service->awardCompletedOrder($orderId, $now);
        $service->awardCompletedOrder($orderId, $now);

        $user = DB::table('users')->where('MaNguoiDung', $userId)->first();
        $order = DB::table('orders')->where('MaDonHang', $orderId)->first();
        $this->assertSame(200, (int) $user->DiemThuong);
        $this->assertSame(2000000.0, (float) $user->TongChiTieu);
        $this->assertSame('Bạc', DB::table('tiers')->where('MaHang', $user->MaHang)->value('TenHang'));
        $this->assertSame(200, (int) $order->points_given);
        $this->assertSame(1, DB::table('point_logs')->count());
    }

    public function test_return_reverses_earned_points_and_spending_and_restores_redeemed_points(): void
    {
        $userId = $this->createUser(700, 2000000);
        $orderId = (int) DB::table('orders')->insertGetId([
            'MaNguoiDung' => $userId,
            'TongTien' => 2000000,
            'points_given' => 200,
            'points_redeemed' => 500,
        ]);

        app(LoyaltyService::class)->reverseOrderPoints(
            DB::table('orders')->where('MaDonHang', $orderId)->first(),
            true,
            Carbon::now()
        );

        $user = DB::table('users')->where('MaNguoiDung', $userId)->first();
        $this->assertSame(1000, (int) $user->DiemThuong);
        $this->assertSame(0.0, (float) $user->TongChiTieu);
        $this->assertSame('Đồng', DB::table('tiers')->where('MaHang', $user->MaHang)->value('TenHang'));
        $this->assertSame(2, DB::table('point_logs')->count());
    }

    public function test_cancellation_restores_redeemed_points_without_changing_spending(): void
    {
        $userId = $this->createUser(0, 1500000);
        $orderId = (int) DB::table('orders')->insertGetId([
            'MaNguoiDung' => $userId,
            'TongTien' => 500000,
            'points_given' => null,
            'points_redeemed' => 100,
        ]);

        app(LoyaltyService::class)->reverseOrderPoints(
            DB::table('orders')->where('MaDonHang', $orderId)->first(),
            false,
            Carbon::now()
        );

        $user = DB::table('users')->where('MaNguoiDung', $userId)->first();
        $this->assertSame(100, (int) $user->DiemThuong);
        $this->assertSame(1500000.0, (float) $user->TongChiTieu);
        $this->assertSame('restored_redeemed', DB::table('point_logs')->value('LoaiThayDoi'));
    }

    public function test_redeeming_points_deducts_balance_and_writes_a_log(): void
    {
        $userId = $this->createUser(250);
        $orderId = (int) DB::table('orders')->insertGetId([
            'MaNguoiDung' => $userId,
            'TongTien' => 100000,
            'points_given' => null,
            'points_redeemed' => 25,
        ]);

        app(LoyaltyService::class)->redeemPoints($userId, $orderId, 25, Carbon::now());

        $this->assertSame(225, (int) DB::table('users')->where('MaNguoiDung', $userId)->value('DiemThuong'));
        $this->assertSame(-25, (int) DB::table('point_logs')->value('DiemThayDoi'));
    }

    public function test_editing_tier_thresholds_recalculates_customer_tiers(): void
    {
        $userId = $this->createUser(0, 1500000);
        $tiers = DB::table('tiers')->orderBy('ThuTu')->get();
        $values = $tiers->map(static fn (object $tier): array => [
            'MaHang' => (int) $tier->MaHang,
            'MocChiTieu' => $tier->TenHang === 'Bạc' ? 1000000 : (float) $tier->MocChiTieu,
            'PhanTramGiam' => (float) $tier->PhanTramGiam,
        ])->all();

        app(LoyaltyService::class)->updateTiers($values);

        $tierId = DB::table('users')->where('MaNguoiDung', $userId)->value('MaHang');
        $this->assertSame('Bạc', DB::table('tiers')->where('MaHang', $tierId)->value('TenHang'));
    }

    public function test_checkout_quote_applies_tier_discount_and_limits_points_to_half_the_total(): void
    {
        $quote = app(LoyaltyService::class)->quoteCheckout((object) [
            'TenHang' => 'Vàng',
            'PhanTramGiam' => 5,
            'DiemThuong' => 10000,
        ], 1000000, 100000, 30000, 4400);

        $this->assertSame(50000.0, $quote['tier_discount']);
        $this->assertSame(4400, $quote['max_points']);
        $this->assertSame(440000.0, $quote['points_discount']);
        $this->assertSame(440000.0, $quote['total']);
    }

    private function createUser(int $points = 0, float $totalSpent = 0): int
    {
        $tierId = (int) DB::table('tiers')->where('TenHang', 'Đồng')->value('MaHang');

        return (int) DB::table('users')->insertGetId([
            'MaHang' => $tierId,
            'DiemThuong' => $points,
            'TongChiTieu' => $totalSpent,
        ]);
    }
}
