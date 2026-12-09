@extends('layouts.app')

@section('title', 'Sự kiện & Khuyến mãi - Chợ Figure & Thẻ Bài')

@section('content')
    <div class="py-2">
        <div class="p-4 p-md-5 rounded-4 hero-animated-banner text-white shadow-sm mb-4">
            <div class="d-flex align-items-center gap-3">
                <div class="display-5"><i class="bi bi-calendar-event-fill text-warning"></i></div>
                <div>
                    <h1 class="h3 fw-bold mb-1">Sự kiện &amp; Chương trình Khuyến mãi</h1>
                    <p class="mb-0 text-white-50">Theo dõi các ưu đãi, sự kiện cộng đồng và tin tức mới nhất từ cửa hàng.</p>
                </div>
            </div>
        </div>

        <section class="mb-5" aria-labelledby="activePromotionsHeading">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 id="activePromotionsHeading" class="h4 fw-bold mb-0">
                    <i class="bi bi-megaphone-fill text-danger me-2"></i>Khuyến mãi đang diễn ra
                </h2>
                <a href="{{ route('coupons.index') }}" class="btn btn-outline-primary btn-sm">
                    Kho phiếu giảm giá <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            @if ($promotions->isEmpty())
                <div class="alert alert-light border text-muted mb-0">Hiện chưa có chương trình khuyến mãi nào đang diễn ra.</div>
            @else
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    @foreach ($promotions as $promo)
                        <div class="col">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <h3 class="h5 fw-bold mb-0">{{ $promo->TenKhuyenMai }}</h3>
                                        <span class="badge text-bg-danger">
                                            {{ $promo->LoaiGiamGia === 'percent'
                                                ? '-' . rtrim(rtrim(number_format((float) $promo->GiaTriGiam, 2, '.', ''), '0'), '.') . '%'
                                                : '-' . number_format((float) $promo->GiaTriGiam, 0, ',', '.') . ' đ' }}
                                        </span>
                                    </div>
                                    @if (!empty($promo->MoTa))
                                        <p class="small text-muted mb-3">{{ $promo->MoTa }}</p>
                                    @endif
                                    <div class="small text-muted">
                                        <i class="bi bi-clock me-1"></i>
                                        Từ {{ \Illuminate\Support\Carbon::parse($promo->BatDauLuc)->format('d/m/Y H:i') }}
                                        đến {{ \Illuminate\Support\Carbon::parse($promo->KetThucLuc)->format('d/m/Y H:i') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section aria-labelledby="eventPostsHeading">
            <h2 id="eventPostsHeading" class="h4 fw-bold mb-3">
                <i class="bi bi-newspaper text-primary me-2"></i>Tin tức &amp; Sự kiện
            </h2>

            @if ($posts->isEmpty())
                <div class="alert alert-light border text-muted mb-0">Chưa có bài viết sự kiện nào được xuất bản.</div>
            @else
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                    @foreach ($posts as $post)
                        <div class="col">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body d-flex flex-column">
                                    <h3 class="h5 fw-bold mb-2">
                                        <a href="{{ route('events.show', $post->DuongDan) }}" class="text-decoration-none text-dark">
                                            {{ $post->TieuDe }}
                                        </a>
                                    </h3>
                                    <p class="small text-muted flex-grow-1">
                                        {{ \Illuminate\Support\Str::limit(strip_tags((string) $post->NoiDung), 140) }}
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top small text-muted">
                                        <span>
                                            {{ \Illuminate\Support\Carbon::parse($post->NgayDang ?? $post->NgayTao)->format('d/m/Y') }}
                                        </span>
                                        <a href="{{ route('events.show', $post->DuongDan) }}" class="btn btn-outline-primary btn-sm">
                                            Xem chi tiết
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
