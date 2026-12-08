@extends('layouts.app')
{{-- Danh sách raffle miễn phí và kết quả rút thăm có thể kiểm chứng. --}}

@section('title', 'Raffle miễn phí - Chợ Figure & Thẻ Bài')

@section('content')
    <div class="container py-4">
        <div class="text-center mb-4">
            <h1 class="h2 fw-bold">Raffle miễn phí</h1>
            <p class="text-muted mb-0">Không thu phí tham gia, không cần mua hàng. Mỗi tài khoản một vé cho mỗi chương trình.</p>
        </div>

        @if ($campaigns->isEmpty())
            <div class="alert alert-light border text-center">Chưa có chương trình raffle nào.</div>
        @else
            <div class="row g-4">
                @foreach ($campaigns as $campaign)
                    @php
                        $ticketCount = (int) ($entries[$campaign->MaRaffle] ?? 0);
                        $myTicket = $my_tickets[$campaign->MaRaffle] ?? null;
                        $winnerTickets = $campaign->VeTrungThuong ? json_decode($campaign->VeTrungThuong, true) : [];
                        $allTickets = $campaign->DanhSachVe ? json_decode($campaign->DanhSachVe, true) : [];
                        $started = now()->gte($campaign->BatDauLuc);
                        $ended = now()->gte($campaign->KetThucLuc);
                    @endphp
                    <div class="col-12">
                        <article class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                    <div>
                                        <span class="badge {{ $campaign->TrangThai === 'drawn' ? 'text-bg-success' : 'text-bg-primary' }}">
                                            {{ $campaign->TrangThai === 'drawn' ? 'Đã rút thăm' : ($started && !$ended ? 'Đang diễn ra' : ($ended ? 'Chờ rút thăm' : 'Sắp diễn ra')) }}
                                        </span>
                                        <h2 class="h4 fw-bold mt-2 mb-1">{{ $campaign->TieuDe }}</h2>
                                    </div>
                                    <div class="small text-muted text-end">{{ number_format($ticketCount) }} vé tham gia</div>
                                </div>

                                @if ($campaign->MoTa)
                                    <p class="text-muted">{{ $campaign->MoTa }}</p>
                                @endif
                                <div class="mb-2"><strong>Giải thưởng:</strong> {{ $campaign->GiaiThuong }}</div>
                                <div class="small mb-3">
                                    <strong>Thời gian:</strong>
                                    {{ \Illuminate\Support\Carbon::parse($campaign->BatDauLuc)->format('d/m/Y H:i') }}
                                    – {{ \Illuminate\Support\Carbon::parse($campaign->KetThucLuc)->format('d/m/Y H:i') }}
                                    · Tối đa {{ (int) $campaign->SoNguoiThang }} người trúng
                                </div>

                                <details class="mb-3">
                                    <summary class="fw-semibold">Thể lệ chương trình</summary>
                                    <div class="border rounded p-3 mt-2 text-break">{!! nl2br(e($campaign->TheLe)) !!}</div>
                                </details>

                                @if ($campaign->TrangThai === 'open')
                                    <p class="small text-muted">
                                        Cam kết seed rút thăm (SHA-256): <code>{{ $campaign->SeedHash }}</code>
                                    </p>
                                    @if (!$started)
                                        <div class="small text-muted">Chương trình chưa mở nhận vé.</div>
                                    @elseif ($ended)
                                        <div class="small text-muted">Đã đóng nhận vé, đang chờ quản trị viên rút thăm.</div>
                                    @elseif ($myTicket)
                                        <div class="alert alert-success mb-0">
                                            Bạn đã tham gia miễn phí. Mã vé: <code>{{ $myTicket }}</code>
                                        </div>
                                    @elseif (auth()->check())
                                        <form method="POST" action="{{ route('raffles.join', $campaign->DuongDan) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-primary">Nhận vé miễn phí</button>
                                        </form>
                                    @else
                                        <a href="{{ route('login') }}" class="btn btn-outline-primary">Đăng nhập để nhận vé miễn phí</a>
                                    @endif
                                @elseif ($campaign->TrangThai === 'drawn')
                                    <div class="alert alert-success">
                                        @if (empty($allTickets))
                                            Chương trình kết thúc mà không có người đăng ký tham gia.
                                        @else
                                            <strong>Vé trúng thưởng:</strong> {{ implode(', ', $winnerTickets ?? []) }}
                                        @endif
                                        @if ($myTicket && in_array($myTicket, $winnerTickets ?? [], true))
                                            <div class="fw-bold mt-2">Chúc mừng! Vé {{ $myTicket }} của bạn trúng thưởng.</div>
                                        @elseif ($myTicket)
                                            <div class="mt-2">Vé của bạn: <code>{{ $myTicket }}</code></div>
                                        @endif
                                    </div>
                                    <details>
                                        <summary class="fw-semibold">Kiểm chứng kết quả</summary>
                                        <div class="small mt-2">
                                            <div><strong>Seed đã công bố:</strong> <code class="text-break">{{ $campaign->SeedReveal }}</code></div>
                                            <div><strong>SHA-256:</strong> <code>{{ $campaign->SeedHash }}</code></div>
                                            <div class="mt-2"><strong>Danh sách vé đã chốt (sắp xếp tăng dần):</strong></div>
                                            <code class="d-block text-break">{{ implode(', ', $allTickets ?? []) }}</code>
                                            <p class="text-muted mt-2 mb-0">
                                                Cách chọn: bắt đầu với danh sách vé trên, lặp Fisher–Yates từ cuối về đầu.
                                                Mỗi bước tính HMAC-SHA-256 với khóa là seed và thông điệp
                                                <code>mã-chương-trình|danh-sách-vé-ngăn-bằng-dấu-phẩy|bộ-đếm</code>
                                                (bộ đếm bắt đầu từ 0); đọc 4 byte đầu theo thứ tự big-endian, bỏ giá trị từ
                                                <code>floor(2^32/phạm-vi) × phạm-vi</code> trở lên để tránh sai lệch, rồi lấy phần dư
                                                theo phạm vi chỉ số để chọn vé đổi chỗ. Vé trúng là {{ (int) $campaign->SoNguoiThang }}
                                                vé đầu danh sách sau khi xáo trộn (hoặc toàn bộ vé nếu số vé ít hơn).
                                            </p>
                                        </div>
                                    </details>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $campaigns->links() }}</div>
        @endif

        <p class="text-muted small mt-4">
            Chương trình được thiết kế miễn phí và không yêu cầu mua hàng. Chủ cửa hàng cần tự kiểm tra quy định khuyến mãi áp dụng
            tại địa phương và công bố đầy đủ điều kiện, giải thưởng trước khi mở chương trình.
        </p>
    </div>
@endsection
