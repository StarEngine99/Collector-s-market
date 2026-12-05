<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ReviewController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminReviewManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('product_reviews');
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->bigIncrements('MaDanhGia');
            $table->string('TrangThai');
            $table->timestamp('NgayCapNhat')->nullable();
        });
    }

    public function test_admin_can_hide_and_restore_a_review(): void
    {
        $reviewId = (int) DB::table('product_reviews')->insertGetId([
            'TrangThai' => 'published',
        ]);
        $controller = new ReviewController;

        $controller->toggleVisibility($reviewId);
        $this->assertSame('rejected', DB::table('product_reviews')->where('MaDanhGia', $reviewId)->value('TrangThai'));

        $controller->toggleVisibility($reviewId);
        $this->assertSame('published', DB::table('product_reviews')->where('MaDanhGia', $reviewId)->value('TrangThai'));
    }

    public function test_admin_can_permanently_delete_a_review(): void
    {
        $reviewId = (int) DB::table('product_reviews')->insertGetId([
            'TrangThai' => 'published',
        ]);

        (new ReviewController)->destroy($reviewId);

        $this->assertDatabaseMissing('product_reviews', ['MaDanhGia' => $reviewId]);
    }

    public function test_review_list_displays_hide_show_and_delete_controls(): void
    {
        $admin = new class(['HoTen' => 'Quản trị thử nghiệm']) extends User
        {
            public function hasPermission(string $permissionName): bool
            {
                return $permissionName === 'users.manage';
            }
        };
        $this->actingAs($admin);

        $reviews = new LengthAwarePaginator([
            (object) [
                'MaDanhGia' => 1,
                'TenSanPham' => 'Figure A',
                'MaSKU' => 'SKU-A',
                'HoTen' => 'Khách hàng',
                'Email' => 'customer@example.com',
                'SoSao' => 5,
                'NoiDung' => 'Đánh giá tốt',
                'TrangThai' => 'published',
                'NgayTao' => '2026-12-05 10:00:00',
            ],
            (object) [
                'MaDanhGia' => 2,
                'TenSanPham' => 'Figure B',
                'MaSKU' => 'SKU-B',
                'HoTen' => 'Khách hàng',
                'Email' => 'customer@example.com',
                'SoSao' => 4,
                'NoiDung' => 'Đang ẩn',
                'TrangThai' => 'rejected',
                'NgayTao' => '2026-12-05 09:00:00',
            ],
            (object) [
                'MaDanhGia' => 3,
                'TenSanPham' => 'Figure C',
                'MaSKU' => 'SKU-C',
                'HoTen' => 'Khách hàng',
                'Email' => 'customer@example.com',
                'SoSao' => 3,
                'NoiDung' => 'Chờ duyệt',
                'TrangThai' => 'pending',
                'NgayTao' => '2026-12-05 08:00:00',
            ],
        ], 3, 20);

        $this->view('admin.reviews.index', ['reviews' => $reviews])
            ->assertSee('Ẩn')
            ->assertSee('Hiện')
            ->assertSee('Đăng')
            ->assertSee('Xóa');
    }
}
