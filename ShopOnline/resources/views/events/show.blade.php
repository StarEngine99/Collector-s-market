@extends('layouts.app')

@section('title', $post->TieuDe . ' - Sự kiện')

@section('content')
    <div class="container py-2" style="max-width: 860px;">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="{{ route('events.index') }}">Sự kiện</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $post->TieuDe }}</li>
            </ol>
        </nav>

        <article class="card border-0 shadow-sm">
            <div class="card-body p-4 p-lg-5">
                <span class="badge text-bg-danger mb-2"><i class="bi bi-calendar-event me-1"></i>Sự kiện &amp; Tin tức</span>
                <h1 class="h2 fw-bold mb-2">{{ $post->TieuDe }}</h1>
                <div class="small text-muted mb-4">
                    @if (!empty($post->TenTacGia))
                        <span>Đăng bởi {{ $post->TenTacGia }}</span> ·
                    @endif
                    <span>{{ \Illuminate\Support\Carbon::parse($post->NgayDang ?? $post->NgayTao)->format('d/m/Y H:i') }}</span>
                </div>

                <div class="lh-lg" style="white-space: pre-line;">{{ $post->NoiDung }}</div>

                <div class="mt-4 pt-3 border-top">
                    <a href="{{ route('events.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách sự kiện
                    </a>
                </div>
            </div>
        </article>
    </div>
@endsection
