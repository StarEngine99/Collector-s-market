-- MySQL 8.0+ schema for a model and trading-card store.
-- Import with: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS model_store
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE model_store;

CREATE TABLE users (
    MaNguoiDung BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    HoTen VARCHAR(150) NOT NULL,
    Email VARCHAR(190) NOT NULL,
    SoDienThoai VARCHAR(30) NULL,
    MatKhau VARCHAR(255) NOT NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'active',
    XacThucEmailLuc TIMESTAMP NULL,
    MaGhiNho VARCHAR(100) NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    NgayXoa TIMESTAMP NULL,
    PRIMARY KEY (MaNguoiDung),
    UNIQUE KEY users_email_unique (Email),
    KEY users_status_index (TrangThai),
    CONSTRAINT users_status_check CHECK (TrangThai IN ('active', 'locked'))
) ENGINE=InnoDB;

CREATE TABLE user_avatars (
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    DuLieuAnh MEDIUMBLOB NOT NULL,
    LoaiNoiDung VARCHAR(100) NOT NULL,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaNguoiDung),
    CONSTRAINT user_avatars_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE roles (
    MaVaiTro BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    TenVaiTro VARCHAR(80) NOT NULL,
    TenHienThi VARCHAR(120) NOT NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaVaiTro),
    UNIQUE KEY roles_name_unique (TenVaiTro)
) ENGINE=InnoDB;

CREATE TABLE permissions (
    MaQuyen BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    TenQuyen VARCHAR(100) NOT NULL,
    TenHienThi VARCHAR(150) NOT NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaQuyen),
    UNIQUE KEY permissions_name_unique (TenQuyen)
) ENGINE=InnoDB;

CREATE TABLE user_roles (
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    MaVaiTro BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (MaNguoiDung, MaVaiTro),
    CONSTRAINT user_roles_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE,
    CONSTRAINT user_roles_role_fk FOREIGN KEY (MaVaiTro) REFERENCES roles (MaVaiTro) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
    MaVaiTro BIGINT UNSIGNED NOT NULL,
    MaQuyen BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (MaVaiTro, MaQuyen),
    CONSTRAINT role_permissions_role_fk FOREIGN KEY (MaVaiTro) REFERENCES roles (MaVaiTro) ON DELETE CASCADE,
    CONSTRAINT role_permissions_permission_fk FOREIGN KEY (MaQuyen) REFERENCES permissions (MaQuyen) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE addresses (
    MaDiaChi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    TenNguoiNhan VARCHAR(150) NOT NULL,
    SoDienThoai VARCHAR(30) NOT NULL,
    TinhThanh VARCHAR(120) NOT NULL,
    QuanHuyen VARCHAR(120) NOT NULL,
    PhuongXa VARCHAR(120) NOT NULL,
    DiaChiChiTiet VARCHAR(255) NOT NULL,
    MacDinh BOOLEAN NOT NULL DEFAULT FALSE,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaDiaChi),
    KEY addresses_user_index (MaNguoiDung),
    CONSTRAINT addresses_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
    MaDanhMuc BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaDanhMucCha BIGINT UNSIGNED NULL,
    TenDanhMuc VARCHAR(150) NOT NULL,
    DuongDan VARCHAR(180) NOT NULL,
    MoTa TEXT NULL,
    ThuTuSapXep INT UNSIGNED NOT NULL DEFAULT 0,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'active',
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    NgayXoa TIMESTAMP NULL,
    PRIMARY KEY (MaDanhMuc),
    UNIQUE KEY categories_slug_unique (DuongDan),
    KEY categories_parent_status_index (MaDanhMucCha, TrangThai),
    CONSTRAINT categories_parent_fk FOREIGN KEY (MaDanhMucCha) REFERENCES categories (MaDanhMuc) ON DELETE SET NULL,
    CONSTRAINT categories_status_check CHECK (TrangThai IN ('active', 'hidden'))
) ENGINE=InnoDB;

