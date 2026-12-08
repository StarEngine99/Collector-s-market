@extends('layouts.app')
{{-- Bảng công khai hạng thành viên. --}}

@section('title', 'Hạng thành viên & quyền lợi - Chợ Figure & Thẻ Bài')

@section('content')
    <div class="container py-4">
        <div class="text-center mb-4">
            <h1 class="h2 fw-bold">Hạng thành viên</h1>
            <p class="text-muted mb-0">Mua sắm tích lũy để mở khóa ưu đãi cho những đơn hàng tiếp theo.</p>
        </div>

        @if ($membership)
            <div class="card border-primary shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <h2 class="h5 fw-bold mb-1">Hạng hiện tại: {{ $membership['member']->TenHang }}</h2>
                            <div class="text-muted">Tổng chi tiêu hợp lệ: {{ number_format((float) $membership['member']->TongChiTieu, 0, ',', '.') }} đ</div>
                        </div>
                        <div class="text-primary fw-bold">{{ number_format((int) $membership['member']->DiemThuong, 0, ',', '.') }} điểm</div>
                    </div>
                    @if ($membership['next_tier'])
                        <div class="small mt-3 mb-2">
                            Còn {{ number_format((float) $membership['remaining'], 0, ',', '.') }} đ để lên {{ $membership['next_tier']->TenHang }}
                        </div>
                        <div class="progress" role="progressbar"
                             aria-label="Tiến độ hạng thành viên"
                             aria-valuenow="{{ $membership['progress'] }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $membership['progress'] }}%">{{ $membership['progress'] }}%</div>
                        </div>
                    @else
                        <div class="small text-success mt-3">Bạn đang ở hạng cao nhất.</div>
                    @endif
                </div>
            </div>
        @endif

        <div class="row g-3 justify-content-center">
            @foreach ($tiers as $tier)
                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="card h-100 border-0 shadow-sm text-center">
                        <div class="card-body p-4">
                            <div class="text-warning mb-2" aria-hidden="true">
                                <i class="bi bi-award-fill fs-2"></i>
                            </div>
                            <h2 class="h4 fw-bold">{{ $tier->TenHang }}</h2>
                            <div class="text-muted small">Tổng chi tiêu từ</div>
                            <div class="fs-5 fw-semibold my-2">{{ number_format((float) $tier->MocChiTieu, 0, ',', '.') }} đ</div>
                            <div class="badge text-bg-primary fs-6">Giảm {{ number_format((float) $tier->PhanTramGiam, 0, ',', '.') }}%</div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="alert alert-light border mt-4 small">
            Tổng chi tiêu được tính từ các đơn đã hoàn tất. Mức giảm hạng áp dụng khi thanh toán theo điều kiện của cửa hàng;
            điểm thưởng và ưu đãi đơn hàng được tính riêng.
        </div>
    </div>
@endsection
