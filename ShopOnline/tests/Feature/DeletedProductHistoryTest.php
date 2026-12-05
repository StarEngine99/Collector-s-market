<?php

namespace Tests\Feature;

use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class DeletedProductHistoryTest extends TestCase
{
    public function test_deleted_purchased_product_is_kept_in_history_without_a_broken_link(): void
    {
        $response = $this->view('account.index', [
            'user' => (object) [
                'HoTen' => 'Khách hàng thử nghiệm',
                'Email' => 'customer@example.com',
                'SoDienThoai' => '',
            ],
            'avatarUrl' => null,
            'addresses' => collect(),
            'recentOrders' => collect(),
            'favoriteProducts' => collect(),
            'purchasedProducts' => collect([
                (object) [
                    'TenSanPham' => 'Dark Magician',
                    'DuongDan' => 'dark-magician',
                    'TrangThai' => 'hidden',
                    'NgayXoa' => '2026-12-04 10:00:00',
                    'TrangThaiDanhMuc' => 'active',
                    'NgayXoaDanhMuc' => null,
                    'HinhAnh' => 'product-images/123',
                    'SoLuongDaMua' => 1,
                ],
            ]),
            'ownedCoupons' => collect(),
            'reviewedProducts' => collect(),
            'errors' => new ViewErrorBag,
        ]);

        $response->assertSee('Dark Magician')
            ->assertSee('Đã mua 1')
            ->assertSee('Sản phẩm đã ngừng kinh doanh')
            ->assertDontSee(route('products.show', 'dark-magician'), false)
            ->assertDontSee('src="'.asset('product-images/123').'"', false);
    }

    public function test_available_purchased_product_keeps_its_detail_link(): void
    {
        $response = $this->view('account.index', [
            'user' => (object) [
                'HoTen' => 'Khách hàng thử nghiệm',
                'Email' => 'customer@example.com',
                'SoDienThoai' => '',
            ],
            'avatarUrl' => null,
            'addresses' => collect(),
            'recentOrders' => collect(),
            'favoriteProducts' => collect(),
            'purchasedProducts' => collect([
                (object) [
                    'TenSanPham' => 'Sản phẩm còn bán',
                    'DuongDan' => 'san-pham-con-ban',
                    'TrangThai' => 'active',
                    'NgayXoa' => null,
                    'TrangThaiDanhMuc' => 'active',
                    'NgayXoaDanhMuc' => null,
                    'HinhAnh' => null,
                    'SoLuongDaMua' => 1,
                ],
            ]),
            'ownedCoupons' => collect(),
            'reviewedProducts' => collect(),
            'errors' => new ViewErrorBag,
        ]);

        $response->assertSee(route('products.show', 'san-pham-con-ban'), false)
            ->assertDontSee('Sản phẩm đã ngừng kinh doanh');
    }
}
