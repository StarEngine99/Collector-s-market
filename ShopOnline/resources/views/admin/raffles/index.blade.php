@extends('layouts.admin')
{{-- Tạo raffle miễn phí và rút thăm sau khi đóng. --}}

@section('title', 'Quản lý raffle - Quản trị')

@section('content')
    <h1 class="h4 fw-bold mb-1">Raffle miễn phí</h1>
    <p class="text-muted mb-4">Không thu phí/lượt tham gia và không yêu cầu mua hàng. Hãy công bố thể lệ trước khi chia sẻ.</p>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">Tạo chương trình</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.raffles.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="TieuDe" class="form-label">Tên chương trình</label>
                        <input id="TieuDe" name="TieuDe" value="{{ old('TieuDe') }}" class="form-control" maxlength="180" required>
                    </div>
                    <div class="col-md-6">
                        <label for="GiaiThuong" class="form-label">Giải thưởng</label>
                        <input id="GiaiThuong" name="GiaiThuong" value="{{ old('GiaiThuong') }}" class="form-control" maxlength="200" required>
                    </div>
                    <div class="col-12">
                        <label for="MoTa" class="form-label">Mô tả (không bắt buộc)</label>
                        <textarea id="MoTa" name="MoTa" class="form-control" rows="2" maxlength="5000">{{ old('MoTa') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label for="TheLe" class="form-label">Thể lệ công khai</label>
                        <textarea id="TheLe" name="TheLe" class="form-control" rows="4" minlength="10" maxlength="10000" required>{{ old('TheLe') }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label for="BatDauLuc" class="form-label">Bắt đầu</label>
                        <input id="BatDauLuc" type="datetime-local" name="BatDauLuc" value="{{ old('BatDauLuc') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label for="KetThucLuc" class="form-label">Kết thúc nhận vé</label>
                        <input id="KetThucLuc" type="datetime-local" name="KetThucLuc" value="{{ old('KetThucLuc') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label for="SoNguoiThang" class="form-label">Số người thắng</label>
                        <input id="SoNguoiThang" type="number" name="SoNguoiThang" value="{{ old('SoNguoiThang', 1) }}" min="1" max="20" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input id="XacNhanMienPhi" name="XacNhanMienPhi" type="checkbox" value="1" class="form-check-input" required>
                            <label for="XacNhanMienPhi" class="form-check-label">
                                Tôi xác nhận tham gia miễn phí, không cần mua hàng, và đã kiểm tra thể lệ/chính sách khuyến mãi áp dụng.
                            </label>
                        </div>
                    </div>
                </div>
                <button class="btn btn-primary mt-3" type="submit">Tạo raffle</button>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Chương trình đã tạo</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Tên</th><th>Trạng thái</th><th>Thời gian kết thúc</th><th>Vé</th><th></th></tr></thead>
                <tbody>
                    @forelse ($campaigns as $campaign)
                        <tr>
                            <td>
                                <a href="{{ route('raffles.index') }}">{{ $campaign->TieuDe }}</a>
                                <div class="small text-muted">{{ $campaign->GiaiThuong }}</div>
                            </td>
                            <td>{{ $campaign->TrangThai }}</td>
                            <td>{{ $campaign->KetThucLuc }}</td>
                            <td>{{ number_format((int) $campaign->SoVe) }}</td>
                            <td class="text-end">
                                @if ($campaign->TrangThai === 'open')
                                    <form method="POST" action="{{ route('admin.raffles.draw', $campaign->MaRaffle) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary" type="submit"
                                                {{ now()->lt($campaign->KetThucLuc) ? 'disabled' : '' }}>
                                            Rút thăm
                                        </button>
                                    </form>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">Chưa có chương trình nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($campaigns->hasPages())
            <div class="card-footer bg-white">{{ $campaigns->links() }}</div>
        @endif
    </div>
@endsection
