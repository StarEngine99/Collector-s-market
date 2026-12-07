<?php
// Tạo bảng lượt chơi Flappy Bird và phiếu thưởng gắn với từng tài khoản.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flappy_game_attempts', function (Blueprint $table): void {
            $table->bigIncrements('MaLuotChoi');
            $table->unsignedBigInteger('MaNguoiDung')->unique();
            $table->unsignedSmallInteger('SoCotDaVuot')->default(0);
            $table->string('TrangThai', 20)->default('playing');
            $table->dateTime('BatDauLuc');
            $table->dateTime('CotCuoiLuc')->nullable();
            $table->dateTime('KetThucLuc')->nullable();
            $table->timestamps();

            $table->foreign('MaNguoiDung', 'flappy_attempts_user_fk')
                ->references('MaNguoiDung')
                ->on('users')
                ->cascadeOnDelete();
        });

        Schema::create('flappy_game_rewards', function (Blueprint $table): void {
            $table->bigIncrements('MaPhanThuong');
            $table->unsignedBigInteger('MaNguoiDung')->unique();
            $table->unsignedBigInteger('MaLuotChoi')->unique();
            $table->unsignedBigInteger('MaPhieuGiamGia')->unique();
            $table->decimal('PhanTramGiam', 5, 2);
            $table->timestamps();

            $table->foreign('MaNguoiDung', 'flappy_rewards_user_fk')
                ->references('MaNguoiDung')
                ->on('users')
                ->cascadeOnDelete();
            $table->foreign('MaLuotChoi', 'flappy_rewards_attempt_fk')
                ->references('MaLuotChoi')
                ->on('flappy_game_attempts')
                ->cascadeOnDelete();
            $table->foreign('MaPhieuGiamGia', 'flappy_rewards_coupon_fk')
                ->references('MaPhieuGiamGia')
                ->on('coupons')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flappy_game_rewards');
        Schema::dropIfExists('flappy_game_attempts');
    }
};
