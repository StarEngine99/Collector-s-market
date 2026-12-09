@extends('layouts.app')
{{-- Giao diện danh sách cho tài khoản khách hàng. --}}

@section('title', 'Tài khoản cá nhân | Collector\'s Market')

@section('content')
    @php
        $avatarUrl = $avatarUrl ?? null;
    @endphp

<div class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Tài khoản cá nhân</h1>
            <p class="text-muted mb-0">Xin chào <strong>{{ $user->HoTen }}</strong> ({{ $user->Email }})</p>
        </div>
        <div class="d-flex gap-2">
            @can('users.manage')
                <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                    <i class="bi bi-speedometer2 me-1"></i> Bảng điều khiển quản trị
                </a>
            @endcan
            <a href="{{ route('account.orders.index') }}" class="btn btn-outline-primary">
                Lịch sử đơn hàng
            </a>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-danger">Đăng xuất</button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Thành viên {{ $loyalty['member']->TenHang }}</h2>
                    <p class="text-muted mb-0">
                        Tổng chi tiêu: {{ number_format((float) $loyalty['member']->TongChiTieu, 0, ',', '.') }} đ
                        · Giảm giá {{ number_format((float) $loyalty['member']->PhanTramGiam, 0, ',', '.') }}%
                    </p>
                </div>
                <div class="text-end">
                    <div class="h4 fw-bold text-primary mb-0">{{ number_format((int) $loyalty['member']->DiemThuong, 0, ',', '.') }}</div>
                    <div class="small text-muted">điểm thưởng</div>
                </div>
            </div>

            @if ($loyalty['next_tier'])
                <div class="d-flex justify-content-between small mt-4 mb-2">
                    <span>Tiến độ lên {{ $loyalty['next_tier']->TenHang }}</span>
                    <span>Còn {{ number_format((float) $loyalty['remaining'], 0, ',', '.') }} đ để lên {{ $loyalty['next_tier']->TenHang }}</span>
                </div>
                <div class="progress" role="progressbar"
                     aria-label="Tiến độ lên hạng tiếp theo"
                     aria-valuenow="{{ $loyalty['progress'] }}"
                     aria-valuemin="0"
                     aria-valuemax="100">
                    <div class="progress-bar" style="width: {{ $loyalty['progress'] }}%">{{ $loyalty['progress'] }}%</div>
                </div>
            @else
                <div class="small text-success mt-3">Bạn đang ở hạng thành viên cao nhất.</div>
            @endif

            <h3 class="h6 fw-bold mt-4">Lịch sử điểm thưởng</h3>
            @if ($loyalty['logs']->isEmpty())
                <p class="small text-muted mb-0">Chưa có giao dịch điểm.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Thời gian</th><th>Nội dung</th><th class="text-end">Thay đổi</th><th class="text-end">Số dư</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($loyalty['logs'] as $log)
                                <tr>
                                    <td class="text-nowrap">{{ $log->NgayTao }}</td>
                                    <td>
                                        {{ $log->GhiChu }}
                                        @if ($log->SoDonHang)
                                            <span class="text-muted">({{ $log->SoDonHang }})</span>
                                        @endif
                                    </td>
                                    <td class="text-end {{ (int) $log->DiemThayDoi > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ (int) $log->DiemThayDoi > 0 ? '+' : '' }}{{ number_format((int) $log->DiemThayDoi, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end">{{ number_format((int) $log->SoDuSauThayDoi, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="row g-4">
        {{-- Thông tin cá nhân --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h2 class="h5 fw-bold mb-0">Thông tin cá nhân</h2>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="editProfileButton">
                            <i class="bi bi-pencil me-1"></i>Chỉnh sửa
                        </button>
                    </div>

                    <div id="profileSummary">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div id="accountAvatar"
                                 class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0"
                                 data-avatar-persisted="{{ $avatarUrl ? 'true' : 'false' }}"
                                 style="width:88px;height:88px;background:linear-gradient(135deg,#5368e8,#7c3aed);font-size:28px;overflow:hidden;">
                                @if ($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="Avatar của {{ $user->HoTen }}" style="width:100%;height:100%;object-fit:cover;">
                                @else
                                    {{ mb_strtoupper(mb_substr($user->HoTen, 0, 1)) }}
                                @endif
                            </div>
                            <div>
                                <form id="avatarUploadForm" method="POST" action="{{ route('account.avatar.update') }}" enctype="multipart/form-data">
                                    @csrf
                                    <label for="avatarInput" class="btn btn-sm btn-outline-secondary mb-0">
                                        <i class="bi bi-camera me-1"></i>Đổi avatar
                                    </label>
                                    <input id="avatarInput" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="d-none">
                                </form>
                                <div id="avatarStatus" class="small text-muted mt-1" role="status" aria-live="polite"></div>
                            </div>
                        </div>
                        <div class="mb-2"><span class="text-muted small d-block">Tên</span><strong>{{ $user->HoTen }}</strong></div>
                        <div class="mb-2"><span class="text-muted small d-block">Số điện thoại</span><strong>{{ $user->SoDienThoai ?: 'Chưa cập nhật' }}</strong></div>
                        @php
                            $defaultAddress = $addresses->firstWhere('MacDinh', 1) ?? $addresses->first();
                        @endphp
                        <div>
                            <span class="text-muted small d-block">Địa chỉ</span>
                            @if($defaultAddress)
                                <strong>{{ $defaultAddress->DiaChiChiTiet }}, {{ $defaultAddress->PhuongXa }}, {{ $defaultAddress->QuanHuyen }}, {{ $defaultAddress->TinhThanh }}</strong>
                            @else
                                <strong>Chưa có địa chỉ</strong>
                            @endif
                        </div>
                    </div>

                    <form id="profileEditForm"
                          action="{{ route('account.profile.update') }}"
                          method="POST"
                          novalidate
                          class="d-none">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="HoTen" class="form-label fw-semibold">Tên</label>
                            <input type="text" id="HoTen" name="HoTen" value="{{ old('HoTen', $user->HoTen) }}"
                                   class="form-control @error('HoTen') is-invalid @enderror" required maxlength="150">
                            @error('HoTen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label for="SoDienThoai" class="form-label fw-semibold">Số điện thoại</label>
                            <input type="text" id="SoDienThoai" name="SoDienThoai"
                                   value="{{ old('SoDienThoai', $user->SoDienThoai) }}"
                                   class="form-control @error('SoDienThoai') is-invalid @enderror"
                                   maxlength="20" placeholder="0901234567">
                            @error('SoDienThoai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Lưu</button>
                            <button type="button" class="btn btn-outline-secondary" id="cancelProfileEdit">Hủy</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Đổi mật khẩu --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Đổi mật khẩu</h2>
                    <form action="{{ route('account.password.update') }}" method="POST" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="MatKhauHienTai" class="form-label fw-semibold">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                            <input
                                type="password"
                                id="MatKhauHienTai"
                                name="MatKhauHienTai"
                                class="form-control @error('MatKhauHienTai') is-invalid @enderror"
                                required
                            >
                            @error('MatKhauHienTai')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="MatKhau" class="form-label fw-semibold">Mật khẩu mới <span class="text-danger">*</span></label>
                            <input
                                type="password"
                                id="MatKhau"
                                name="MatKhau"
                                class="form-control @error('MatKhau') is-invalid @enderror"
                                required
                                minlength="8"
                                placeholder="Tối thiểu 8 ký tự"
                            >
                            @error('MatKhau')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="MatKhau_confirmation" class="form-label fw-semibold">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                            <input
                                type="password"
                                id="MatKhau_confirmation"
                                name="MatKhau_confirmation"
                                class="form-control"
                                required
                                minlength="8"
                            >
                        </div>

                        <button type="submit" class="btn btn-outline-primary">Cập nhật mật khẩu</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Sổ địa chỉ giao hàng</h2>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('account.addresses.store') }}" method="POST" class="border rounded p-3 mb-4">
                @csrf
                <h3 class="h6 fw-bold mb-3">Thêm địa chỉ mới</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="new_TenNguoiNhan" class="form-label">Người nhận</label>
                        <input id="new_TenNguoiNhan" name="TenNguoiNhan" class="form-control" required maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label for="new_SoDienThoai" class="form-label">Số điện thoại</label>
                        <input id="new_SoDienThoai" name="SoDienThoai" class="form-control" required maxlength="30">
                    </div>
                    <div class="col-md-4">
                        <label for="new_TinhThanh" class="form-label">Tỉnh / thành phố</label>
                        <input id="new_TinhThanh" name="TinhThanh" class="form-control" required maxlength="120">
                    </div>
                    <div class="col-md-4">
                        <label for="new_QuanHuyen" class="form-label">Quận / huyện</label>
                        <input id="new_QuanHuyen" name="QuanHuyen" class="form-control" required maxlength="120">
                    </div>
                    <div class="col-md-4">
                        <label for="new_PhuongXa" class="form-label">Phường / xã</label>
                        <input id="new_PhuongXa" name="PhuongXa" class="form-control" required maxlength="120">
                    </div>
                    <div class="col-12">
                        <label for="new_DiaChiChiTiet" class="form-label">Địa chỉ chi tiết</label>
                        <input id="new_DiaChiChiTiet" name="DiaChiChiTiet" class="form-control" required maxlength="255">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input id="new_MacDinh" name="MacDinh" value="1" type="checkbox" class="form-check-input">
                            <label for="new_MacDinh" class="form-check-label">Đặt làm địa chỉ mặc định</label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-3">Thêm địa chỉ</button>
            </form>

            <div class="row g-3">
                @forelse($addresses as $address)
                    <div class="col-12">
                        <form action="{{ route('account.addresses.update', $address->MaDiaChi) }}"
                              method="POST" class="border rounded p-3">
                            @csrf
                            @method('PUT')
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h3 class="h6 fw-bold mb-0">
                                    Địa chỉ #{{ $address->MaDiaChi }}
                                    @if($address->MacDinh)
                                        <span class="badge bg-primary ms-1">Mặc định</span>
                                    @endif
                                </h3>
                                <div class="d-flex gap-2">
                                    @unless($address->MacDinh)
                                        <button type="submit" form="default-address-{{ $address->MaDiaChi }}"
                                                class="btn btn-sm btn-outline-primary">Đặt mặc định</button>
                                    @endunless
                                    <button type="submit" form="delete-address-{{ $address->MaDiaChi }}"
                                            class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Bạn có chắc muốn xóa địa chỉ này?');">Xóa</button>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="TenNguoiNhan_{{ $address->MaDiaChi }}" class="form-label">Người nhận</label>
                                    <input id="TenNguoiNhan_{{ $address->MaDiaChi }}" name="TenNguoiNhan"
                                           value="{{ $address->TenNguoiNhan }}" class="form-control" required maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label for="SoDienThoai_{{ $address->MaDiaChi }}" class="form-label">Số điện thoại</label>
                                    <input id="SoDienThoai_{{ $address->MaDiaChi }}" name="SoDienThoai"
                                           value="{{ $address->SoDienThoai }}" class="form-control" required maxlength="30">
                                </div>
                                <div class="col-md-4">
                                    <label for="TinhThanh_{{ $address->MaDiaChi }}" class="form-label">Tỉnh / thành phố</label>
                                    <input id="TinhThanh_{{ $address->MaDiaChi }}" name="TinhThanh"
                                           value="{{ $address->TinhThanh }}" class="form-control" required maxlength="120">
                                </div>
                                <div class="col-md-4">
                                    <label for="QuanHuyen_{{ $address->MaDiaChi }}" class="form-label">Quận / huyện</label>
                                    <input id="QuanHuyen_{{ $address->MaDiaChi }}" name="QuanHuyen"
                                           value="{{ $address->QuanHuyen }}" class="form-control" required maxlength="120">
                                </div>
                                <div class="col-md-4">
                                    <label for="PhuongXa_{{ $address->MaDiaChi }}" class="form-label">Phường / xã</label>
                                    <input id="PhuongXa_{{ $address->MaDiaChi }}" name="PhuongXa"
                                           value="{{ $address->PhuongXa }}" class="form-control" required maxlength="120">
                                </div>
                                <div class="col-12">
                                    <label for="DiaChiChiTiet_{{ $address->MaDiaChi }}" class="form-label">Địa chỉ chi tiết</label>
                                    <input id="DiaChiChiTiet_{{ $address->MaDiaChi }}" name="DiaChiChiTiet"
                                           value="{{ $address->DiaChiChiTiet }}" class="form-control" required maxlength="255">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-primary mt-3">Lưu địa chỉ</button>
                        </form>
                        <form id="default-address-{{ $address->MaDiaChi }}"
                              action="{{ route('account.addresses.default', $address->MaDiaChi) }}" method="POST" class="d-none">
                            @csrf
                            @method('PATCH')
                        </form>
                        <form id="delete-address-{{ $address->MaDiaChi }}"
                              action="{{ route('account.addresses.destroy', $address->MaDiaChi) }}" method="POST" class="d-none">
                            @csrf
                            @method('DELETE')
                        </form>
                    </div>
                @empty
                    <div class="col-12 text-muted">Bạn chưa lưu địa chỉ giao hàng nào.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Yêu thích, đã mua, phiếu giảm và đánh giá --}}
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white pt-3 pb-0">
            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabFavorites" type="button">Yêu thích</button></li>
                <li class="nav-item">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabWishlistAlerts" type="button">
                        Thông báo
                        @if (($notificationUnreadCount ?? 0) > 0)
                            <span class="badge text-bg-danger ms-1">{{ $notificationUnreadCount }}</span>
                        @endif
                    </button>
                </li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPurchased" type="button">Đã mua</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCoupons" type="button">Phiếu giảm</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabWishClaims" type="button">Phiếu nhận thưởng</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReviews" type="button">Đã đánh giá</button></li>
            </ul>
        </div>
        <div class="tab-content card-body">
            <div class="tab-pane fade show active" id="tabFavorites">
                @if($favoriteProducts->isEmpty())
                    <div class="text-muted text-center py-3">Bạn chưa yêu thích sản phẩm nào.</div>
                @else
                    <div class="row g-3">
                        @foreach($favoriteProducts as $product)
                            <div class="col-6 col-md-3">
                                <a href="{{ route('products.show', $product->DuongDan) }}" class="text-decoration-none text-dark">
                                    <div class="border rounded p-2 h-100">
                                        <img src="{{ $product->HinhAnh ? asset($product->HinhAnh) : asset('images/no-image.png') }}" class="w-100 rounded mb-2" style="height:120px;object-fit:contain;background-color:#fff;" alt="{{ $product->TenSanPham }}">
                                        <div class="fw-semibold small">{{ $product->TenSanPham }}</div>
                                        @if ((int) $product->SoLuongTon <= 0)
                                            <div class="badge bg-secondary mt-2">Tạm hết hàng</div>
                                        @else
                                            <div class="badge bg-success mt-2">Còn {{ (int) $product->SoLuongTon }} sản phẩm</div>
                                        @endif
                                        @if ((int) $product->ThongBaoHetHang === 1 || (int) $product->ThongBaoGiamGia === 1)
                                            <div class="small text-primary mt-2">
                                                <i class="bi bi-bell-fill me-1"></i>Đã bật thông báo
                                            </div>
                                        @endif
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="tab-pane fade" id="tabWishlistAlerts">
                @php
                    $accountNotifications = $notifications ?? collect();
                @endphp
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h6 fw-bold mb-0">Thông báo của bạn</h3>
                    <div class="d-flex gap-2">
                        @if (Route::has('notifications.index'))
                            <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary">Xem tất cả</a>
                        @endif
                        @if ($accountNotifications->isNotEmpty() || $wishlistAlerts->isNotEmpty())
                            <form action="{{ Route::has('notifications.read-all') ? route('notifications.read-all') : route('account.wishlist.alerts.read') }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm btn-outline-primary">Đánh dấu đã đọc</button>
                            </form>
                        @endif
                    </div>
                </div>
                @if ($accountNotifications->isEmpty() && $wishlistAlerts->isEmpty())
                    <div class="text-muted text-center py-3">Chưa có thông báo nào.</div>
                @else
                    <div class="list-group">
                        @foreach ($accountNotifications as $notice)
                            <a href="{{ Route::has('notifications.open') ? route('notifications.open', $notice->MaThongBao) : ($notice->DuongDanDich ?? '#') }}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge {{ $notice->BadgeClass }}">{{ $notice->NhanLoai }}</span>
                                        <span class="fw-semibold">{{ $notice->TieuDe }}</span>
                                    </div>
                                    <div class="small">{{ $notice->NoiDung }}</div>
                                    <div class="small text-muted mt-1">
                                        {{ $notice->NgayTao ? \Illuminate\Support\Carbon::parse($notice->NgayTao)->format('d/m/Y H:i') : '' }}
                                    </div>
                                </div>
                                @if (! $notice->DaDoc)
                                    <span class="badge bg-primary">Mới</span>
                                @endif
                            </a>
                        @endforeach
                        @if ($accountNotifications->isEmpty())
                            @foreach ($wishlistAlerts as $alert)
                                <a href="{{ route('products.show', $alert->DuongDan) }}"
                                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <div class="fw-semibold">{{ $alert->NoiDung }}</div>
                                        <div class="small text-muted">{{ $alert->TenSanPham }} · {{ $alert->NgayTao }}</div>
                                    </div>
                                    @if ($alert->DaDocLuc === null)
                                        <span class="badge bg-primary">Mới</span>
                                    @endif
                                </a>
                            @endforeach
                        @endif
                    </div>
                @endif
            </div>
            <div class="tab-pane fade" id="tabPurchased">
                @if($purchasedProducts->isEmpty())
                    <div class="text-muted text-center py-3">Bạn chưa có sản phẩm đã mua.</div>
                @else
                    <div class="row g-3">
                        @foreach($purchasedProducts as $product)
                            <div class="col-6 col-md-3">
                            @php
                                $productCanBeViewed = $product->NgayXoa === null
                                    && in_array($product->TrangThai, ['active', 'out_of_stock'], true)
                                    && $product->TrangThaiDanhMuc === 'active'
                                    && $product->NgayXoaDanhMuc === null;
                            @endphp
                            <div class="border rounded p-2 h-100">
                                @if ($productCanBeViewed)
                                    <a href="{{ route('products.show', $product->DuongDan) }}" class="text-decoration-none text-dark">
                                @endif
                                    @if ($productCanBeViewed && $product->HinhAnh)
                                        <img src="{{ asset($product->HinhAnh) }}" class="w-100 rounded mb-2" style="height:120px;object-fit:contain;background-color:#fff;" alt="{{ $product->TenSanPham }}">
                                    @else
                                        <div class="d-flex align-items-center justify-content-center bg-light rounded mb-2 text-muted" style="height:120px;">
                                            <i class="bi bi-box-seam fs-2" aria-hidden="true"></i>
                                        </div>
                                    @endif
                                        <div class="fw-semibold small">{{ $product->TenSanPham }}</div>
                                @if ($productCanBeViewed)
                                    </a>
                                @else
                                    <div class="text-muted small">Sản phẩm đã ngừng kinh doanh</div>
                                @endif
                                <div class="text-muted small">Đã mua {{ (int)$product->SoLuongDaMua }}</div>
                            </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="tab-pane fade" id="tabCoupons">
                @if($ownedCoupons->isEmpty())
                    <div class="text-muted text-center py-3">Bạn chưa sở hữu phiếu giảm giá.</div>
                @else
                    <div class="d-grid gap-2">
                        @foreach($ownedCoupons as $coupon)
                            <div class="border rounded p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="badge bg-primary font-monospace">{{ $coupon->MaUuDai }}</span>
                                    <div class="small text-muted mt-1">
                                        {{ $coupon->LoaiGiamGia === 'percent' ? 'Giảm ' . rtrim(rtrim(number_format((float)$coupon->GiaTriGiam, 2, ',', '.'), '0'), ',') . '%' : 'Giảm ' . number_format((float)$coupon->GiaTriGiam, 0, ',', '.') . ' đ' }}
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('cart.coupon.apply') }}">
                                    @csrf
                                    <input type="hidden" name="MaUuDai" value="{{ $coupon->MaUuDai }}">
                                    <button type="submit" class="btn btn-sm btn-primary">Dùng phiếu</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="tab-pane fade" id="tabWishClaims">
                @if ($wishClaims->isEmpty())
                    <div class="text-muted text-center py-3">
                        Bạn chưa nhận được sản phẩm Đặc biệt nào.
                        <a href="{{ route('wish.index') }}" class="d-block mt-2">Đến Cầu Nguyện</a>
                    </div>
                @else
                    <div class="d-grid gap-3">
                        @foreach ($wishClaims as $claim)
                            @php
                                $claimStatusLabels = [
                                    'pending' => 'Chờ duyệt',
                                    'approved' => 'Đã duyệt',
                                    'shipped' => 'Đang giao',
                                    'delivered' => 'Đã giao',
                                    'rejected' => 'Từ chối',
                                ];
                                $claimCaption = 'Trạng thái: ' . ($claimStatusLabels[$claim->TrangThai] ?? $claim->TrangThai);
                                if ($claim->MaVanDon) {
                                    $claimCaption .= ' · Mã vận đơn: ' . $claim->MaVanDon;
                                }
                            @endphp
                            @include('wish.partials.reward-card', [
                                'rarity' => 'special',
                                'title' => $claim->TenSanPham,
                                'caption' => $claimCaption,
                                'imageUrl' => $claim->HinhAnh ? asset($claim->HinhAnh) : null,
                                'pityStep' => null,
                                'claimStatus' => null,
                            ])
                            @if (in_array($claim->TrangThai, ['pending', 'approved'], true))
                                <form action="{{ route('account.wish-claims.address.update', $claim->MaWishClaim) }}" method="POST" class="row g-2">
                                    @csrf
                                    @method('PUT')
                                    <div class="col-md-4">
                                        <input name="TenNguoiNhan" class="form-control" maxlength="150" required
                                               value="{{ old('TenNguoiNhan', $claim->TenNguoiNhan) }}" placeholder="Tên người nhận">
                                    </div>
                                    <div class="col-md-4">
                                        <input name="SoDienThoai" class="form-control" maxlength="30" required
                                               value="{{ old('SoDienThoai', $claim->SoDienThoai) }}" placeholder="Số điện thoại">
                                    </div>
                                    <div class="col-md-8">
                                        <input name="DiaChiGiaoHang" class="form-control" maxlength="2000" required
                                               value="{{ old('DiaChiGiaoHang', $claim->DiaChiGiaoHang) }}" placeholder="Địa chỉ giao hàng">
                                    </div>
                                    <div class="col-md-4">
                                        <button class="btn btn-outline-primary w-100" type="submit">Lưu thông tin nhận</button>
                                    </div>
                                </form>
                            @elseif ($claim->GhiChuAdmin)
                                <div class="small text-muted">Ghi chú cửa hàng: {{ $claim->GhiChuAdmin }}</div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="tab-pane fade" id="tabReviews">
                @if($reviewedProducts->isEmpty())
                    <div class="text-muted text-center py-3">Bạn chưa đánh giá sản phẩm nào.</div>
                @else
                    <div class="d-grid gap-3">
                        @foreach($reviewedProducts as $review)
                            <div class="border rounded p-3">
                                <a href="{{ route('products.show', $review->DuongDan) }}" class="fw-semibold text-decoration-none">{{ $review->TenSanPham }}</a>
                                <div class="text-warning my-1">
                                    @for($star=1;$star<=5;$star++)
                                        <i class="bi bi-star{{ $star <= (int)$review->SoSao ? '-fill' : '' }}"></i>
                                    @endfor
                                </div>
                                <div class="small text-muted">{{ $review->NoiDung }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Đơn hàng gần đây --}}
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h2 class="h5 fw-bold mb-0">Đơn hàng gần đây</h2>
            <a href="{{ route('account.orders.index') }}" class="btn btn-sm btn-link text-decoration-none">Xem tất cả &rarr;</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Mã đơn hàng</th>
                            <th>Ngày đặt</th>
                            <th>Thanh toán</th>
                            <th class="text-end">Tổng thanh toán</th>
                            <th class="text-center">Trạng thái đơn</th>
                            <th class="text-end pe-4">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr>
                                <td class="ps-4 fw-bold font-monospace">
                                    <a href="{{ route('account.orders.show', $order->SoDonHang) }}" class="text-decoration-none">
                                        {{ $order->SoDonHang }}
                                    </a>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($order->NgayTao)->format('d/m/Y H:i') }}</td>
                                <td>
                                    <span class="small">{{ \App\Support\OrderStatus::paymentMethodLabel($order->PhuongThucThanhToan) }}</span>
                                    <span class="badge {{ \App\Support\OrderStatus::paymentBadgeClass($order->TrangThaiThanhToan) }} ms-1">
                                        {{ \App\Support\OrderStatus::paymentStatusLabel($order->TrangThaiThanhToan) }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold text-danger">
                                    {{ number_format($order->TongThanhToan, 0, ',', '.') }} đ
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ \App\Support\OrderStatus::badgeClass($order->TrangThai) }}">
                                        {{ \App\Support\OrderStatus::label($order->TrangThai) }}
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('account.orders.show', $order->SoDonHang) }}" class="btn btn-sm btn-outline-primary">
                                        Chi tiết
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Bạn chưa có đơn hàng nào. <a href="{{ route('home') }}">Khám phá sản phẩm ngay</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editButton = document.getElementById('editProfileButton');
    const cancelButton = document.getElementById('cancelProfileEdit');
    const summary = document.getElementById('profileSummary');
    const form = document.getElementById('profileEditForm');

    if (editButton && cancelButton && summary && form) {
        editButton.addEventListener('click', function () {
            summary.classList.add('d-none');
            editButton.classList.add('d-none');
            form.classList.remove('d-none');
        });
        cancelButton.addEventListener('click', function () {
            form.classList.add('d-none');
            summary.classList.remove('d-none');
            editButton.classList.remove('d-none');
        });
    }

    const avatarInput = document.getElementById('avatarInput');
    const avatar = document.getElementById('accountAvatar');
    const avatarForm = document.getElementById('avatarUploadForm');
    const avatarStatus = document.getElementById('avatarStatus');

    if (avatarInput && avatar && avatarForm && avatarStatus) {
        function renderAvatar(src) {
            const image = document.createElement('img');
            image.src = src;
            image.alt = 'Avatar';
            image.style.width = '100%';
            image.style.height = '100%';
            image.style.objectFit = 'cover';
            avatar.replaceChildren(image);
        }

        async function saveAvatar(file) {
            const formData = new FormData();
            formData.append('avatar', file);
            const response = await fetch(avatarForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: formData
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.errors?.avatar?.[0] || result.message || 'Không thể lưu avatar.');
            }

            localStorage.removeItem('shopAvatar');
            renderAvatar(result.url + '?v=' + Date.now());
        }

        const savedAvatar = localStorage.getItem('shopAvatar');
        if (savedAvatar && avatar.dataset.avatarPersisted !== 'true') {
            renderAvatar(savedAvatar);
            fetch(savedAvatar)
                .then((response) => response.blob())
                .then((blob) => {
                    const extensions = {
                        'image/jpeg': 'jpg',
                        'image/png': 'png',
                        'image/webp': 'webp'
                    };
                    const extension = extensions[blob.type];
                    if (!extension) throw new Error('Avatar cũ cần được tải lên lại dưới dạng JPG, PNG hoặc WebP.');
                    return saveAvatar(new File([blob], 'avatar.' + extension, { type: blob.type }));
                })
                .then(() => {
                    avatar.dataset.avatarPersisted = 'true';
                    avatarStatus.textContent = 'Đã đồng bộ avatar vào tài khoản.';
                })
                .catch((error) => {
                    avatarStatus.textContent = error.message;
                });
        } else if (avatar.dataset.avatarPersisted === 'true') {
            localStorage.removeItem('shopAvatar');
        }

        avatarInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function () {
                renderAvatar(reader.result);
            };
            reader.readAsDataURL(file);
            avatarStatus.textContent = 'Đang lưu avatar...';
            saveAvatar(file)
                .then(() => {
                    avatar.dataset.avatarPersisted = 'true';
                    avatarStatus.textContent = 'Đã cập nhật avatar.';
                })
                .catch((error) => {
                    avatarStatus.textContent = error.message;
                });
        });
    }
});
</script>
@endpush

