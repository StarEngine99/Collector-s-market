@extends('layouts.admin')

@section('title', 'Quản lý Cầu Nguyện')

@section('content')
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Cầu Nguyện (Gacha)</h1>
                <p class="text-muted mb-0">Quản lý pool, tỉ lệ, lịch sử quay và phiếu nhận thưởng.</p>
            </div>
            <a class="btn btn-outline-primary" href="{{ route('wish.terms') }}" target="_blank" rel="noopener">Xem thể lệ công khai</a>
        </div>

        <div class="row g-3 mb-4">
            @foreach ([
                ['Tổng lượt quay', $stats['spins'], 'bi-arrow-repeat'],
                ['Trúng Đặc biệt', $stats['special_wins'], 'bi-stars'],
                ['Voucher Hiếm', $stats['rare_wins'], 'bi-ticket-perforated'],
                ['Tồn kho hữu hạn', $stats['finite_stock'], 'bi-box-seam'],
                ['Sản phẩm không giới hạn', $stats['unlimited_items'], 'bi-infinity'],
                ['Phiếu chờ duyệt', $stats['pending_claims'], 'bi-card-checklist'],
            ] as [$label, $value, $icon])
                <div class="col-6 col-xl-2">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="small text-muted">{{ $label }}</div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <strong class="fs-4">{{ number_format($value) }}</strong>
                                <i class="bi {{ $icon }} fs-4 text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white"><h2 class="h5 fw-bold mb-0">Cài đặt Cầu Nguyện</h2></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.wishes.settings.update') }}" class="row g-3">
                            @csrf
                            @method('PUT')
                            <div class="col-md-6">
                                <label class="form-label" for="pointsPerSpin">Điểm đổi 1 lượt</label>
                                <input id="pointsPerSpin" class="form-control" type="number" min="1" max="1000000" name="points_per_spin" value="{{ old('points_per_spin', $settings['points_per_spin']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="pityThreshold">Ngưỡng bảo hiểm</label>
                                <input id="pityThreshold" class="form-control" type="number" min="1" max="10000" name="pity_threshold" value="{{ old('pity_threshold', $settings['pity_threshold']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="specialRate">Tỉ lệ Đặc biệt (%)</label>
                                <input id="specialRate" class="form-control" type="number" min="0" max="100" step="0.01" name="special_percent" value="{{ old('special_percent', $settings['special_percent']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="rareRate">Tỉ lệ Hiếm (%)</label>
                                <input id="rareRate" class="form-control" type="number" min="0" max="100" step="0.01" name="rare_percent" value="{{ old('rare_percent', $settings['rare_percent']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="voucherExpiry">Hạn voucher (ngày)</label>
                                <input id="voucherExpiry" class="form-control" type="number" min="1" max="3650" name="rare_expiry_days" value="{{ old('rare_expiry_days', $settings['rare_expiry_days']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="dailySpins">Lượt khi đăng nhập/ngày</label>
                                <input id="dailySpins" class="form-control" type="number" min="0" max="10" name="daily_login_spins" value="{{ old('daily_login_spins', $settings['daily_login_spins']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="orderSpins">Lượt mỗi đơn hoàn tất</label>
                                <input id="orderSpins" class="form-control" type="number" min="0" max="100" name="completed_order_spins" value="{{ old('completed_order_spins', $settings['completed_order_spins']) }}" required>
                            </div>
                            <div class="col-12">
                                <p class="small text-muted mb-2">Tỉ lệ Thường là phần còn lại. Tỉ lệ Đặc biệt + Hiếm không được vượt 100%.</p>
                                <button class="btn btn-primary" type="submit">Lưu cài đặt</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-xl-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white"><h2 class="h5 fw-bold mb-0">Thêm sản phẩm Đặc biệt</h2></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.wishes.items.store') }}" class="row g-3 align-items-end">
                            @csrf
                            <div class="col-md-8">
                                <label class="form-label" for="wishProduct">Sản phẩm</label>
                                <select id="wishProduct" name="MaSanPham" class="form-select" required>
                                    <option value="">Chọn sản phẩm</option>
                                    @foreach ($products as $product)
                                        @if (!$items->contains('MaSanPham', $product->MaSanPham))
                                            <option value="{{ $product->MaSanPham }}" @selected(old('MaSanPham') == $product->MaSanPham)>
                                                #{{ $product->MaSanPham }} · {{ $product->TenSanPham }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="wishStock">Tồn kho</label>
                                <input id="wishStock" name="SoLuongTon" class="form-control" type="number" min="0" max="1000000" value="{{ old('SoLuongTon') }}" placeholder="Để trống = không giới hạn">
                            </div>
                            <div class="col-12">
                                <p class="small text-muted mb-2">Tồn kho 0 sẽ tự bị loại khỏi pool. Có thể thêm không giới hạn sản phẩm khác nhau.</p>
                                <button class="btn btn-primary" type="submit">Thêm vào pool</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h2 class="h5 fw-bold mb-0">Pool phần thưởng Đặc biệt</h2></div>
            <div class="card-body">
                @if ($items->isEmpty())
                    <p class="text-muted mb-0">Chưa có sản phẩm trong pool.</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Sản phẩm</th><th>Tồn kho</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
                            <tbody>
                                @foreach ($items as $item)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @if ($item->HinhAnh)
                                                    <img src="{{ asset($item->HinhAnh) }}" alt="" width="48" height="48" class="rounded object-fit-cover">
                                                @endif
                                                <div>
                                                    <strong>{{ $item->TenSanPham }}</strong>
                                                    <div class="small text-muted">ID #{{ $item->MaSanPham }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <form id="wish-item-{{ $item->MaWishItem }}" method="POST" action="{{ route('admin.wishes.items.update', $item->MaWishItem) }}">
                                                @csrf
                                                @method('PUT')
                                                <input class="form-control form-control-sm" type="number" name="SoLuongTon" min="0" max="1000000"
                                                       value="{{ $item->SoLuongTon }}" placeholder="Không giới hạn" aria-label="Tồn kho">
                                            </form>
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm" name="TrangThai" form="wish-item-{{ $item->MaWishItem }}" aria-label="Trạng thái">
                                                <option value="active" @selected($item->TrangThai === 'active')>Đang phát</option>
                                                <option value="inactive" @selected($item->TrangThai === 'inactive')>Tạm ngừng</option>
                                            </select>
                                            @if ($item->SoLuongTon !== null && (int) $item->SoLuongTon === 0)
                                                <span class="badge text-bg-secondary mt-1">Hết tồn</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex justify-content-end gap-2">
                                                <button class="btn btn-sm btn-outline-primary" type="submit" form="wish-item-{{ $item->MaWishItem }}">Lưu</button>
                                                <form method="POST" action="{{ route('admin.wishes.items.destroy', $item->MaWishItem) }}" onsubmit="return confirm('Xóa/ngừng phát sản phẩm này?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <section class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h2 class="h5 fw-bold mb-0">Phiếu nhận thưởng</h2></div>
            <div class="card-body">
                @if ($claims->isEmpty())
                    <p class="text-muted mb-0">Chưa có phiếu nhận thưởng.</p>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Khách hàng</th><th>Phần thưởng</th><th>Giao hàng</th><th>Cập nhật</th></tr></thead>
                            <tbody>
                                @foreach ($claims as $claim)
                                    <tr>
                                        <td>{{ $claim->TenTaiKhoan }}<div class="small text-muted">{{ $claim->Email }}</div></td>
                                        <td>{{ $claim->TenSanPham }}<div class="small text-muted">Phiếu #{{ $claim->MaWishClaim }}</div></td>
                                        <td>
                                            <div>{{ $claim->TenNguoiNhan ?: 'Chưa nhập tên' }}</div>
                                            <div class="small">{{ $claim->SoDienThoai ?: 'Chưa nhập số điện thoại' }}</div>
                                            <div class="small text-muted">{{ $claim->DiaChiGiaoHang ?: 'Chưa nhập địa chỉ' }}</div>
                                        </td>
                                        <td style="min-width: 290px;">
                                            <form method="POST" action="{{ route('admin.wishes.claims.update', $claim->MaWishClaim) }}" class="d-grid gap-2">
                                                @csrf
                                                @method('PUT')
                                                <select class="form-select form-select-sm" name="TrangThai" required>
                                                    @foreach (['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'shipped' => 'Đang giao', 'delivered' => 'Đã giao', 'rejected' => 'Từ chối'] as $value => $label)
                                                        <option value="{{ $value }}" @selected($claim->TrangThai === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <input class="form-control form-control-sm" name="MaVanDon" maxlength="100" value="{{ $claim->MaVanDon }}" placeholder="Mã vận đơn (nếu có)">
                                                <textarea class="form-control form-control-sm" name="GhiChuAdmin" maxlength="1000" rows="2" placeholder="Ghi chú">{{ $claim->GhiChuAdmin }}</textarea>
                                                <button class="btn btn-sm btn-primary" type="submit">Cập nhật phiếu</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{ $claims->links() }}
                @endif
            </div>
        </section>

        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h2 class="h5 fw-bold mb-0">Lịch sử toàn hệ thống</h2></div>
            <div class="card-body">
                @if ($history->isEmpty())
                    <p class="text-muted mb-0">Chưa có lượt quay.</p>
                @else
                    <div class="row g-3">
                        @foreach ($history as $entry)
                            <div class="col-md-6 col-xl-4">
                                <div class="small text-muted mb-1">{{ $entry->HoTen }} · {{ $entry->Email }} · {{ \Illuminate\Support\Carbon::parse($entry->NgayQuay)->format('d/m/Y H:i') }}</div>
                                @include('wish.partials.reward-card', [
                                    'rarity' => $entry->HangThuong,
                                    'title' => $entry->TenPhanThuong,
                                    'caption' => 'Pity: ' . $entry->SoThuTuPity,
                                    'imageUrl' => $entry->HinhAnh ? asset($entry->HinhAnh) : null,
                                    'pityStep' => null,
                                    'claimStatus' => null,
                                ])
                            </div>
                        @endforeach
                    </div>
                    {{ $history->links() }}
                @endif
            </div>
        </section>
    </div>
@endsection
