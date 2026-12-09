@extends('layouts.app')

@section('title', 'Trung tâm thông báo - Chợ Figure & Thẻ Bài')

@section('content')
    <div class="py-2">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">
                    <i class="bi bi-bell-fill text-primary me-2"></i>Trung tâm thông báo
                </h1>
                <p class="text-muted mb-0">
                    Cập nhật sản phẩm mới, trạng thái đơn hàng, banner Cầu Nguyện, sự kiện và phiếu mã giảm giá.
                </p>
            </div>
            @auth
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-check2-all me-1"></i>Đánh dấu tất cả đã đọc ({{ $unreadCount }})
                        </button>
                    </form>
                @endif
            @endauth
        </div>

        <ul class="nav nav-pills flex-wrap gap-2 mb-4">
            @foreach ($categoryTabs as $catKey => $catLabel)
                @if ($catKey !== 'order' || auth()->check())
                    <li class="nav-item">
                        <a href="{{ route('notifications.index', $catKey === 'all' ? [] : ['category' => $catKey]) }}"
                           class="nav-link {{ $activeCategory === $catKey ? 'active' : 'bg-white border text-dark' }}">
                            {{ $catLabel }}
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>

        <div class="card border-0 shadow-sm">
            @if ($notifications->isEmpty())
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-bell-slash display-6 d-block mb-2"></i>
                    Chưa có thông báo nào trong mục này.
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach ($notifications as $notice)
                        <a href="{{ route('notifications.open', $notice->MaThongBao) }}"
                           class="list-group-item list-group-item-action py-3 {{ ! $notice->DaDoc && auth()->check() ? 'bg-primary bg-opacity-10' : '' }}">
                            <div class="d-flex align-items-start gap-3">
                                <span class="badge {{ $notice->BadgeClass }} rounded-circle p-2 mt-1">
                                    <i class="bi {{ $notice->Icon }}" aria-hidden="true"></i>
                                </span>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge {{ $notice->BadgeClass }}">{{ $notice->NhanLoai }}</span>
                                            <span class="fw-semibold">{{ $notice->TieuDe }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            @if (! $notice->DaDoc && auth()->check())
                                                <span class="badge text-bg-primary">Mới</span>
                                            @endif
                                            <small class="text-muted">
                                                {{ $notice->NgayTao ? \Illuminate\Support\Carbon::parse($notice->NgayTao)->format('d/m/Y H:i') : '' }}
                                            </small>
                                        </div>
                                    </div>
                                    <p class="mb-0 small text-muted">{{ $notice->NoiDung }}</p>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($notifications->hasPages())
                    <div class="card-footer bg-white d-flex justify-content-center">
                        {{ $notifications->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