CREATE TABLE products (
    MaSanPham BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaDanhMuc BIGINT UNSIGNED NOT NULL,
    MaSKU VARCHAR(80) NOT NULL,
    TenSanPham VARCHAR(200) NOT NULL,
    DuongDan VARCHAR(220) NOT NULL,
    MoTa TEXT NULL,
    Gia DECIMAL(12,2) NOT NULL,
    SoLuongTon INT UNSIGNED NOT NULL DEFAULT 0,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'draft',
    NoiBat BOOLEAN NOT NULL DEFAULT FALSE,
    NgayDang TIMESTAMP NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    NgayXoa TIMESTAMP NULL,
    PRIMARY KEY (MaSanPham),
    UNIQUE KEY products_sku_unique (MaSKU),
    UNIQUE KEY products_slug_unique (DuongDan),
    KEY products_category_status_index (MaDanhMuc, TrangThai),
    KEY products_price_index (Gia),
    KEY products_published_index (NgayDang),
    CONSTRAINT products_category_fk FOREIGN KEY (MaDanhMuc) REFERENCES categories (MaDanhMuc) ON DELETE RESTRICT,
    CONSTRAINT products_price_check CHECK (Gia >= 0),
    CONSTRAINT products_status_check CHECK (TrangThai IN ('draft', 'active', 'hidden'))
) ENGINE=InnoDB;

CREATE TABLE product_images (
    MaHinhAnh BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaSanPham BIGINT UNSIGNED NOT NULL,
    DuongDanHinhAnh VARCHAR(500) NOT NULL,
    DuLieuAnh MEDIUMBLOB NULL,
    LoaiNoiDung VARCHAR(100) NULL,
    MoTaHinhAnh VARCHAR(255) NULL,
    ThuTuSapXep INT UNSIGNED NOT NULL DEFAULT 0,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaHinhAnh),
    KEY product_images_product_index (MaSanPham, ThuTuSapXep),
    CONSTRAINT product_images_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE inventory_movements (
    MaBienDongKho BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaSanPham BIGINT UNSIGNED NOT NULL,
    MaNguoiThucHien BIGINT UNSIGNED NULL,
    ThayDoiSoLuong INT NOT NULL,
    LyDo VARCHAR(255) NOT NULL,
    LoaiThamChieu VARCHAR(50) NULL,
    MaThamChieu BIGINT UNSIGNED NULL,
    NgayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaBienDongKho),
    KEY inventory_movements_product_date_index (MaSanPham, NgayTao),
    CONSTRAINT inventory_movements_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE RESTRICT,
    CONSTRAINT inventory_movements_actor_fk FOREIGN KEY (MaNguoiThucHien) REFERENCES users (MaNguoiDung) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE carts (
    MaGioHang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NULL,
    KhoaPhien VARCHAR(120) NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaGioHang),
    UNIQUE KEY carts_session_key_unique (KhoaPhien),
    KEY carts_user_index (MaNguoiDung),
    CONSTRAINT carts_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
    MaChiTietGioHang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaGioHang BIGINT UNSIGNED NOT NULL,
    MaSanPham BIGINT UNSIGNED NOT NULL,
    SoLuong INT UNSIGNED NOT NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaChiTietGioHang),
    UNIQUE KEY cart_items_cart_product_unique (MaGioHang, MaSanPham),
    CONSTRAINT cart_items_cart_fk FOREIGN KEY (MaGioHang) REFERENCES carts (MaGioHang) ON DELETE CASCADE,
    CONSTRAINT cart_items_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE RESTRICT,
    CONSTRAINT cart_items_quantity_check CHECK (SoLuong > 0)
) ENGINE=InnoDB;

CREATE TABLE promotions (
    MaKhuyenMai BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    TenKhuyenMai VARCHAR(180) NOT NULL,
    MoTa TEXT NULL,
    LoaiGiamGia VARCHAR(20) NOT NULL,
    GiaTriGiam DECIMAL(12,2) NOT NULL,
    BatDauLuc DATETIME NOT NULL,
    KetThucLuc DATETIME NOT NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'scheduled',
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaKhuyenMai),
    KEY promotions_status_dates_index (TrangThai, BatDauLuc, KetThucLuc),
    CONSTRAINT promotions_type_check CHECK (LoaiGiamGia IN ('percent', 'fixed')),
    CONSTRAINT promotions_value_check CHECK (GiaTriGiam > 0),
    CONSTRAINT promotions_status_check CHECK (TrangThai IN ('scheduled', 'active', 'inactive'))
) ENGINE=InnoDB;

