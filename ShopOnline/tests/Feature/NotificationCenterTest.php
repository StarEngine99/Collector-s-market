<?php
// Kiểm thử hệ thống thông báo hợp nhất: sản phẩm mới, trạng thái đơn, banner gacha, sự kiện, phiếu mã giảm giá và đánh dấu đã đọc.

namespace Tests\Feature;

use App\Models\User;
use App\Services\BannerManagementService;
use App\Services\CouponManagementService;
use App\Services\NotificationService;
use App\Services\OrderManagementService;
use App\Services\PostManagementService;
use App\Services\ProductManagementService;
use App\Services\PromotionManagementService;
use App\Services\SePayWebhookService;
use App\Services\WishService;
use App\Support\OrderStatus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    private User $customer;
    private User $otherCustomer;
    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-09 12:00:00');
        $this->createSchema();

        $now = Carbon::now();
        DB::table('tiers')->insert([
            'MaHang' => 1,
            'TenHang' => 'Thành viên',
            'ChiTieuToiThieu' => 0,
            'PhanTramGiam' => 0,
        ]);

        $this->categoryId = (int) DB::table('categories')->insertGetId([
            'TenDanhMuc' => 'Mô hình',
            'DuongDan' => 'mo-hinh',
            'ThuTuSapXep' => 1,
            'TrangThai' => 'active',
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        $customerId = (int) DB::table('users')->insertGetId([
            'HoTen' => 'Khách Hàng A',
            'Email' => 'khach-a@example.test',
            'MatKhau' => Hash::make('Password123'),
            'TrangThai' => 'active',
            'MaHang' => 1,
            'DiemThuong' => 0,
            'TongChiTieu' => 0,
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        $otherId = (int) DB::table('users')->insertGetId([
            'HoTen' => 'Khách Hàng B',
            'Email' => 'khach-b@example.test',
            'MatKhau' => Hash::make('Password123'),
            'TrangThai' => 'active',
            'MaHang' => 1,
            'DiemThuong' => 0,
            'TongChiTieu' => 0,
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        $this->customer = User::query()->findOrFail($customerId);
        $this->otherCustomer = User::query()->findOrFail($otherId);
    }

    public function test_new_product_creates_broadcast_notification_and_opens_product_page(): void
    {
        /** @var ProductManagementService $productService */
        $productService = app(ProductManagementService::class);
        $productId = $productService->create([
            'MaDanhMuc' => $this->categoryId,
            'MaSKU' => 'FIG-NEW-01',
            'TenSanPham' => 'Figure Saber Lily',
            'MoTa' => 'Mô hình chính hãng',
            'Gia' => 1500000,
            'SoLuongTon' => 5,
            'TrangThai' => 'active',
            'NoiBat' => true,
        ], [], null);

        $notice = DB::table('notifications')
            ->where('LoaiThongBao', 'new_product')
            ->where('MaDoiTuong', $productId)
            ->first();

        $this->assertNotNull($notice);
        $this->assertNull($notice->MaNguoiDung);
        $this->assertStringContainsString('Figure Saber Lily', $notice->NoiDung);
        $this->assertStringStartsWith('/san-pham/', (string) $notice->DuongDanDich);

        $response = $this->actingAs($this->customer)->get(route('notifications.open', $notice->MaThongBao));
        $response->assertRedirect($notice->DuongDanDich);

        $this->assertDatabaseHas('notification_reads', [
            'MaThongBao' => $notice->MaThongBao,
            'MaNguoiDung' => $this->customer->MaNguoiDung,
        ]);
    }

    public function test_order_status_and_sepay_payment_notify_only_order_owner(): void
    {
        $now = Carbon::now();
        $orderId = (int) DB::table('orders')->insertGetId([
            'MaNguoiDung' => $this->customer->MaNguoiDung,
            'SoDonHang' => 'DH-20261209-ABC123',
            'TrangThai' => OrderStatus::PREPARING,
            'TenNguoiNhan' => 'Khách Hàng A',
            'SoDienThoaiNguoiNhan' => '0900000001',
            'DiaChiGiaoHang' => '123 Đường A',
            'TamTinh' => 500000,
            'TienGiam' => 0,
            'PhiVanChuyen' => 0,
            'TongTien' => 500000,
            'DatLuc' => $now,
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        DB::table('payments')->insert([
            'MaDonHang' => $orderId,
            'PhuongThuc' => OrderStatus::PAYMENT_METHOD_BANK_TRANSFER,
            'TrangThai' => OrderStatus::PAYMENT_STATUS_PENDING,
            'SoTien' => 500000,
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        /** @var OrderManagementService $orderService */
        $orderService = app(OrderManagementService::class);
        $result = $orderService->updateOrderStatus($orderId, OrderStatus::SHIPPING);
        $this->assertSame('ok', $result['status']);

        config()->set('storefront.bank_transfer', [
            'bank_name' => 'MB Bank',
            'bank_bin' => '970422',
            'account_number' => '0123456789',
            'account_holder' => 'CHU SHOP',
            'branch' => 'HCM',
        ]);

        /** @var SePayWebhookService $sepay */
        $sepay = app(SePayWebhookService::class);
        $webhookResult = $sepay->process([
            'id' => 998877,
            'transferType' => 'in',
            'accountNumber' => '0123456789',
            'transferAmount' => 500000,
            'content' => 'Thanh toan DH-20261209-ABC123',
        ]);
        $this->assertSame('processed', $webhookResult);

        /** @var NotificationService $notifications */
        $notifications = app(NotificationService::class);
        $ownerNotices = $notifications->latestForUser($this->customer->MaNguoiDung, NotificationService::CATEGORY_ORDER, 10);
        $otherNotices = $notifications->latestForUser($this->otherCustomer->MaNguoiDung, NotificationService::CATEGORY_ORDER, 10);

        $this->assertCount(2, $ownerNotices);
        $this->assertCount(0, $otherNotices);
        $this->assertStringContainsString('Đang giao hàng', $ownerNotices->pluck('NoiDung')->implode(' '));
        $this->assertStringContainsString('thanh toán', $ownerNotices->pluck('NoiDung')->implode(' '));
    }

    public function test_gacha_new_pool_item_and_claim_update_create_notifications(): void
    {
        $now = Carbon::now();
        $productId = (int) DB::table('products')->insertGetId([
            'MaDanhMuc' => $this->categoryId,
            'MaSKU' => 'GACHA-01',
            'TenSanPham' => 'Figure Raiden Shogun',
            'DuongDan' => 'figure-raiden-shogun',
            'Gia' => 2500000,
            'SoLuongTon' => 2,
            'TrangThai' => 'active',
            'NgayDang' => $now,
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        /** @var WishService $wishService */
        $wishService = app(WishService::class);
        $wishService->createPoolItem($productId, 2, $now);

        $gachaNotice = DB::table('notifications')
            ->where('LoaiThongBao', 'gacha_item')
            ->where('MaDoiTuong', $productId)
            ->first();

        $this->assertNotNull($gachaNotice);
        $this->assertNull($gachaNotice->MaNguoiDung);
        $this->assertStringContainsString('Figure Raiden Shogun', $gachaNotice->NoiDung);
        $this->assertSame('/wish', $gachaNotice->DuongDanDich);

        $itemId = (int) DB::table('wish_items')->where('MaSanPham', $productId)->value('MaWishItem');
        $historyId = (int) DB::table('wish_history')->insertGetId([
            'MaNguoiDung' => $this->customer->MaNguoiDung,
            'MaWishItem' => $itemId,
            'MaNhomQuay' => 'batch-1',
            'LuotTrongNhom' => 1,
            'HangThuong' => 'special',
            'TenPhanThuong' => 'Figure Raiden Shogun',
            'SoThuTuPity' => 1,
            'NgayQuay' => $now,
        ]);
        $claimId = (int) DB::table('wish_claims')->insertGetId([
            'MaNguoiDung' => $this->customer->MaNguoiDung,
            'MaWishHistory' => $historyId,
            'MaWishItem' => $itemId,
            'TrangThai' => 'pending',
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        $wishService->updateClaimStatus($claimId, 1, ['TrangThai' => 'approved'], $now);

        $claimNotice = DB::table('notifications')
            ->where('LoaiThongBao', 'wish_claim')
            ->where('MaNguoiDung', $this->customer->MaNguoiDung)
            ->first();

        $this->assertNotNull($claimNotice);
        $this->assertStringContainsString('Đã duyệt', $claimNotice->NoiDung);
    }

    public function test_events_promotions_banners_and_coupons_create_notifications_and_render_pages(): void
    {
        $now = Carbon::now();

        /** @var PromotionManagementService $promotionService */
        $promotionService = app(PromotionManagementService::class);
        $promotionService->create([
            'TenKhuyenMai' => 'Lễ hội Figure Cuối Năm',
            'MoTa' => 'Giảm sâu cho các mẫu figure chính hãng.',
            'LoaiGiamGia' => 'percent',
            'GiaTriGiam' => 20,
            'BatDauLuc' => $now->copy()->subHour()->format('Y-m-d H:i:s'),
            'KetThucLuc' => $now->copy()->addDays(5)->format('Y-m-d H:i:s'),
            'TrangThai' => 'active',
            'san_pham_ids' => [],
        ]);

        /** @var PostManagementService $postService */
        $postService = app(PostManagementService::class);
        $postService->create([
            'TieuDe' => 'Giải đấu Thẻ bài Mùa Đông',
            'DuongDan' => 'giai-dau-the-bai-mua-dong',
            'NoiDung' => 'Thông tin chi tiết về giải đấu thẻ bài tại cửa hàng.',
            'TrangThai' => 'published',
            'NgayDang' => $now->format('Y-m-d H:i:s'),
        ], $this->customer->MaNguoiDung);

        $bannerId = (int) DB::table('banners')->insertGetId([
            'MaNguoiQuanLy' => $this->customer->MaNguoiDung,
            'TieuDe' => 'Banner Khai Trương Gian Hàng Mới',
            'DuongDanHinhAnh' => 'storage/banners/demo.jpg',
            'DuongDanDich' => '/su-kien',
            'ThuTuSapXep' => 1,
            'TrangThai' => 'inactive',
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);

        /** @var BannerManagementService $bannerService */
        $bannerService = app(BannerManagementService::class);
        $bannerService->update($bannerId, [
            'TieuDe' => 'Banner Khai Trương Gian Hàng Mới',
            'DuongDanDich' => '/su-kien',
            'ThuTuSapXep' => 1,
            'TrangThai' => 'active',
        ]);

        /** @var CouponManagementService $couponService */
        $couponService = app(CouponManagementService::class);
        $couponService->create([
            'MaUuDai' => 'SUKIEN50K',
            'LoaiPhieu' => 'san_pham',
            'LoaiGiamGia' => 'fixed',
            'GiaTriGiam' => 50000,
            'DonHangToiThieu' => 300000,
            'BatDauLuc' => $now->copy()->subHour()->format('Y-m-d H:i:s'),
            'KetThucLuc' => $now->copy()->addDays(10)->format('Y-m-d H:i:s'),
            'TrangThai' => 'active',
        ]);

        $this->assertSame(3, DB::table('notifications')->where('LoaiThongBao', 'event')->count());
        $this->assertSame(1, DB::table('notifications')->where('LoaiThongBao', 'coupon')->count());

        $bellPage = $this->actingAs($this->customer)->get(route('notifications.index'));
        $bellPage->assertOk();
        $bellPage->assertSee('id="wishlistNotificationBubble"', false);
        $bellPage->assertSee('data-notification-filter="gacha"', false);
        $bellPage->assertSee('Lễ hội Figure Cuối Năm');
        $bellPage->assertSee('Giải đấu Thẻ bài Mùa Đông');
        $bellPage->assertSee('Banner Khai Trương Gian Hàng Mới');
        $bellPage->assertSee('SUKIEN50K');

        $eventFilter = $this->actingAs($this->customer)->get(route('notifications.index', ['category' => 'coupon']));
        $eventFilter->assertOk();
        $eventFilter->assertSee('SUKIEN50K');

        $mainHtml = explode('</main>', explode('<main', $eventFilter->getContent())[1] ?? '')[0] ?? '';
        $this->assertStringContainsString('SUKIEN50K', $mainHtml);
        $this->assertStringNotContainsString('Lễ hội Figure Cuối Năm', $mainHtml);

        $eventsPage = $this->get(route('events.index'));
        $eventsPage->assertOk();
        $eventsPage->assertSee('Lễ hội Figure Cuối Năm');
        $eventsPage->assertSee('Giải đấu Thẻ bài Mùa Đông');

        $eventDetail = $this->get(route('events.show', 'giai-dau-the-bai-mua-dong'));
        $eventDetail->assertOk();
        $eventDetail->assertSee('Thông tin chi tiết về giải đấu thẻ bài tại cửa hàng.');

        $markAll = $this->actingAs($this->customer)->patch(route('notifications.read-all'));
        $markAll->assertRedirect();

        /** @var NotificationService $notifications */
        $notifications = app(NotificationService::class);
        $this->assertSame(0, $notifications->unreadCount($this->customer->MaNguoiDung));
        $this->assertSame(4, $notifications->unreadCount($this->otherCustomer->MaNguoiDung));
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('MaNguoiDung');
            $table->string('HoTen');
            $table->string('Email')->unique();
            $table->string('SoDienThoai')->nullable();
            $table->string('MatKhau');
            $table->string('TrangThai')->default('active');
            $table->unsignedBigInteger('MaHang')->default(1);
            $table->bigInteger('DiemThuong')->default(0);
            $table->decimal('TongChiTieu', 14, 2)->default(0);
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
            $table->timestamp('NgayXoa')->nullable();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->bigIncrements('MaVaiTro');
            $table->string('TenVaiTro')->unique();
            $table->string('TenHienThi');
        });
        Schema::create('permissions', function (Blueprint $table): void {
            $table->bigIncrements('MaQuyen');
            $table->string('TenQuyen')->unique();
            $table->string('TenHienThi');
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaVaiTro');
        });
        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaVaiTro');
            $table->unsignedBigInteger('MaQuyen');
        });
        Schema::create('tiers', function (Blueprint $table): void {
            $table->bigIncrements('MaHang');
            $table->string('TenHang');
            $table->decimal('ChiTieuToiThieu', 14, 2)->default(0);
            $table->decimal('PhanTramGiam', 5, 2)->default(0);
        });
        Schema::create('categories', function (Blueprint $table): void {
            $table->bigIncrements('MaDanhMuc');
            $table->unsignedBigInteger('MaDanhMucCha')->nullable();
            $table->string('TenDanhMuc');
            $table->string('DuongDan')->unique();
            $table->integer('ThuTuSapXep')->default(0);
            $table->string('TrangThai')->default('active');
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
            $table->timestamp('NgayXoa')->nullable();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('MaSanPham');
            $table->unsignedBigInteger('MaDanhMuc');
            $table->string('MaSKU')->unique();
            $table->string('TenSanPham');
            $table->string('DuongDan')->unique();
            $table->text('MoTa')->nullable();
            $table->decimal('Gia', 12, 2);
            $table->unsignedInteger('SoLuongTon')->default(0);
            $table->string('TrangThai')->default('active');
            $table->boolean('NoiBat')->default(false);
            $table->timestamp('NgayDang')->nullable();
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
            $table->timestamp('NgayXoa')->nullable();
        });
        Schema::create('product_images', function (Blueprint $table): void {
            $table->bigIncrements('MaHinhAnh');
            $table->unsignedBigInteger('MaSanPham');
            $table->string('DuongDanHinhAnh');
            $table->binary('DuLieuAnh')->nullable();
            $table->string('LoaiNoiDung')->nullable();
            $table->string('MoTaHinhAnh')->nullable();
            $table->unsignedInteger('ThuTuSapXep')->default(0);
            $table->timestamp('NgayTao')->nullable();
        });
        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->bigIncrements('MaBienDongKho');
            $table->unsignedBigInteger('MaSanPham');
            $table->unsignedBigInteger('MaNguoiThucHien')->nullable();
            $table->integer('ThayDoiSoLuong');
            $table->string('LyDo');
            $table->string('LoaiThamChieu')->nullable();
            $table->unsignedBigInteger('MaThamChieu')->nullable();
            $table->timestamp('NgayTao')->nullable();
        });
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
        Schema::create('orders', function (Blueprint $table): void {
            $table->bigIncrements('MaDonHang');
            $table->unsignedBigInteger('MaNguoiDung')->nullable();
            $table->unsignedBigInteger('MaPhieuGiamGia')->nullable();
            $table->string('SoDonHang')->unique();
            $table->string('TrangThai');
            $table->string('TenNguoiNhan');
            $table->string('SoDienThoaiNguoiNhan');
            $table->text('DiaChiGiaoHang');
            $table->decimal('TamTinh', 12, 2)->default(0);
            $table->decimal('TienGiam', 12, 2)->default(0);
            $table->decimal('PhiVanChuyen', 12, 2)->default(0);
            $table->decimal('TongTien', 12, 2);
            $table->bigInteger('points_given')->nullable();
            $table->bigInteger('points_redeemed')->default(0);
            $table->timestamp('DatLuc')->nullable();
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->bigIncrements('MaChiTietDonHang');
            $table->unsignedBigInteger('MaDonHang');
            $table->unsignedBigInteger('MaSanPham')->nullable();
            $table->string('TenSanPham');
            $table->string('MaSKU');
            $table->decimal('DonGia', 12, 2);
            $table->unsignedInteger('SoLuong');
            $table->decimal('ThanhTien', 12, 2);
            $table->timestamp('NgayTao')->nullable();
        });
        Schema::create('payments', function (Blueprint $table): void {
            $table->bigIncrements('MaThanhToan');
            $table->unsignedBigInteger('MaDonHang');
            $table->string('PhuongThuc');
            $table->string('TrangThai')->default('pending');
            $table->string('MaGiaoDichNhaCungCap')->nullable();
            $table->decimal('SoTien', 12, 2);
            $table->timestamp('ThanhToanLuc')->nullable();
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('coupons', function (Blueprint $table): void {
            $table->bigIncrements('MaPhieuGiamGia');
            $table->string('MaUuDai')->unique();
            $table->string('LoaiPhieu')->default('san_pham');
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
        Schema::create('user_coupons', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaPhieuGiamGia');
            $table->timestamp('NgayLuu')->nullable();
        });
        Schema::create('coupon_redemptions', function (Blueprint $table): void {
            $table->bigIncrements('MaLuotSuDung');
            $table->unsignedBigInteger('MaPhieuGiamGia');
            $table->unsignedBigInteger('MaNguoiDung')->nullable();
            $table->unsignedBigInteger('MaDonHang');
            $table->decimal('TienGiam', 12, 2)->default(0);
            $table->timestamp('SuDungLuc')->nullable();
        });
        Schema::create('promotions', function (Blueprint $table): void {
            $table->bigIncrements('MaKhuyenMai');
            $table->string('TenKhuyenMai');
            $table->text('MoTa')->nullable();
            $table->string('LoaiGiamGia');
            $table->decimal('GiaTriGiam', 12, 2);
            $table->dateTime('BatDauLuc');
            $table->dateTime('KetThucLuc');
            $table->string('TrangThai')->default('active');
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('promotion_products', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaKhuyenMai');
            $table->unsignedBigInteger('MaSanPham');
        });
        Schema::create('posts', function (Blueprint $table): void {
            $table->bigIncrements('MaBaiViet');
            $table->unsignedBigInteger('MaTacGia')->nullable();
            $table->string('TieuDe');
            $table->string('DuongDan')->unique();
            $table->text('NoiDung');
            $table->string('TrangThai')->default('draft');
            $table->timestamp('NgayDang')->nullable();
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('banners', function (Blueprint $table): void {
            $table->bigIncrements('MaBanner');
            $table->unsignedBigInteger('MaNguoiQuanLy')->nullable();
            $table->string('TieuDe');
            $table->string('DuongDanHinhAnh');
            $table->string('DuongDanDich')->nullable();
            $table->unsignedInteger('ThuTuSapXep')->default(0);
            $table->dateTime('BatDauLuc')->nullable();
            $table->dateTime('KetThucLuc')->nullable();
            $table->string('TrangThai')->default('active');
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('admin_audit_logs', function (Blueprint $table): void {
            $table->bigIncrements('MaNhatKyQuanTri');
            $table->unsignedBigInteger('MaNguoiThucHien')->nullable();
            $table->string('HanhDong');
            $table->string('LoaiDoiTuong');
            $table->unsignedBigInteger('MaDoiTuong')->nullable();
            $table->string('TomTat');
            $table->string('DiaChiIP')->nullable();
            $table->timestamp('NgayTao')->nullable();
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
        Schema::create('wish_settings', function (Blueprint $table): void {
            $table->string('TenCauHinh', 80)->primary();
            $table->string('GiaTri', 255);
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('wish_items', function (Blueprint $table): void {
            $table->bigIncrements('MaWishItem');
            $table->unsignedBigInteger('MaSanPham')->unique();
            $table->unsignedInteger('SoLuongTon')->nullable();
            $table->string('TrangThai', 20)->default('active');
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('wish_pity', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaNguoiDung')->primary();
            $table->unsignedInteger('SoLuotCoSan')->default(0);
            $table->unsignedSmallInteger('SoLuotChuaTrungDacBiet')->default(0);
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('wish_spin_grants', function (Blueprint $table): void {
            $table->bigIncrements('MaWishSpinGrant');
            $table->unsignedBigInteger('MaNguoiDung');
            $table->string('LoaiNguon', 20);
            $table->string('MaNguon', 64);
            $table->unsignedInteger('SoLuotDuocCap');
            $table->unsignedInteger('SoLuotConLai');
            $table->unsignedInteger('SoLuotThuHoi')->default(0);
            $table->timestamp('NgayTao')->nullable();
        });
        Schema::create('wish_history', function (Blueprint $table): void {
            $table->bigIncrements('MaWishHistory');
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaWishSpinGrant')->nullable();
            $table->unsignedBigInteger('MaWishItem')->nullable();
            $table->unsignedBigInteger('MaPhieuGiamGia')->nullable();
            $table->string('MaNhomQuay', 64);
            $table->unsignedInteger('LuotTrongNhom');
            $table->string('HangThuong', 20);
            $table->string('TenPhanThuong');
            $table->unsignedSmallInteger('SoThuTuPity');
            $table->timestamp('NgayQuay')->nullable();
        });
        Schema::create('wish_claims', function (Blueprint $table): void {
            $table->bigIncrements('MaWishClaim');
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaWishHistory');
            $table->unsignedBigInteger('MaWishItem');
            $table->string('TrangThai', 20)->default('pending');
            $table->string('TenNguoiNhan')->nullable();
            $table->string('SoDienThoai')->nullable();
            $table->text('DiaChiGiaoHang')->nullable();
            $table->text('GhiChuAdmin')->nullable();
            $table->string('MaVanDon')->nullable();
            $table->unsignedBigInteger('MaNguoiXuLy')->nullable();
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });

        $migration = require database_path('migrations/2026_12_09_000002_create_notifications_tables.php');
        $migration->up();
    }
}
