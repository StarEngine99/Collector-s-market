<div
    id="flappyGame"
    class="flappy-game"
    @auth
        data-status-url="{{ route('mini-game.flappy.status') }}"
        data-start-url="{{ route('mini-game.flappy.start') }}"
        data-pass-url="{{ route('mini-game.flappy.pass') }}"
        data-finish-url="{{ route('mini-game.flappy.finish') }}"
    @else
        data-login-url="{{ route('login') }}"
    @endauth
>
    <button class="flappy-game-toggle" type="button" aria-expanded="false" aria-controls="flappyGamePanel">
        <span aria-hidden="true">🐦</span> Chơi Flappy
    </button>

    <section id="flappyGamePanel" class="flappy-game-panel" aria-label="Mini game Flappy Bird" hidden>
        <div class="flappy-game-heading">
            <div>
                <h2>Flappy Bird</h2>
                <p>Vượt mỗi cặp cột nhận 0,5%, tối đa 60%.</p>
            </div>
            <button class="flappy-game-close" type="button" aria-label="Đóng trò chơi">&times;</button>
        </div>

        <div class="flappy-game-score" aria-live="polite">
            <span>Đã vượt: <strong data-gates>0</strong></span>
            <span>Phiếu: <strong data-percent>0%</strong></span>
        </div>

        <canvas class="flappy-game-canvas" width="360" height="320" aria-label="Điều khiển chim bay qua các cột">
            Trình duyệt của bạn không hỗ trợ canvas.
        </canvas>

        <p class="flappy-game-message" aria-live="polite">Đang kiểm tra lượt chơi...</p>
        <div class="flappy-game-actions">
            <button class="btn btn-primary flappy-game-start" type="button" disabled>Bắt đầu chơi</button>
            <button class="btn btn-outline-primary flappy-game-finish" type="button" hidden>Chốt lượt hiện tại</button>
            <a class="btn btn-outline-primary flappy-game-login" href="{{ route('login') }}" hidden>
                Đăng nhập để chơi
            </a>
        </div>
        <p class="flappy-game-note">Mỗi tài khoản có một lượt chơi. Phiếu được lưu vào tài khoản và hết hạn cuối ngày nhận.</p>
    </section>
</div>

@push('scripts')
    <script src="{{ asset('js/flappy-game.js') }}" defer></script>
@endpush
