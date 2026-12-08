@php
    $categories = $menuCategories ?? collect();
@endphp

<header class="sticky-top shadow-sm bg-white">
    {{-- Thanh thông báo nhỏ phía trên --}}
    <div class="bg-dark text-white py-1 small">
        <div class="container d-flex justify-content-between align-items-center">
            <span><i class="bi bi-box-seam me-1"></i> Chuyên mô hình chính hãng &amp; thẻ bài sưu tầm</span>
            <div class="d-none d-md-flex gap-3">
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
                        <a class="nav-link {{ request()->routeIs('raffles.*') ? 'active fw-semibold' : '' }}"
                           href="{{ route('raffles.index') }}">
                            Raffle miễn phí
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

@auth
    @if (Route::has('account.index'))
        <div class="dropdown dropend position-fixed" style="top: 140px; left: 12px; z-index: 1030;">
            <button class="btn btn-primary rounded-circle shadow position-relative"
                    id="wishlistNotificationBubble"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Thông báo yêu thích{{ $wishlistUnreadCount > 0 ? ', ' . $wishlistUnreadCount . ' chưa đọc' : '' }}"
                    title="Thông báo yêu thích">
                <i class="bi bi-bell-fill"></i>
                @if ($wishlistUnreadCount > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger">
                        {{ $wishlistUnreadCount > 99 ? '99+' : $wishlistUnreadCount }}
                    </span>
                @endif
            </button>
            <div class="dropdown-menu shadow border-0 p-0" aria-labelledby="wishlistNotificationBubble"
                 style="width: min(340px, calc(100vw - 72px));">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                    <strong>Thông báo yêu thích</strong>
                    @if ($wishlistUnreadCount > 0)
                        <span class="badge text-bg-danger">{{ $wishlistUnreadCount }} mới</span>
                    @endif
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($wishlistAlerts as $alert)
                        <a href="{{ route('account.index') }}"
                           class="list-group-item list-group-item-action small {{ $alert->DaDocLuc === null ? 'fw-semibold' : '' }}">
                            {{ $alert->NoiDung }}
                            <span class="d-block text-muted fw-normal mt-1">
                                {{ \Illuminate\Support\Carbon::parse($alert->NgayTao)->format('d/m/Y H:i') }}
                            </span>
                        </a>
                    @empty
                        <div class="px-3 py-3 small text-muted">Chưa có thông báo sản phẩm yêu thích.</div>
                    @endforelse
                </div>
                <div class="d-flex justify-content-between align-items-center gap-2 p-2 border-top">
                    <a href="{{ route('account.index') }}" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
                    @if ($wishlistUnreadCount > 0 && Route::has('account.wishlist.alerts.read'))
                        <form method="POST" action="{{ route('account.wishlist.alerts.read') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-link">Đánh dấu đã đọc</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endauth