CREATE TABLE promotion_products (
    MaKhuyenMai BIGINT UNSIGNED NOT NULL,
    MaSanPham BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (MaKhuyenMai, MaSanPham),
    CONSTRAINT promotion_products_promotion_fk FOREIGN KEY (MaKhuyenMai) REFERENCES promotions (MaKhuyenMai) ON DELETE CASCADE,
    CONSTRAINT promotion_products_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coupons (
    MaPhieuGiamGia BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaUuDai VARCHAR(80) NOT NULL,
    LoaiPhieu VARCHAR(20) NOT NULL DEFAULT 'san_pham',
    LoaiGiamGia VARCHAR(20) NOT NULL,
    GiaTriGiam DECIMAL(12,2) NOT NULL,
    DonHangToiThieu DECIMAL(12,2) NOT NULL DEFAULT 0,
    SoLanSuDungToiDa INT UNSIGNED NULL,
    SoLanSuDungToiDaMoiNguoi INT UNSIGNED NULL,
    SoLanDaSuDung INT UNSIGNED NOT NULL DEFAULT 0,
    BatDauLuc DATETIME NOT NULL,
    KetThucLuc DATETIME NOT NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'active',
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaPhieuGiamGia),
    UNIQUE KEY coupons_code_unique (MaUuDai),
    KEY coupons_status_dates_index (TrangThai, BatDauLuc, KetThucLuc),
    CONSTRAINT coupons_type_check CHECK (LoaiGiamGia IN ('percent', 'fixed')),
    CONSTRAINT coupons_voucher_type_check CHECK (LoaiPhieu IN ('san_pham', 'van_chuyen')),
    CONSTRAINT coupons_value_check CHECK (GiaTriGiam > 0),
    CONSTRAINT coupons_minimum_check CHECK (DonHangToiThieu >= 0),
    CONSTRAINT coupons_status_check CHECK (TrangThai IN ('active', 'inactive'))
) ENGINE=InnoDB;

CREATE TABLE orders (
    MaDonHang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NULL,
    MaDiaChi BIGINT UNSIGNED NULL,
    MaPhieuGiamGia BIGINT UNSIGNED NULL,
    SoDonHang VARCHAR(40) NOT NULL,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'pending',
    TenNguoiNhan VARCHAR(150) NOT NULL,
    SoDienThoaiNguoiNhan VARCHAR(30) NOT NULL,
    DiaChiGiaoHang TEXT NOT NULL,
    TamTinh DECIMAL(12,2) NOT NULL,
    TienGiam DECIMAL(12,2) NOT NULL DEFAULT 0,
    PhiVanChuyen DECIMAL(12,2) NOT NULL DEFAULT 0,
    TongTien DECIMAL(12,2) NOT NULL,
    GhiChu TEXT NULL,
    DatLuc TIMESTAMP NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaDonHang),
    UNIQUE KEY orders_order_number_unique (SoDonHang),
    KEY orders_user_date_index (MaNguoiDung, NgayTao),
    KEY orders_status_date_index (TrangThai, NgayTao),
    CONSTRAINT orders_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE SET NULL,
    CONSTRAINT orders_address_fk FOREIGN KEY (MaDiaChi) REFERENCES addresses (MaDiaChi) ON DELETE SET NULL,
    CONSTRAINT orders_coupon_fk FOREIGN KEY (MaPhieuGiamGia) REFERENCES coupons (MaPhieuGiamGia) ON DELETE SET NULL,
    CONSTRAINT orders_status_check CHECK (TrangThai IN ('pending', 'confirmed', 'processing', 'shipped', 'completed', 'cancelled')),
    CONSTRAINT orders_amounts_check CHECK (TamTinh >= 0 AND TienGiam >= 0 AND PhiVanChuyen >= 0 AND TongTien >= 0)
) ENGINE=InnoDB;

CREATE TABLE product_reviews (
    MaDanhGia BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaSanPham BIGINT UNSIGNED NOT NULL,
    MaNguoiDung BIGINT UNSIGNED NULL,
    MaDonHang BIGINT UNSIGNED NULL,
    SoSao TINYINT UNSIGNED NOT NULL,
    NoiDung TEXT NULL,
    PhanHoiCuaShop TEXT NULL,
    PhanHoiLuc TIMESTAMP NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'pending',
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaDanhGia),
    UNIQUE KEY product_reviews_user_product_unique (MaNguoiDung, MaSanPham),
    KEY product_reviews_product_status_date_index (MaSanPham, TrangThai, NgayTao),
    CONSTRAINT product_reviews_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE CASCADE,
    CONSTRAINT product_reviews_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE SET NULL,
    CONSTRAINT product_reviews_order_fk FOREIGN KEY (MaDonHang) REFERENCES orders (MaDonHang) ON DELETE SET NULL,
    CONSTRAINT product_reviews_rating_check CHECK (SoSao BETWEEN 1 AND 5),
    CONSTRAINT product_reviews_status_check CHECK (TrangThai IN ('pending', 'published', 'rejected'))
) ENGINE=InnoDB;

