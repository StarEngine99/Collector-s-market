<div class="mt-4 text-center">
    @if (!$bankTransferConfigured)
        <div class="alert alert-warning text-start mb-0">
            Cửa hàng chưa cấu hình tài khoản nhận tiền. Vui lòng liên hệ cửa hàng trước khi thanh toán.
        </div>
    @elseif ($qrImageUrl)
        <h3 class="h6 fw-bold">Quét mã QR để thanh toán</h3>
        <img src="{{ $qrImageUrl }}"
             alt="Mã QR thanh toán đơn hàng {{ $order->SoDonHang }}"
             class="img-fluid border rounded p-2"
             style="max-width: 280px;"
             loading="lazy"
             referrerpolicy="no-referrer">
        <p class="small text-muted mt-2 mb-0">
            Kiểm tra đúng số tiền và nội dung chuyển khoản trước khi xác nhận giao dịch.
        </p>
    @else
        <div class="alert alert-info text-start mb-0">
            Mã QR chưa khả dụng. Vui lòng chuyển khoản theo thông tin tài khoản bên trên.
            Cửa hàng cần cấu hình <code>BANK_TRANSFER_BANK_ID</code> hợp lệ để bật QR VietQR.
        </div>
    @endif
</div>
