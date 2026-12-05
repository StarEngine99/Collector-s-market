<?php

namespace Tests\Feature;

use App\Services\ReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');

        Schema::create('categories', function (Blueprint $table): void {
            $table->bigIncrements('MaDanhMuc');
            $table->string('TenDanhMuc');
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('MaSanPham');
            $table->unsignedBigInteger('MaDanhMuc');
            $table->string('MaSKU');
            $table->string('TenSanPham');
            $table->unsignedInteger('SoLuongTon');
            $table->string('TrangThai');
            $table->timestamp('NgayXoa')->nullable();
        });
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('MaDonHang');
            $table->string('TrangThai');
            $table->timestamp('DatLuc')->nullable();
            $table->timestamp('NgayTao')->nullable();
            $table->decimal('TongTien', 12, 2);
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->bigIncrements('MaChiTietDonHang');
            $table->unsignedBigInteger('MaDonHang');
            $table->unsignedBigInteger('MaSanPham')->nullable();
            $table->string('TenSanPham');
            $table->string('MaSKU');
            $table->unsignedInteger('SoLuong');
            $table->decimal('ThanhTien', 12, 2);
        });
    }

    public function test_daily_revenue_chart_fills_missing_days_with_zero_without_counting_cancelled_orders(): void
    {
        DB::table('orders')->insert([
            [
                'TrangThai' => 'completed',
                'DatLuc' => '2026-12-01 12:00:00',
                'NgayTao' => '2026-12-01 12:00:00',
                'TongTien' => 100000,
            ],
            [
                'TrangThai' => 'cancelled',
                'DatLuc' => '2026-12-02 12:00:00',
                'NgayTao' => '2026-12-02 12:00:00',
                'TongTien' => 500000,
            ],
            [
                'TrangThai' => 'completed',
                'DatLuc' => '2026-12-03 12:00:00',
                'NgayTao' => '2026-12-03 12:00:00',
                'TongTien' => 50000,
            ],
        ]);

        $report = app(ReportService::class)->getDashboardData([
            'period' => 'daily',
            'from_date' => '2026-12-01',
            'to_date' => '2026-12-03',
            'low_stock_threshold' => 5,
        ]);

        $this->assertSame(
            ['2026-12-01', '2026-12-02', '2026-12-03'],
            $report['revenueSeries']->pluck('nhan_thoi_gian')->all()
        );
        $this->assertSame(
            [100000.0, 0.0, 50000.0],
            $report['revenueSeries']->pluck('doanh_thu')->all()
        );
        $this->assertSame([1, 0, 1], $report['revenueSeries']->pluck('so_don')->all());
        $this->assertSame(150000.0, $report['summary']['tong_doanh_thu']);
        $this->assertSame(2, $report['summary']['tong_don_hoan_thanh']);
    }
}