CREATE TABLE product_review_votes (
    MaDanhGia BIGINT UNSIGNED NOT NULL,
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    Loai VARCHAR(10) NOT NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY product_review_votes_review_user_unique (MaDanhGia, MaNguoiDung),
    CONSTRAINT product_review_votes_review_fk FOREIGN KEY (MaDanhGia) REFERENCES product_reviews (MaDanhGia) ON DELETE CASCADE,
    CONSTRAINT product_review_votes_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE,
    CONSTRAINT product_review_votes_type_check CHECK (Loai IN ('like', 'dislike'))
) ENGINE=InnoDB;

CREATE TABLE order_items (
    MaChiTietDonHang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaDonHang BIGINT UNSIGNED NOT NULL,
    MaSanPham BIGINT UNSIGNED NULL,
    TenSanPham VARCHAR(200) NOT NULL,
    MaSKU VARCHAR(80) NOT NULL,
    DonGia DECIMAL(12,2) NOT NULL,
    SoLuong INT UNSIGNED NOT NULL,
    ThanhTien DECIMAL(12,2) NOT NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaChiTietDonHang),
    KEY order_items_order_index (MaDonHang),
    KEY order_items_product_index (MaSanPham),
    CONSTRAINT order_items_order_fk FOREIGN KEY (MaDonHang) REFERENCES orders (MaDonHang) ON DELETE CASCADE,
    CONSTRAINT order_items_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE SET NULL,
    CONSTRAINT order_items_values_check CHECK (DonGia >= 0 AND SoLuong > 0 AND ThanhTien >= 0)
) ENGINE=InnoDB;

CREATE TABLE coupon_redemptions (
    MaLuotSuDung BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaPhieuGiamGia BIGINT UNSIGNED NOT NULL,
    MaNguoiDung BIGINT UNSIGNED NULL,
    MaDonHang BIGINT UNSIGNED NOT NULL,
    TienGiam DECIMAL(12,2) NOT NULL,
    SuDungLuc TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaLuotSuDung),
    UNIQUE KEY coupon_redemptions_order_coupon_unique (MaDonHang, MaPhieuGiamGia),
    KEY coupon_redemptions_user_coupon_index (MaNguoiDung, MaPhieuGiamGia),
    CONSTRAINT coupon_redemptions_coupon_fk FOREIGN KEY (MaPhieuGiamGia) REFERENCES coupons (MaPhieuGiamGia) ON DELETE RESTRICT,
    CONSTRAINT coupon_redemptions_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE SET NULL,
    CONSTRAINT coupon_redemptions_order_fk FOREIGN KEY (MaDonHang) REFERENCES orders (MaDonHang) ON DELETE CASCADE,
    CONSTRAINT coupon_redemptions_amount_check CHECK (TienGiam >= 0)
) ENGINE=InnoDB;

CREATE TABLE payments (
    MaThanhToan BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaDonHang BIGINT UNSIGNED NOT NULL,
    PhuongThuc VARCHAR(30) NOT NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'pending',
    MaGiaoDichNhaCungCap VARCHAR(150) NULL,
    SoTien DECIMAL(12,2) NOT NULL,
    ThanhToanLuc TIMESTAMP NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaThanhToan),
    KEY payments_order_index (MaDonHang),
    UNIQUE KEY payments_provider_reference_unique (MaGiaoDichNhaCungCap),
    CONSTRAINT payments_order_fk FOREIGN KEY (MaDonHang) REFERENCES orders (MaDonHang) ON DELETE CASCADE,
    CONSTRAINT payments_status_check CHECK (TrangThai IN ('pending', 'paid', 'failed', 'refunded')),
    CONSTRAINT payments_amount_check CHECK (SoTien >= 0)
) ENGINE=InnoDB;

