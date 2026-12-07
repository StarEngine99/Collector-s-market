# ShopOnline

## Database and system design

The merged TV1/TV2/TV3 Laravel application is in this folder. Original source folders are preserved under `_archive/`.

The initial database schema and design documents for the model and trading-card store are available here:

- [MySQL schema](database/schema.sql) - creates the `model_store` database, tables, foreign keys, and initial categories/roles/permissions.
- [System design](docs/system-design.md) - core architecture, access control, and product/category administration design.
- [Admin UI prototype](docs/admin-products-prototype.html) - clickable, browser-only screens for dashboard, products, categories, orders, customers, reviews, and settings.
- [Data architecture and ERD](.github/modernize/assessment/engines/facts/data-architecture.md) - proposed entity model and Mermaid ER diagram.

## Phạm vi dự án hợp nhất

Repo này là dự án chung: ứng dụng Laravel từ TV3 đã bao gồm mã cửa hàng và quản trị nội dung của TV2; schema, thiết kế hệ thống và prototype của TV1 được giữ lại.

Quản trị sản phẩm hiện có tại `/admin/san-pham`: tài khoản có quyền phù hợp có thể tìm/lọc, tạo, sửa, đăng, ẩn sản phẩm, tải tối đa 5 ảnh và điều chỉnh tồn kho có ghi lịch sử. Ảnh tải mới được lưu dạng `MEDIUMBLOB` trong MySQL; các ảnh cũ lưu trên filesystem vẫn được hỗ trợ. Giao diện quản trị danh mục chưa được triển khai; danh mục hiện có được chọn trong biểu mẫu sản phẩm.

### Create the database

Requires MySQL 8.0 or a compatible MariaDB version. From the repository root, run:

```sh
mysql -u root -p < database/schema.sql
```

The script does not create an administrator account or include a default password. Create the first admin securely in the application, and keep real database credentials in an untracked `.env` file.

### Cấu hình biến môi trường bổ sung (`.env`)

Sao chép các biến mẫu từ [`.env.example`](.env.example) vào file `.env` trên máy chạy (không đưa `.env` thật lên Git):

1. **Chế độ Demo Quên mật khẩu (A6)**:
   - Mặc định **TẮT**: `PASSWORD_RESET_DEMO=false` (hệ thống chỉ gửi liên kết đặt lại mật khẩu qua SMTP / Mailtrap / log theo cấu hình `MAIL_*`).
   - Khi cần **BẬT** để trình diễn trực tiếp trên màn hình (khi chưa cấu hình SMTP): đổi thành `PASSWORD_RESET_DEMO=true` trong `.env` (sau đó chạy `php artisan config:clear`). Khi bật, trang `/quen-mat-khau` sẽ hiển thị thêm khung thông báo chứa liên kết đặt lại mật khẩu.
2. **Thông tin tài khoản ngân hàng nhận chuyển khoản (A5)**:
   - Cấu hình qua `config/storefront.php` đọc từ các biến `.env`:
     - `BANK_TRANSFER_BANK_NAME`
     - `BANK_TRANSFER_BANK_ID` (ngân hàng/mã BIN dùng để tạo QR VietQR)
     - `BANK_TRANSFER_ACCOUNT_NUMBER`
     - `BANK_TRANSFER_ACCOUNT_HOLDER`
     - `BANK_TRANSFER_BRANCH`
     - `BANK_TRANSFER_NOTE_PREFIX` (dùng `{ORDER_NUMBER}` làm chỗ thế mã đơn)
   - Chuyển khoản bị ẩn/khóa cho đến khi cấu hình ngân hàng, số tài khoản và chủ tài khoản hợp lệ trong biến môi trường.
   - `BANK_TRANSFER_BANK_ID` cần thiết để tạo QR VietQR; nếu chưa khai báo, khách vẫn có thể chuyển khoản thủ công khi thông tin tài khoản đã hợp lệ.
   - `.env.example` để trống số tài khoản và tên chủ tài khoản; không lưu thông tin ngân hàng cá nhân trong Git.
   - Trên Railway, thêm thông tin tài khoản trong phần Variables của service `web`, sau đó redeploy. Ở môi trường local, cập nhật `.env` và chạy `php artisan config:clear`.
