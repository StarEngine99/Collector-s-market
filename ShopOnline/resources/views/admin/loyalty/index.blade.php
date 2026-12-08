@extends('layouts.admin')
{{-- Thống kê và chỉnh mốc hạng thành viên. --}}

@section('title', 'Điểm thưởng & hạng thành viên - Quản trị')

@section('content')
    @php
        $maxCustomers = max(1, (int) $distribution->max('customer_count'));
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Điểm thưởng &amp; hạng thành viên</h1>
            <p class="text-muted mb-0">Theo dõi khách hàng và cấu hình mốc chi tiêu, ưu đãi.</p>
        </div>
    </div>

    @if ($errors->has('tiers'))
        <div class="alert alert-danger">{{ $errors->first('tiers') }}</div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Số khách theo hạng</div>
                <div class="card-body">
                    @foreach ($distribution as $tier)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>{{ $tier->TenHang }}</span>
                                <strong>{{ number_format((int) $tier->customer_count) }}</strong>
                            </div>
                            <div class="progress" role="img" aria-label="{{ $tier->TenHang }}: {{ $tier->customer_count }} khách">
                                <div class="progress-bar" style="width: {{ ((int) $tier->customer_count / $maxCustomers) * 100 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Top khách chi tiêu</div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Khách hàng</th><th>Hạng</th><th class="text-end">Tổng chi tiêu</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($top_customers as $customer)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.customers.show', $customer->MaNguoiDung) }}">{{ $customer->HoTen }}</a>
                                        <div class="small text-muted">{{ $customer->Email }}</div>
                                    </td>
                                    <td>{{ $customer->TenHang }}</td>
                                    <td class="text-end">{{ number_format((float) $customer->TongChiTieu, 0, ',', '.') }} đ</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Chưa có khách hàng.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Cấu hình hạng</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.loyalty.tiers.update') }}">
                @csrf
                @method('PUT')
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>Hạng</th><th>Mốc chi tiêu (đ)</th><th>Giảm giá (%)</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($tiers as $index => $tier)
                                <tr>
                                    <td>
                                        <strong>{{ $tier->TenHang }}</strong>
                                        <input type="hidden" name="tiers[{{ $index }}][MaHang]" value="{{ $tier->MaHang }}">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control" min="0" step="1000"
                                               name="tiers[{{ $index }}][MocChiTieu]"
                                               value="{{ old("tiers.$index.MocChiTieu", $tier->MocChiTieu) }}" required>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control" min="0" max="100" step="0.01"
                                               name="tiers[{{ $index }}][PhanTramGiam]"
                                               value="{{ old("tiers.$index.PhanTramGiam", $tier->PhanTramGiam) }}" required>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary">Lưu cấu hình</button>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>Danh sách khách hàng</strong>
            <form method="GET" action="{{ route('admin.loyalty.index') }}" class="d-flex gap-2">
                <label for="tierFilter" class="visually-hidden">Lọc theo hạng</label>
                <select id="tierFilter" name="tier_id" class="form-select form-select-sm">
                    <option value="">Tất cả hạng</option>
                    @foreach ($tiers as $tier)
                        <option value="{{ $tier->MaHang }}" {{ $selected_tier === (int) $tier->MaHang ? 'selected' : '' }}>
                            {{ $tier->TenHang }}
                        </option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary" type="submit">Lọc</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Khách hàng</th><th>Hạng</th><th>Điểm</th><th class="text-end">Tổng chi tiêu</th></tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $customer->MaNguoiDung) }}">{{ $customer->HoTen }}</a>
                                <div class="small text-muted">{{ $customer->Email }}</div>
                            </td>
                            <td>{{ $customer->TenHang }}</td>
                            <td>{{ number_format((int) $customer->DiemThuong, 0, ',', '.') }}</td>
                            <td class="text-end">{{ number_format((float) $customer->TongChiTieu, 0, ',', '.') }} đ</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">Không có khách hàng phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($customers->hasPages())
            <div class="card-footer bg-white">{{ $customers->links() }}</div>
        @endif
    </div>
@endsection