CREATE TABLE posts (
    MaBaiViet BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaTacGia BIGINT UNSIGNED NULL,
    TieuDe VARCHAR(200) NOT NULL,
    DuongDan VARCHAR(220) NOT NULL,
    NoiDung LONGTEXT NOT NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'draft',
    NgayDang TIMESTAMP NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaBaiViet),
    UNIQUE KEY posts_slug_unique (DuongDan),
    KEY posts_status_published_index (TrangThai, NgayDang),
    CONSTRAINT posts_author_fk FOREIGN KEY (MaTacGia) REFERENCES users (MaNguoiDung) ON DELETE SET NULL,
    CONSTRAINT posts_status_check CHECK (TrangThai IN ('draft', 'published', 'hidden'))
) ENGINE=InnoDB;

CREATE TABLE banners (
    MaBanner BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiQuanLy BIGINT UNSIGNED NULL,
    TieuDe VARCHAR(180) NOT NULL,
    DuongDanHinhAnh VARCHAR(500) NOT NULL,
    DuongDanDich VARCHAR(500) NULL,
    ThuTuSapXep INT UNSIGNED NOT NULL DEFAULT 0,
    BatDauLuc DATETIME NULL,
    KetThucLuc DATETIME NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'inactive',
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaBanner),
    KEY banners_status_order_index (TrangThai, ThuTuSapXep),
    CONSTRAINT banners_manager_fk FOREIGN KEY (MaNguoiQuanLy) REFERENCES users (MaNguoiDung) ON DELETE SET NULL,
    CONSTRAINT banners_status_check CHECK (TrangThai IN ('active', 'inactive'))
) ENGINE=InnoDB;

CREATE TABLE admin_audit_logs (
    MaNhatKyQuanTri BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiThucHien BIGINT UNSIGNED NULL,
    HanhDong VARCHAR(100) NOT NULL,
    LoaiDoiTuong VARCHAR(100) NOT NULL,
    MaDoiTuong BIGINT UNSIGNED NULL,
    TomTat VARCHAR(500) NOT NULL,
    DiaChiIP VARCHAR(45) NULL,
    NgayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaNhatKyQuanTri),
    KEY admin_audit_actor_date_index (MaNguoiThucHien, NgayTao),
    KEY admin_audit_subject_index (LoaiDoiTuong, MaDoiTuong),
    CONSTRAINT admin_audit_actor_fk FOREIGN KEY (MaNguoiThucHien) REFERENCES users (MaNguoiDung) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Initial catalog categories.
INSERT IGNORE INTO categories (TenDanhMuc, DuongDan, MoTa, ThuTuSapXep, TrangThai)
VALUES
    ('Mô hình', 'mo-hinh', 'Mô hình sưu tầm', 1, 'active'),
    ('Thẻ bài', 'the-bai', 'Thẻ bài sưu tầm', 2, 'active'),
    ('Phụ kiện', 'phu-kien', 'Phụ kiện cho mô hình và thẻ bài', 3, 'active');

-- Initial RBAC roles and permissions. Create the first admin user separately
-- with a securely hashed password; never store a plaintext password here.
INSERT IGNORE INTO roles (TenVaiTro, TenHienThi)
VALUES
    ('administrator', 'Quản trị viên'),
    ('catalog_manager', 'Quản lý danh mục'),
    ('order_staff', 'Nhân viên đơn hàng'),
    ('content_staff', 'Quản lý nội dung'),
    ('analyst', 'Nhân viên thống kê'),
    ('customer', 'Khách hàng');

INSERT IGNORE INTO permissions (TenQuyen, TenHienThi)
VALUES
    ('products.view', 'Xem sản phẩm'),
    ('products.create', 'Thêm sản phẩm'),
    ('products.update', 'Sửa sản phẩm'),
    ('products.delete', 'Ẩn sản phẩm'),
    ('categories.view', 'Xem danh mục'),
    ('categories.create', 'Thêm danh mục'),
    ('categories.update', 'Sửa danh mục'),
    ('categories.delete', 'Ẩn danh mục'),
    ('inventory.view', 'Xem tồn kho'),
    ('inventory.adjust', 'Điều chỉnh tồn kho'),
    ('orders.view', 'Xem đơn hàng'),
    ('orders.update-status', 'Cập nhật trạng thái đơn hàng'),
    ('customers.view', 'Xem khách hàng'),
    ('customers.lock', 'Khóa tài khoản khách hàng'),
    ('coupons.manage', 'Quản lý khuyến mãi'),
    ('content.manage', 'Quản lý bài viết và banner'),
    ('reports.view', 'Xem báo cáo'),
    ('users.manage', 'Quản lý tài khoản và phân quyền'),
    ('orders.view-own', 'Xem đơn hàng của mình');

