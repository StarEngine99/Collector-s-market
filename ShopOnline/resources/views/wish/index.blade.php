@extends('layouts.app')

@section('title', 'Cầu Nguyện - Chợ Figure & Thẻ Bài')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/wish.css') }}">
@endpush

@section('content')
    @php
        $pointsPerSpin = max(1, (int) $settings['points_per_spin']);
        $maxExchangeCount = min(10, intdiv(max(0, (int) $points), $pointsPerSpin));
        $canDrawOne = $spins >= 1 || $points >= $pointsPerSpin;
        $missingForTen = max(0, 10 - $spins);
        $canDrawTen = $missingForTen === 0 || $points >= $missingForTen * $pointsPerSpin;
    @endphp

    <section class="wish-page" id="wishExperience"
             data-draw-url="{{ route('wish.draw') }}"
             data-media-base="{{ asset('media/wish') }}"
             data-spin-count="{{ $spins }}"
             data-point-balance="{{ $points }}"
             data-points-per-spin="{{ $pointsPerSpin }}"
             data-pity-remaining="{{ $pity_remaining }}"
             data-pity-threshold="{{ $settings['pity_threshold'] }}">
        <div class="wish-hero rounded-4 p-4 p-lg-5 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4 align-items-lg-center">
                <div>
                    <span class="wish-eyebrow"><i class="bi bi-stars me-1"></i> COLLECTOR MARKET</span>
                    <h1 class="display-5 fw-bold mt-2 mb-2">Cầu Nguyện</h1>
                    <p class="mb-0 text-white-75">Dùng điểm thưởng và lượt miễn phí để nhận phần quà sưu tầm.</p>
                </div>
                <a class="btn btn-outline-light" href="{{ route('wish.terms') }}">
                    <i class="bi bi-info-circle me-1"></i> Tỉ lệ &amp; thể lệ
                </a>
            </div>
        </div>

        @unless ($special_available)
            <div class="alert alert-warning" role="status">
                Pool hiện chưa có phần thưởng Đặc biệt khả dụng. Nếu bảo hiểm đã đến hạn, lượt quay sẽ tạm dừng đến khi có hàng; lượt và bảo hiểm chưa bị trừ.
            </div>
        @endunless

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="wish-stat-card h-100">
                    <span class="text-muted small">Lượt hiện có</span>
                    <strong id="wishSpinBalance">{{ number_format($spins) }}</strong>
                    <span class="small text-muted">Điểm thưởng: <span id="wishPointBalance">{{ number_format($points) }}</span> · Nhận lượt khi đăng nhập, mua hàng hoàn tất hoặc đổi điểm.</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="wish-stat-card h-100">
                    <span class="text-muted small">Bảo hiểm Đặc biệt</span>
                    <strong id="wishPityRemaining">{{ number_format($pity_remaining) }}</strong>
                    <span class="small text-muted" id="wishPityMessage">Còn {{ number_format($pity_remaining) }} lượt nữa chắc chắn trúng Đặc biệt.</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="wish-stat-card h-100">
                    <span class="text-muted small">Tỉ lệ trong pool</span>
                    <strong>{{ rtrim(rtrim(number_format((float) $settings['special_percent'], 2, '.', ''), '0'), '.') }}% / {{ rtrim(rtrim(number_format((float) $settings['rare_percent'], 2, '.', ''), '0'), '.') }}%</strong>
                    <span class="small text-muted">Đặc biệt / Hiếm; quay 10 bảo đảm Hiếm trở lên.</span>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 fw-bold mb-0">Lượt cầu nguyện</h2>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="wishSoundToggle" aria-pressed="true">
                                <i class="bi bi-volume-up-fill me-1"></i><span>Âm thanh: bật</span>
                            </button>
                        </div>

                        <div class="wish-spin-actions d-grid gap-2">
                            <button type="button" class="btn btn-primary btn-lg" data-wish-draw="1"
                                    data-wish-exchange-missing="{{ $spins < 1 ? 'true' : 'false' }}"
                                    {{ $canDrawOne ? '' : 'disabled' }}>
                                <i class="bi bi-stars me-1"></i><span data-wish-draw-label>
                                    {{ $spins < 1 ? 'Đổi ' . number_format($pointsPerSpin) . ' điểm & quay 1' : 'Quay 1' }}
                                </span>
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-lg" data-wish-draw="10"
                                    data-wish-exchange-missing="{{ $spins < 10 ? 'true' : 'false' }}"
                                    {{ $canDrawTen ? '' : 'disabled' }}>
                                <i class="bi bi-stars me-1"></i><span data-wish-draw-label>
                                    {{ $spins < 10
                                        ? 'Đổi ' . number_format($missingForTen * $pointsPerSpin) . ' điểm & quay 10'
                                        : 'Quay 10' }}
                                </span>
                            </button>
                        </div>

                        @if ($spins < 1 && $points >= $pointsPerSpin)
                            <div class="alert alert-info py-2 px-3 small mt-3 mb-0" role="status">
                                Bạn chưa có lượt. Bấm “Đổi {{ number_format($pointsPerSpin) }} điểm &amp; quay 1” để đổi điểm và quay ngay.
                            </div>
                        @elseif ($spins < 1)
                            <div class="text-muted small mt-3" role="status">Bạn chưa có lượt hoặc chưa đủ điểm; đổi điểm hoặc nhận lượt miễn phí để bắt đầu.</div>
                        @endif

                        <hr class="my-4">
                        <h3 class="h6 fw-bold">Đổi điểm lấy lượt</h3>
                        <p class="small text-muted mb-3">
                            {{ number_format($pointsPerSpin) }} điểm = 1 lượt. Có thể quay tiếp bao nhiêu lần tùy số lượt hiện có; mỗi đợt tối đa 10 lượt. Không bán lượt bằng tiền mặt.
                        </p>
                        <form method="POST" action="{{ route('wish.exchange') }}" class="d-flex gap-2">
                            @csrf
                            <select class="form-select" name="spin_count" aria-label="Số lượt đổi" required>
                                @if ($maxExchangeCount > 0)
                                    @for ($count = 1; $count <= $maxExchangeCount; $count++)
                                        <option value="{{ $count }}" {{ old('spin_count', $maxExchangeCount) == $count ? 'selected' : '' }}>
                                            {{ $count }} lượt ({{ number_format($count * $pointsPerSpin) }} điểm)
                                        </option>
                                    @endfor
                                @else
                                    <option value="" selected>Chưa đủ điểm để đổi lượt</option>
                                @endif
                            </select>
                            <button type="submit" class="btn btn-dark flex-shrink-0" {{ $maxExchangeCount < 1 ? 'disabled' : '' }}>
                                Đổi điểm
                            </button>
                        </form>

                        <div class="wish-pity-meter mt-4">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>Tiến độ bảo hiểm</span>
                                <span>{{ $pity }}/{{ $settings['pity_threshold'] }}</span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Tiến độ bảo hiểm"
                                 aria-valuenow="{{ min(100, (int) floor($pity / max(1, (int) $settings['pity_threshold']) * 100)) }}"
                                 aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar bg-warning"
                                     style="width: {{ min(100, (int) floor($pity / max(1, (int) $settings['pity_threshold']) * 100)) }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <section class="card border-0 shadow-sm h-100" aria-labelledby="wishResultHeading">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h2 id="wishResultHeading" class="h5 fw-bold mb-0">Kết quả</h2>
                        <span id="wishResultSummary" class="small text-muted">Phần thưởng sẽ hiện tại đây.</span>
                    </div>
                    <div class="card-body">
                        <div id="wishResultGrid" class="wish-result-grid">
                            <div class="wish-empty-state">
                                <i class="bi bi-stars" aria-hidden="true"></i>
                                <p class="mb-0">Sẵn sàng cho lượt Cầu Nguyện tiếp theo?</p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <section class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0">Lịch sử Cầu Nguyện</h2>
                <span class="small text-muted">Mới nhất trước</span>
            </div>
            <div class="card-body">
                <div class="wish-history-grid" id="wishHistoryGrid">
                    @if ($history->isEmpty())
                        <div class="text-muted text-center py-3">Bạn chưa có lượt cầu nguyện nào.</div>
                    @else
                        @foreach ($history as $entry)
                            @php
                                $caption = 'Ngày quay: ' . \Illuminate\Support\Carbon::parse($entry->NgayQuay)->format('d/m/Y H:i')
                                    . ' · Lượt bảo hiểm: ' . $entry->SoThuTuPity;
                                if ($entry->TrangThaiPhieu) {
                                    $caption .= ' · Phiếu nhận: ' . $entry->TrangThaiPhieu;
                                }
                            @endphp
                            @include('wish.partials.reward-card', [
                                'rarity' => $entry->HangThuong,
                                'title' => $entry->TenPhanThuong,
                                'caption' => $caption,
                                'imageUrl' => $entry->HinhAnh ? asset($entry->HinhAnh) : null,
                                'pityStep' => $entry->SoThuTuPity,
                                'claimStatus' => null,
                            ])
                        @endforeach
                    @endif
                </div>
                @if ($history->isNotEmpty())
                    <div class="mt-3">{{ $history->links() }}</div>
                @endif
            </div>
        </section>
    </section>

    <div id="wishAnimation" class="wish-animation" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Hoạt ảnh Cầu Nguyện">
        <div class="wish-scene" id="wishScene">
            <img class="wish-scene__backdrop" src="{{ asset('media/wish/bg/background.jpg') }}" alt="" aria-hidden="true">

            <video class="wish-scene__video wish-scene__video--fall" id="wishFallVideo" muted playsinline preload="none"></video>
            <video class="wish-scene__video wish-scene__video--dyn" id="wishDynVideo" muted playsinline preload="none"></video>

            <div class="wish-scene__reveal" id="wishRevealStage" aria-hidden="true">
                <div class="wish-scene__meta" id="wishRevealMeta">
                    <span class="wish-scene__badge" id="wishRevealBadge"></span>
                    <h2 class="wish-scene__title" id="wishRevealTitle"></h2>
                    <div class="wish-scene__stars" id="wishRevealStars"></div>
                    <p class="wish-scene__caption" id="wishRevealCaption"></p>
                </div>

                <div class="wish-scene__showcase" id="wishRevealShowcase">
                    <img class="wish-scene__aura" src="{{ asset('media/wish/ui/glow-cat.png') }}" alt="" aria-hidden="true">
                    <div class="wish-scene__visual">
                        <img class="wish-scene__image" id="wishRevealImage" alt="" hidden>
                        <span class="wish-scene__icon" id="wishRevealIcon" aria-hidden="true">
                            <i class="bi bi-stars"></i>
                        </span>
                    </div>
                </div>
            </div>

            <div class="wish-scene__hud">
                <span class="wish-scene__counter" id="wishRevealCounter" hidden></span>
                <button type="button" class="wish-scene__skip" id="wishSkipAnimation">
                    <span>Bỏ qua</span>
                    <i class="bi bi-chevron-double-right" aria-hidden="true"></i>
                </button>
            </div>

            <p class="wish-scene__hint" id="wishRevealHint" hidden>Nhấp vào màn hình để tiếp tục</p>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/wish.js') }}" defer></script>
@endpush
