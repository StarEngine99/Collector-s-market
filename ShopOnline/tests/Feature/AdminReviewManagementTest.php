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
            $table->text('PhanHoiCuaShop')->nullable();
            $table->timestamp('PhanHoiLuc')->nullable();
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

    public function test_admin_can_reply_to_a_review(): void
    {
        $reviewId = (int) DB::table('product_reviews')->insertGetId([
            'TrangThai' => 'published',
        ]);
        $admin = new class(['HoTen' => 'Quản trị thử nghiệm']) extends User
        {
            public function hasPermission(string $permissionName): bool
            {
                return $permissionName === 'users.manage';
            }
        };

        $this->actingAs($admin)
            ->patch(route('admin.reviews.reply', $reviewId), ['reply' => 'Cảm ơn bạn đã ủng hộ cửa hàng.'])
            ->assertRedirect(route('admin.reviews.index'));

        $this->assertSame(
            'Cảm ơn bạn đã ủng hộ cửa hàng.',
            DB::table('product_reviews')->where('MaDanhGia', $reviewId)->value('PhanHoiCuaShop')
        );
        $this->assertNotNull(DB::table('product_reviews')->where('MaDanhGia', $reviewId)->value('PhanHoiLuc'));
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
                'DuongDan' => 'figure-a',
                'MaSKU' => 'SKU-A',
                'ReviewUserId' => null,
                'HasAvatar' => null,
                'HoTen' => 'Khách hàng',
                'Email' => 'customer@example.com',
                'SoSao' => 5,
                'NoiDung' => 'Đánh giá tốt',
                'PhanHoiCuaShop' => null,
                'TrangThai' => 'published',
                'NgayTao' => '2026-12-05 10:00:00',
            ],
            (object) [
                'MaDanhGia' => 2,
                'TenSanPham' => 'Figure B',
                'DuongDan' => 'figure-b',
                'MaSKU' => 'SKU-B',
                'ReviewUserId' => null,
                'HasAvatar' => null,
                'HoTen' => 'Khách hàng',
                'Email' => 'customer@example.com',
                'SoSao' => 4,
                'NoiDung' => 'Đang ẩn',
                'PhanHoiCuaShop' => null,
                'TrangThai' => 'rejected',
                'NgayTao' => '2026-12-05 09:00:00',
            ],
            (object) [
                'MaDanhGia' => 3,
                'TenSanPham' => 'Figure C',
                'DuongDan' => 'figure-c',
                'MaSKU' => 'SKU-C',
                'ReviewUserId' => null,
                'HasAvatar' => null,
                'HoTen' => 'Khách hàng',
                'Email' => 'customer@example.com',
                'SoSao' => 3,
                'NoiDung' => 'Chờ duyệt',
                'PhanHoiCuaShop' => null,
                'TrangThai' => 'pending',
                'NgayTao' => '2026-12-05 08:00:00',
            ],
        ], 3, 20);

        $this->view('admin.reviews.index', ['reviews' => $reviews])
            ->assertSee('Ẩn')
            ->assertSee('Hiện')
            ->assertSee('Đăng')
            ->assertSee('Xóa')
            ->assertSee('Mở đánh giá')
            ->assertSee('Trả lời đánh giá');
    }
}