INSERT IGNORE INTO role_permissions (MaVaiTro, MaQuyen)
SELECT r.MaVaiTro, p.MaQuyen
FROM roles r
CROSS JOIN permissions p
WHERE r.TenVaiTro = 'administrator';

INSERT IGNORE INTO role_permissions (MaVaiTro, MaQuyen)
SELECT r.MaVaiTro, p.MaQuyen
FROM roles r
JOIN permissions p ON p.TenQuyen IN (
    'products.view', 'products.create', 'products.update',
    'products.delete',
    'categories.view', 'categories.create', 'categories.update', 'categories.delete',
    'inventory.view', 'inventory.adjust'
)
WHERE r.TenVaiTro = 'catalog_manager';

INSERT IGNORE INTO role_permissions (MaVaiTro, MaQuyen)
SELECT r.MaVaiTro, p.MaQuyen
FROM roles r
JOIN permissions p ON p.TenQuyen IN (
    'orders.view', 'orders.update-status', 'customers.view'
)
WHERE r.TenVaiTro = 'order_staff';

INSERT IGNORE INTO role_permissions (MaVaiTro, MaQuyen)
SELECT r.MaVaiTro, p.MaQuyen
FROM roles r
JOIN permissions p ON p.TenQuyen = 'content.manage'
WHERE r.TenVaiTro = 'content_staff';

INSERT IGNORE INTO role_permissions (MaVaiTro, MaQuyen)
SELECT r.MaVaiTro, p.MaQuyen
FROM roles r
JOIN permissions p ON p.TenQuyen = 'reports.view'
WHERE r.TenVaiTro = 'analyst';

INSERT IGNORE INTO role_permissions (MaVaiTro, MaQuyen)
SELECT r.MaVaiTro, p.MaQuyen
FROM roles r
JOIN permissions p ON p.TenQuyen = 'orders.view-own'
WHERE r.TenVaiTro = 'customer';

-- Loyalty tiers and point balances.
CREATE TABLE tiers (
    MaHang BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    TenHang VARCHAR(40) NOT NULL,
    MocChiTieu DECIMAL(14,2) NOT NULL DEFAULT 0,
    PhanTramGiam DECIMAL(5,2) NOT NULL DEFAULT 0,
    ThuTu TINYINT UNSIGNED NOT NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaHang),
    UNIQUE KEY tiers_name_unique (TenHang),
    UNIQUE KEY tiers_order_unique (ThuTu),
    CONSTRAINT tiers_values_check CHECK (MocChiTieu >= 0 AND PhanTramGiam BETWEEN 0 AND 100)
) ENGINE=InnoDB;

INSERT INTO tiers (TenHang, MocChiTieu, PhanTramGiam, ThuTu)
VALUES
    ('Đồng', 0, 0, 1),
    ('Bạc', 2000000, 3, 2),
    ('Vàng', 5000000, 5, 3),
    ('Kim cương', 10000000, 8, 4);

ALTER TABLE users
    ADD COLUMN DiemThuong BIGINT NOT NULL DEFAULT 0,
    ADD COLUMN TongChiTieu DECIMAL(14,2) NOT NULL DEFAULT 0,
    ADD COLUMN MaHang BIGINT UNSIGNED NULL;

UPDATE users
SET MaHang = (SELECT MaHang FROM tiers WHERE TenHang = 'Đồng')
WHERE MaHang IS NULL;

UPDATE users AS u
SET TongChiTieu = COALESCE((
    SELECT SUM(o.TongTien)
    FROM orders AS o
    WHERE o.MaNguoiDung = u.MaNguoiDung
      AND o.TrangThai = 'completed'
), 0);

UPDATE users AS u
SET MaHang = (
    SELECT t.MaHang
    FROM tiers AS t
    WHERE t.MocChiTieu <= u.TongChiTieu
    ORDER BY t.MocChiTieu DESC
    LIMIT 1
);

