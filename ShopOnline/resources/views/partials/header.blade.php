{{-- Giao diện thành phần cho thành phần giao diện dùng chung. --}}
@php
    $categories = $menuCategories ?? collect();
@endphp

<header class="sticky-top shadow-sm bg-white">
    {{-- Thanh thông báo nhỏ phía trên --}}
    <div class="bg-dark text-white py-1 small">
        <div class="container d-flex justify-content-between align-items-center">
            <span><i class="bi bi-box-seam me-1"></i> Chuyên mô hình chính hãng &amp; thẻ bài sưu tầm</span>
            <div class="d-none d-md-flex gap-3">
                <a href="{{ Route::has('events.index') ? route('events.index') : '#' }}" class="text-white-50 text-decoration-none">Sự kiện</a>
                <a href="{{ Route::has('pages.about') ? route('pages.about') : '#' }}" class="text-white-50 text-decoration-none">Giới thiệu</a>
                <a href="{{ Route::has('pages.contact') ? route('pages.contact') : '#' }}" class="text-white-50 text-decoration-none">Liên hệ</a>
            </div>
        </div>
    </div>

    {{-- Thanh điều hướng chính --}}
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom" aria-label="Điều hướng chính">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary d-flex align-items-center gap-2"
               href="{{ Route::has('home') ? route('home') : url('/') }}">
                <i class="bi bi-stars"></i>
                <span>Chợ Figure &amp; Thẻ</span>
            </a>

            <button class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar"
                    aria-expanded="false"
                    aria-label="Bật/tắt menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                {{-- Menu danh mục động từ CSDL --}}
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active fw-semibold' : '' }}"
                           href="{{ Route::has('home') ? route('home') : url('/') }}">
                            Trang chủ
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('products.*') ? 'active fw-semibold' : '' }}"
                           href="{{ Route::has('products.all') ? route('products.all') : route('products.search') }}">
                            Sản Phẩm
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('coupons.*') ? 'active fw-semibold' : '' }}"
                           href="{{ Route::has('coupons.index') ? route('coupons.index') : '#' }}">
                            Phiếu Giảm Giá
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('loyalty.tiers') ? 'active fw-semibold' : '' }}"
                           href="{{ route('loyalty.tiers') }}">
                            Hạng thành viên
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('wish.*') ? 'active fw-semibold' : '' }}"
                           href="{{ route('wish.terms') }}">
                            Cầu Nguyện
                        </a>
                    </li>
                </ul>

                {{-- Form tìm kiếm (A4) --}}
                <form class="d-flex me-lg-3 my-2 my-lg-0 storefront-search-form"
                      role="search"
                      method="GET"
                      action="{{ Route::has('products.search') ? route('products.search') : '#' }}">
                    <div class="input-group input-group-sm">
                        <input class="form-control"
                               type="search"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="Tìm mô hình, thẻ bài..."
                               aria-label="Tìm kiếm sản phẩm"
                               maxlength="120">
                        <button class="btn btn-outline-primary" type="submit" aria-label="Tìm kiếm">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>

                {{-- Nút Giỏ hàng (TV3) & Tài khoản (TV1/TV3) --}}
                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    @auth
                        <form id="headerImageSearchForm"
                              class="d-none"
                              method="POST"
                              enctype="multipart/form-data"
                              action="{{ route('products.image-search') }}">
                            @csrf
                            <input id="headerImageSearchInput" type="file" name="image" accept="image/jpeg,image/png,image/webp">
                        </form>
                        <button type="button"
                                class="btn btn-outline-primary btn-sm"
                                id="headerImageSearchButton"
                                title="Tìm sản phẩm bằng ảnh">
                            <i class="bi bi-camera"></i>
                            <span class="d-none d-xl-inline ms-1">Tìm bằng ảnh</span>
                        </button>
                    @else
                        <button type="button"
                                class="btn btn-outline-primary btn-sm"
                                title="Đăng nhập để tìm bằng ảnh"
                                onclick="window.location.href='{{ route('login') }}'">
                            <i class="bi bi-camera"></i>
                        </button>
                    @endauth

                    <button type="button"
                            class="btn btn-outline-secondary btn-sm"
                            id="themeToggle"
                            aria-label="Chuyển chế độ sáng/tối"
                            title="Chế độ sáng/tối">
                        <i class="bi bi-moon-stars"></i>
                    </button>

                    <a href="{{ Route::has('cart.index') ? route('cart.index') : '#' }}"
                       class="btn btn-outline-dark btn-sm position-relative btn-cart-animate">
                        <i class="bi bi-cart3 me-1"></i> Giỏ hàng
                    </a>

                    @auth
                        @can('users.manage')
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-speedometer2 me-1"></i> Quản trị
                            </a>
                        @else
                            <a href="{{ route('account.index') }}" class="btn btn-primary btn-sm">
                                <i class="bi bi-person-circle me-1"></i> Tài khoản
                            </a>
                        @endcan
                    @else
                        <a href="{{ Route::has('login') ? route('login') : '#' }}"
                           class="btn btn-primary btn-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>

