<?php

namespace Tests\Feature;

use App\Support\OrderStatus;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AccountOrderStatusDisplayTest extends TestCase
{
    public function test_order_history_shows_visible_badges_for_completed_and_cancelled_orders(): void
    {
        $orders = new LengthAwarePaginator([
            (object) [
                'SoDonHang' => 'DH-20261205-ABC123',
                'NgayTao' => '2026-12-05 10:00:00',
                'TenNguoiNhan' => 'Khách hàng thử nghiệm',
                'SoDienThoaiNhan' => '0900000000',
                'PhuongThucThanhToan' => OrderStatus::PAYMENT_METHOD_COD,
                'TrangThaiThanhToan' => OrderStatus::PAYMENT_STATUS_PENDING,
                'TongThanhToan' => 100000,
                'TrangThai' => OrderStatus::COMPLETED,
            ],
            (object) [
                'SoDonHang' => 'DH-20261205-DEF456',
                'NgayTao' => '2026-12-05 09:00:00',
                'TenNguoiNhan' => 'Khách hàng thử nghiệm',
                'SoDienThoaiNhan' => '0900000000',
                'PhuongThucThanhToan' => OrderStatus::PAYMENT_METHOD_COD,
                'TrangThaiThanhToan' => OrderStatus::PAYMENT_STATUS_PENDING,
                'TongThanhToan' => 100000,
                'TrangThai' => OrderStatus::CANCELLED,
            ],
        ], 2, 10);

        $this->view('account.orders.index', [
            'orders' => $orders,
            'status' => '',
            'statusLabels' => OrderStatus::labels(),
            'errors' => new ViewErrorBag,
        ])
            ->assertSee('class="badge bg-success"', false)
            ->assertSee('class="badge bg-danger"', false)
            ->assertDontSee('bg-bg-success')
            ->assertDontSee('bg-bg-danger');
    }
}