ALTER TABLE users
    ADD CONSTRAINT users_tier_fk FOREIGN KEY (MaHang) REFERENCES tiers (MaHang) ON DELETE SET NULL;

ALTER TABLE orders
    ADD COLUMN LoyaltyDiscount DECIMAL(12,2) NOT NULL DEFAULT 0,
    ADD COLUMN points_given INT UNSIGNED NULL,
    ADD COLUMN points_redeemed INT UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE orders DROP CHECK orders_status_check;
ALTER TABLE orders
    ADD CONSTRAINT orders_status_check
    CHECK (TrangThai IN (
        'preparing', 'prepared', 'shipping', 'in_transit', 'delivering',
        'completed', 'cancelled', 'returned',
        'pending', 'confirmed', 'processing', 'shipped'
    ));

CREATE TABLE point_logs (
    MaLog BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    MaDonHang BIGINT UNSIGNED NULL,
    LoaiThayDoi VARCHAR(40) NOT NULL,
    DiemThayDoi BIGINT NOT NULL,
    SoDuSauThayDoi BIGINT NOT NULL,
    GhiChu VARCHAR(255) NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaLog),
    KEY point_logs_user_index (MaNguoiDung, MaLog),
    CONSTRAINT point_logs_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE,
    CONSTRAINT point_logs_order_fk FOREIGN KEY (MaDonHang) REFERENCES orders (MaDonHang) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO permissions (TenQuyen, TenHienThi)
VALUES ('loyalty.manage', 'Quản lý hạng thành viên và điểm thưởng');

INSERT IGNORE INTO role_permissions (MaVaiTro, MaQuyen)
SELECT r.MaVaiTro, p.MaQuyen
FROM roles r
JOIN permissions p ON p.TenQuyen = 'loyalty.manage'
WHERE r.TenVaiTro = 'administrator';

CREATE TABLE wishlists (
    MaYeuThich BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    MaSanPham BIGINT UNSIGNED NOT NULL,
    ThongBaoHetHang BOOLEAN NOT NULL DEFAULT TRUE,
    ThongBaoGiamGia BOOLEAN NOT NULL DEFAULT TRUE,
    GiaMongMuon DECIMAL(12,2) NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaYeuThich),
    UNIQUE KEY wishlists_user_product_unique (MaNguoiDung, MaSanPham),
    CONSTRAINT wishlists_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE,
    CONSTRAINT wishlists_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlist_alerts (
    MaThongBao BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    MaSanPham BIGINT UNSIGNED NOT NULL,
    LoaiThongBao VARCHAR(30) NOT NULL,
    NoiDung VARCHAR(255) NOT NULL,
    DaDocLuc TIMESTAMP NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaThongBao),
    KEY wishlist_alerts_user_read_index (MaNguoiDung, DaDocLuc),
    CONSTRAINT wishlist_alerts_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE,
    CONSTRAINT wishlist_alerts_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_coupons (
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    MaPhieuGiamGia BIGINT UNSIGNED NOT NULL,
    NgayLuu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaNguoiDung, MaPhieuGiamGia),
    CONSTRAINT user_coupons_manguoidung_foreign FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE,
    CONSTRAINT user_coupons_maphieugiamgia_foreign FOREIGN KEY (MaPhieuGiamGia) REFERENCES coupons (MaPhieuGiamGia) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wish_settings (
    TenCauHinh VARCHAR(80) NOT NULL,
    GiaTri VARCHAR(255) NOT NULL,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (TenCauHinh)
) ENGINE=InnoDB;

INSERT INTO wish_settings (TenCauHinh, GiaTri) VALUES
    ('points_per_spin', '160'),
    ('special_percent', '1'),
    ('rare_percent', '15'),
    ('pity_threshold', '100'),
    ('rare_expiry_days', '30'),
    ('daily_login_spins', '1'),
    ('completed_order_spins', '1');