@php
    $bellNotifications = $headerNotifications ?? collect();
    $bellUnreadCount = (int) ($headerNotificationUnreadCount ?? 0);
    $bellTabs = $notificationCategoryTabs ?? [
        'all' => 'Tất cả',
        'product' => 'Sản phẩm',
        'order' => 'Đơn hàng',
        'gacha' => 'Gacha',
        'event' => 'Sự kiện',
        'coupon' => 'Mã giảm',
    ];
@endphp

@if (Route::has('notifications.index'))
    <div class="dropdown dropend position-fixed" style="top: 140px; left: 12px; z-index: 1030;">
        <button class="btn btn-primary rounded-circle shadow position-relative notification-bell-btn"
                id="wishlistNotificationBubble"
                type="button"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
                aria-label="Thông báo{{ $bellUnreadCount > 0 ? ', ' . $bellUnreadCount . ' chưa đọc' : '' }}"
                title="Thông báo">
            <i class="bi bi-bell-fill"></i>
            @if ($bellUnreadCount > 0)
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger"
                      id="notificationBellBadge">
                    {{ $bellUnreadCount > 99 ? '99+' : $bellUnreadCount }}
                </span>
            @endif
        </button>

        <div class="dropdown-menu shadow-lg border-0 p-0 notification-dropdown"
             id="notificationDropdownMenu"
             aria-labelledby="wishlistNotificationBubble">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <strong>Thông báo</strong>
                    @if ($bellUnreadCount > 0)
                        <span class="badge text-bg-danger">{{ $bellUnreadCount }} mới</span>
                    @endif
                </div>
                @auth
                    @if ($bellUnreadCount > 0 && Route::has('notifications.read-all'))
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-link p-0 text-decoration-none">Đánh dấu đã đọc</button>
                        </form>
                    @endif
                @endauth
            </div>

            <div class="d-flex flex-wrap gap-1 px-2 py-2 border-bottom notification-filter-bar">
                @foreach ($bellTabs as $catKey => $catLabel)
                    @if ($catKey !== 'order' || auth()->check())
                        <button type="button"
                                class="btn btn-sm notification-filter-btn {{ $catKey === 'all' ? 'active' : '' }}"
                                data-notification-filter="{{ $catKey }}">
                            {{ $catLabel }}
                        </button>
                    @endif
                @endforeach
            </div>

            <div class="list-group list-group-flush notification-dropdown-list">
                @forelse ($bellNotifications as $notice)
                    <a href="{{ route('notifications.open', $notice->MaThongBao) }}"
                       class="list-group-item list-group-item-action notification-item {{ ! $notice->DaDoc && auth()->check() ? 'is-unread' : '' }}"
                       data-notification-category="{{ $notice->NhomThongBao }}">
                        <div class="d-flex align-items-start gap-2">
                            <span class="notification-item-icon badge {{ $notice->BadgeClass }} rounded-circle p-2">
                                <i class="bi {{ $notice->Icon }}" aria-hidden="true"></i>
                            </span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <span class="badge {{ $notice->BadgeClass }} bg-opacity-75">{{ $notice->NhanLoai }}</span>
                                    @if (! $notice->DaDoc && auth()->check())
                                        <span class="notification-unread-dot" aria-label="Chưa đọc"></span>
                                    @endif
                                </div>
                                <div class="small fw-semibold text-truncate">{{ $notice->TieuDe }}</div>
                                <div class="small text-muted notification-item-text">{{ $notice->NoiDung }}</div>
                                <div class="small text-muted mt-1">
                                    {{ $notice->NgayTao ? \Illuminate\Support\Carbon::parse($notice->NgayTao)->format('d/m/Y H:i') : '' }}
                                </div>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="px-3 py-4 text-center small text-muted">Chưa có thông báo nào.</div>
                @endforelse
                <div class="px-3 py-4 text-center small text-muted d-none" id="notificationFilterEmpty">
                    Chưa có thông báo trong mục này.
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center gap-2 px-3 py-2 border-top">
                <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-primary w-100">
                    Xem tất cả thông báo
                </a>
            </div>
        </div>
    </div>
@endif