3. **Tự động xác nhận chuyển khoản qua SePay**:
   - Kết nối tài khoản ngân hàng của cửa hàng với SePay, rồi tạo một webhook cho sự kiện **Có tiền vào**.
   - Đặt URL webhook là `https://web-production-33a7ad39.up.railway.app/webhooks/sepay`, chọn gửi JSON và xác thực **API Key**.
   - Đặt cùng API Key đó vào biến Railway `SEPAY_WEBHOOK_API_KEY` (không đưa khóa vào Git hoặc gửi qua chat). Sau khi cập nhật biến, redeploy service.
   - Chỉ giao dịch tiền vào đúng tài khoản nhận, có mã đơn dạng `DH-YYYYMMDD-XXXXXX` trong nội dung và đúng tổng tiền đơn mới được tự động đánh dấu đã thanh toán. Giao dịch trùng, sai số tiền, sai tài khoản hoặc đơn đã hủy không được áp dụng.
   - SePay yêu cầu tài khoản ngân hàng được kết nối để nhận biến động số dư; QR NAPAS tĩnh không hỗ trợ webhook. Hãy dùng tài khoản ngân hàng đã kết nối SePay cho cấu hình nhận tiền.

---

## Hướng dẫn cài đặt và chạy ứng dụng

### Cài đặt

Yêu cầu: PHP 8.2 trở lên, Composer 2, MySQL 8.0+; bật hai extension PHP `fileinfo` và `pdo_mysql` trong file cấu hình được hiển thị bởi `php --ini`.

```powershell
# Bước 1: Cài đặt thư viện PHP
composer install

# Bước 2: Tạo file .env từ .env.example, điền mật khẩu MySQL cục bộ rồi sinh APP_KEY
Copy-Item .env.example .env
php artisan key:generate
php artisan storage:link

# Bước 3: Khởi tạo CSDL lõi của nhóm (chỉ chạy khi model_store chưa có bảng)
Get-Content .\database\schema.sql | mysql -u root -p

# Bước 4: Chạy các migration bổ sung cho ứng dụng
php artisan migrate

# Bước 5: Nạp dữ liệu mẫu (chỉ dùng với CSDL demo mới)
php artisan db:seed --class=Database\Seeders\Tv3DemoSeeder

# Bước 6: Khởi chạy máy chủ phát triển
php artisan serve
```

Mở `/admin` để xem dashboard tổng quan. Các mục quản trị khác trong menu được hiển thị theo quyền tài khoản.

Không chạy schema hoặc seeder trên CSDL đã có dữ liệu: schema không được thiết kế để import lặp, còn seeder cập nhật các tài khoản demo.

### Kết nối WordPress để hiển thị sản phẩm ShopOnline

Laravel cung cấp API chỉ đọc sản phẩm công khai tại:

```text
GET https://web-production-33a7ad39.up.railway.app/api/v1/products
```

Tham số tùy chọn: `page` (mặc định `1`), `per_page` (mặc định `12`, tối đa `50`), `q` (tìm theo tên) và `sort` (`newest`, `price_asc` hoặc `price_desc`). API chỉ trả về sản phẩm đang hoạt động thuộc danh mục đang hoạt động; không trả về tồn kho, SKU, sản phẩm nháp/ẩn hoặc đã xóa.

Ví dụ kiểm tra:

```powershell
curl.exe "https://web-production-33a7ad39.up.railway.app/api/v1/products?per_page=8&sort=newest"
```

