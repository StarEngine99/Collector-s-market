<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WishlistNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('wishlist_alerts');
        Schema::dropIfExists('wishlists');
        Schema::create('wishlists', function (Blueprint $table): void {
            $table->bigIncrements('MaYeuThich');
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaSanPham');
            $table->boolean('ThongBaoHetHang')->default(true);
            $table->boolean('ThongBaoGiamGia')->default(true);
            $table->decimal('GiaMongMuon', 12, 2)->nullable();
            $table->timestamp('NgayTao')->nullable();
        });
        Schema::create('wishlist_alerts', function (Blueprint $table): void {
            $table->bigIncrements('MaThongBao');
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaSanPham');
            $table->string('LoaiThongBao', 30);
            $table->string('NoiDung', 255);
            $table->timestamp('DaDocLuc')->nullable();
            $table->timestamp('NgayTao')->nullable();
        });
    }

    public function test_wishlist_can_store_restock_and_desired_price_settings(): void
    {
        DB::table('wishlists')->insert([
            'MaNguoiDung' => 10,
            'MaSanPham' => 20,
            'ThongBaoHetHang' => true,
            'ThongBaoGiamGia' => true,
            'GiaMongMuon' => 750000,
            'NgayTao' => Carbon::now(),
        ]);

        $wishlist = DB::table('wishlists')->first();

        $this->assertSame(750000.0, (float) $wishlist->GiaMongMuon);
        $this->assertSame(1, (int) $wishlist->ThongBaoHetHang);
        $this->assertSame(1, (int) $wishlist->ThongBaoGiamGia);
    }

    public function test_wishlist_alert_can_be_marked_read(): void
    {
        DB::table('wishlist_alerts')->insert([
            'MaNguoiDung' => 10,
            'MaSanPham' => 20,
            'LoaiThongBao' => 'restock',
            'NoiDung' => 'Sản phẩm đã trở lại có hàng.',
            'NgayTao' => Carbon::now(),
        ]);

        DB::table('wishlist_alerts')
            ->where('MaNguoiDung', 10)
            ->whereNull('DaDocLuc')
            ->update(['DaDocLuc' => Carbon::now()]);

        $this->assertNotNull(DB::table('wishlist_alerts')->value('DaDocLuc'));
    }
}
