<?php

use App\Support\BankTransfer;

return [
    /*
    |--------------------------------------------------------------------------
    | Chế độ Demo Quên Mật Khẩu (A6)
    |--------------------------------------------------------------------------
    | Mặc định TẮT (false). Khi bật PASSWORD_RESET_DEMO=true trong file .env,
    | hệ thống vẫn thử gửi email qua SMTP/Mailtrap/log nhưng đồng thời hiển thị
    | trực tiếp liên kết đặt lại mật khẩu trên màn hình để phục vụ trình diễn.
    */
    'password_reset_demo' => (bool) env('PASSWORD_RESET_DEMO', false),

    /*
    |--------------------------------------------------------------------------
    | Thông tin tài khoản ngân hàng nhận chuyển khoản (A5)
    |--------------------------------------------------------------------------
    | Đọc hoàn toàn từ biến môi trường trong .env để không lưu thông tin thật
    | trong mã nguồn công khai.
    */
    'bank_transfer' => BankTransfer::normalize([
        'bank_name' => env('BANK_TRANSFER_BANK_NAME', BankTransfer::DEFAULT_BANK_NAME),
        'bank_id' => env('BANK_TRANSFER_BANK_ID', BankTransfer::DEFAULT_BANK_ID),
        'account_number' => env('BANK_TRANSFER_ACCOUNT_NUMBER', BankTransfer::DEFAULT_ACCOUNT_NUMBER),
        'account_holder' => env('BANK_TRANSFER_ACCOUNT_HOLDER', BankTransfer::DEFAULT_ACCOUNT_HOLDER),
        'branch' => env('BANK_TRANSFER_BRANCH', ''),
        'transfer_note_prefix' => env('BANK_TRANSFER_NOTE_PREFIX', 'CM {ORDER_NUMBER}'),
    ]),
];
