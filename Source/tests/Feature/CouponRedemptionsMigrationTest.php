<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CouponRedemptionsMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('orders');
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('MaDonHang');
        });
        Schema::create('coupon_redemptions', function (Blueprint $table): void {
            $table->bigIncrements('MaLuotSuDung');
            $table->unsignedBigInteger('MaPhieuGiamGia');
            $table->unsignedBigInteger('MaNguoiDung')->nullable();
            $table->unsignedBigInteger('MaDonHang');
            $table->decimal('TienGiam', 12, 2);
            $table->timestamp('SuDungLuc')->useCurrent();
            $table->unique('MaDonHang', 'coupon_redemptions_order_unique');
            $table->foreign('MaDonHang', 'coupon_redemptions_order_fk')
                ->references('MaDonHang')
                ->on('orders')
                ->cascadeOnDelete();
        });
        DB::table('orders')->insert(['MaDonHang' => 12]);
    }

    public function test_it_allows_different_coupons_for_one_order_but_prevents_duplicate_redemptions(): void
    {
        $migration = require database_path(
            'migrations/2026_12_05_000001_allow_multiple_coupon_redemptions_per_order.php'
        );
        $migration->up();

        DB::table('coupon_redemptions')->insert([
            'MaPhieuGiamGia' => 4,
            'MaNguoiDung' => 61,
            'MaDonHang' => 12,
            'TienGiam' => 6000000,
        ]);
        DB::table('coupon_redemptions')->insert([
            'MaPhieuGiamGia' => 5,
            'MaNguoiDung' => 61,
            'MaDonHang' => 12,
            'TienGiam' => 30000,
        ]);

        $this->assertSame(2, DB::table('coupon_redemptions')->where('MaDonHang', 12)->count());

        $this->expectException(QueryException::class);
        DB::table('coupon_redemptions')->insert([
            'MaPhieuGiamGia' => 5,
            'MaNguoiDung' => 61,
            'MaDonHang' => 12,
            'TienGiam' => 30000,
        ]);
    }
}
