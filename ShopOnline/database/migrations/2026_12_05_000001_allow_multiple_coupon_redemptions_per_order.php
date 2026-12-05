<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupon_redemptions', function (Blueprint $table): void {
            $table->dropUnique('coupon_redemptions_order_unique');
            $table->unique(
                ['MaDonHang', 'MaPhieuGiamGia'],
                'coupon_redemptions_order_coupon_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('coupon_redemptions', function (Blueprint $table): void {
            $table->dropUnique('coupon_redemptions_order_coupon_unique');
            $table->unique('MaDonHang', 'coupon_redemptions_order_unique');
        });
    }
};