Plugin shortcode mẫu nằm trong [`wordpress-plugin/shoponline-products.php`](wordpress-plugin/shoponline-products.php). Cài plugin trên WordPress có hỗ trợ plugin, rồi thêm shortcode `[shoponline_products]` vào trang muốn hiển thị sản phẩm; có thể giới hạn số sản phẩm bằng `[shoponline_products limit="8"]`. Plugin lấy dữ liệu từ Laravel bằng yêu cầu máy chủ WordPress, nên không cần bật CORS.

Nếu dùng WordPress.com gói miễn phí, kiểm tra trước xem tài khoản có cho cài plugin tùy chỉnh không. Nếu không, cần dùng WordPress tự host trên hosting cho phép cài plugin hoặc gói WordPress hỗ trợ plugin. Sau khi deploy Laravel, thử URL API trước; nếu tên miền Railway thay đổi, cập nhật URL API trong file plugin.

### Mini game Flappy Bird nhận phiếu giảm giá

Trên các trang cửa hàng, khách đăng nhập có thể mở nút Flappy Bird ở góc phải bên dưới. Mỗi cặp cột được máy chủ ghi nhận cộng 0,5% giảm giá; tối đa 60%. Mỗi tài khoản chỉ bắt đầu được một lượt. Khi kết thúc sau ít nhất một cặp cột, hệ thống tạo mã riêng, lưu vào ví tài khoản và cho dùng một lần đến hết ngày nhận; tài khoản khác không thể đổi mã đó.

Lượt chơi, số cột đã vượt và quyền sở hữu phiếu được kiểm tra/lưu phía Laravel, không lấy điểm hoặc phần trăm giảm giá do trình duyệt tự gửi. Cấu trúc lưu trữ được thêm bằng migration `database/migrations/2026_12_07_000001_create_flappy_game_rewards_tables.php`; khi deploy, đảm bảo tiến trình triển khai có chạy `php artisan migrate --force`.

### Tài khoản mẫu (`Tv3DemoSeeder`)

| Vai trò | Email đăng nhập | Mật khẩu | Trạng thái | Ghi chú |
| :--- | :--- | :--- | :--- | :--- |
| **Quản trị viên (`administrator`)** | `admin@collectorsmarket.local` | `Admin@123456` | `active` | Toàn quyền quản trị (B3, B4, B5...) |
| **Nhân viên đơn hàng (`order_staff`)** | `orderstaff@collectorsmarket.local` | `Staff@123456` | `active` | Quyền xem/cập nhật đơn hàng & xem khách hàng |
| **Khách hàng 1 (`customer`)** | `khachhang1@collectorsmarket.local` | `Customer@123456` | `active` | Có sẵn đơn `CM202611130001` (`preparing`) và `CM202611130002` (`shipping`) |
| **Khách hàng 2 (`customer`)** | `khachhang2@collectorsmarket.local` | `Customer@123456` | `active` | Có sẵn đơn `CM202611130003` (`completed`) |
| **Khách hàng bị khóa (`customer`)** | `khachkhoa@collectorsmarket.local` | `Customer@123456` | `locked` | Dùng để kiểm thử chặn đăng nhập tài khoản bị khóa (A6, B4) |

### 3. Mã giảm giá mẫu (`coupons`)

- `COLLECTOR10`: Giảm **10%** (tối đa `100.000 đ`) cho đơn hàng có tạm tính từ `300.000 đ`.
- `GIAM50K`: Giảm cố định **50.000 đ** cho đơn hàng có tạm tính từ `500.000 đ`.
- `EXPIRED20`: Mã giảm giá đã hết hạn (dùng để kiểm thử thông báo lỗi mã hết hạn).

### Chạy kiểm thử tự động

```bash
vendor/bin/phpunit tests/Feature/PublicProductsApiTest.php
php artisan test --filter=AuthTest
php artisan test --filter=PromotionAndCouponAdminTest
php artisan test --filter=CartAndCheckoutTest
php artisan test --filter=OrderManagementAdminTest
php artisan test --filter=AccountAndOrderHistoryTest
php artisan test --filter=CustomerManagementAdminTest
php artisan test --filter=AdminProductManagementTest
```