CREATE TABLE wish_items (
    MaWishItem BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaSanPham BIGINT UNSIGNED NOT NULL,
    SoLuongTon INT UNSIGNED NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'active',
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaWishItem),
    UNIQUE KEY wish_items_product_unique (MaSanPham),
    CONSTRAINT wish_items_product_fk FOREIGN KEY (MaSanPham) REFERENCES products (MaSanPham) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE wish_pity (
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    SoLuotCoSan INT UNSIGNED NOT NULL DEFAULT 0,
    SoLuotChuaTrungDacBiet SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaNguoiDung),
    CONSTRAINT wish_pity_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wish_spin_grants (
    MaWishSpinGrant BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    LoaiNguon VARCHAR(20) NOT NULL,
    MaNguon VARCHAR(64) NOT NULL,
    SoLuotDuocCap INT UNSIGNED NOT NULL,
    SoLuotConLai INT UNSIGNED NOT NULL,
    SoLuotThuHoi INT UNSIGNED NOT NULL DEFAULT 0,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaWishSpinGrant),
    UNIQUE KEY wish_spin_grants_source_unique (MaNguoiDung, LoaiNguon, MaNguon),
    KEY wish_spin_grants_balance_index (MaNguoiDung, SoLuotConLai),
    CONSTRAINT wish_spin_grants_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wish_history (
    MaWishHistory BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    MaWishSpinGrant BIGINT UNSIGNED NULL,
    MaWishItem BIGINT UNSIGNED NULL,
    MaPhieuGiamGia BIGINT UNSIGNED NULL,
    MaNhomQuay CHAR(36) NOT NULL,
    LuotTrongNhom TINYINT UNSIGNED NOT NULL,
    HangThuong VARCHAR(20) NOT NULL,
    TenPhanThuong VARCHAR(200) NOT NULL,
    SoThuTuPity SMALLINT UNSIGNED NOT NULL,
    NgayQuay TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (MaWishHistory),
    UNIQUE KEY wish_history_batch_spin_unique (MaNhomQuay, LuotTrongNhom),
    UNIQUE KEY wish_history_coupon_unique (MaPhieuGiamGia),
    KEY wish_history_user_index (MaNguoiDung, MaWishHistory),
    CONSTRAINT wish_history_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE,
    CONSTRAINT wish_history_grant_fk FOREIGN KEY (MaWishSpinGrant) REFERENCES wish_spin_grants (MaWishSpinGrant) ON DELETE SET NULL,
    CONSTRAINT wish_history_item_fk FOREIGN KEY (MaWishItem) REFERENCES wish_items (MaWishItem) ON DELETE SET NULL,
    CONSTRAINT wish_history_coupon_fk FOREIGN KEY (MaPhieuGiamGia) REFERENCES coupons (MaPhieuGiamGia) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE wish_claims (
    MaWishClaim BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    MaNguoiDung BIGINT UNSIGNED NOT NULL,
    MaWishHistory BIGINT UNSIGNED NOT NULL,
    MaWishItem BIGINT UNSIGNED NOT NULL,
    TrangThai VARCHAR(20) NOT NULL DEFAULT 'pending',
    TenNguoiNhan VARCHAR(150) NULL,
    SoDienThoai VARCHAR(30) NULL,
    DiaChiGiaoHang TEXT NULL,
    GhiChuAdmin TEXT NULL,
    MaVanDon VARCHAR(100) NULL,
    MaNguoiXuLy BIGINT UNSIGNED NULL,
    NgayTao TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    NgayCapNhat TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (MaWishClaim),
    UNIQUE KEY wish_claims_history_unique (MaWishHistory),
    KEY wish_claims_status_date_index (TrangThai, NgayTao),
    CONSTRAINT wish_claims_user_fk FOREIGN KEY (MaNguoiDung) REFERENCES users (MaNguoiDung) ON DELETE CASCADE,
    CONSTRAINT wish_claims_history_fk FOREIGN KEY (MaWishHistory) REFERENCES wish_history (MaWishHistory) ON DELETE CASCADE,
    CONSTRAINT wish_claims_item_fk FOREIGN KEY (MaWishItem) REFERENCES wish_items (MaWishItem) ON DELETE RESTRICT,
    CONSTRAINT wish_claims_admin_fk FOREIGN KEY (MaNguoiXuLy) REFERENCES users (MaNguoiDung) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO permissions (TenQuyen, TenHienThi)
VALUES ('wishes.manage', 'Quản lý Cầu Nguyện Gacha');

INSERT IGNORE INTO role_permissions (MaVaiTro, MaQuyen)
SELECT r.MaVaiTro, p.MaQuyen
FROM roles r
JOIN permissions p ON p.TenQuyen = 'wishes.manage'
WHERE r.TenVaiTro = 'administrator';
