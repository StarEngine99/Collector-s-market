@extends('layouts.app')

@section('title', 'Tỉ lệ & thể lệ Cầu Nguyện')

@section('content')
    <div class="container" style="max-width: 900px;">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-lg-5">
                <span class="badge text-bg-dark mb-3"><i class="bi bi-stars me-1"></i> COLLECTOR MARKET</span>
                <h1 class="h2 fw-bold">Tỉ lệ &amp; thể lệ Cầu Nguyện</h1>
                <p class="text-muted">Các lượt quay sử dụng điểm thưởng hoặc được tặng miễn phí; không có hình thức mua lượt bằng tiền.</p>

                <h2 class="h5 fw-bold mt-4">Tỉ lệ trong mỗi lượt</h2>
                <ul>
                    <li><strong>Đặc biệt:</strong> {{ rtrim(rtrim(number_format((float) $settings['special_percent'], 2, '.', ''), '0'), '.') }}% — sản phẩm do cửa hàng đưa vào pool, tùy tồn kho.</li>
                    <li><strong>Hiếm:</strong> {{ rtrim(rtrim(number_format((float) $settings['rare_percent'], 2, '.', ''), '0'), '.') }}% — voucher giảm 10% cho đơn hàng sản phẩm.</li>
                    <li><strong>Thường:</strong> {{ rtrim(rtrim(number_format(max(0, 100 - (float) $settings['special_percent'] - (float) $settings['rare_percent']), 2, '.', ''), '0'), '.') }}% — “Chúc bạn may mắn lần sau”.</li>
                </ul>

                <h2 class="h5 fw-bold mt-4">Bảo hiểm và lượt quay 10</h2>
                <ul>
                    <li>Lượt thứ {{ $settings['pity_threshold'] }} kể từ lần trúng Đặc biệt gần nhất sẽ chắc chắn trúng Đặc biệt.</li>
                    <li>Bộ đếm bảo hiểm về 0 ngay khi trúng Đặc biệt, kể cả trúng tự nhiên.</li>
                    <li>Mỗi lần quay 10 lượt bảo đảm ít nhất một phần thưởng Hiếm trở lên.</li>
                    <li>@if ($special_available)
                            Pool hiện có phần thưởng Đặc biệt khả dụng.
                        @else
                            Pool hiện chưa có phần thưởng Đặc biệt khả dụng. Nếu bảo hiểm đã đến hạn, lượt quay sẽ tạm dừng đến khi có hàng; lượt và bảo hiểm chưa bị trừ.
                        @endif
                    </li>
                </ul>

                <h2 class="h5 fw-bold mt-4">Nhận lượt</h2>
                <ul>
                    <li>Đăng nhập mỗi ngày nhận {{ $settings['daily_login_spins'] }} lượt.</li>
                    <li>Đơn hàng hoàn tất nhận {{ $settings['completed_order_spins'] }} lượt; lượt chưa dùng sẽ bị thu hồi nếu đơn được hoàn trả.</li>
                    <li>Đổi {{ number_format((int) $settings['points_per_spin']) }} điểm thưởng lấy 1 lượt.</li>
                    <li>Không thể mua lượt quay bằng tiền thật. Kết quả được tạo phía máy chủ.</li>
                </ul>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    @auth
                        <a href="{{ route('wish.index') }}" class="btn btn-primary">Đến trang Cầu Nguyện</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">Đăng nhập để tham gia</a>
                    @endauth
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary">Về trang chủ</a>
                </div>
            </div>
        </div>
    </div>
@endsection
