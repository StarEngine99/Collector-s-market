<?php
// Quản lý lượt chơi duy nhất và tạo phiếu giảm giá Flappy Bird ở phía máy chủ.

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FlappyGameService
{
    private const MAX_GATES = 120;
    private const MIN_GATE_INTERVAL_MILLISECONDS = 900;

    public function __construct(
        private readonly ?NotificationService $notificationService = null
    ) {
    }

    private function notifications(): NotificationService
    {
        return $this->notificationService ?? app(NotificationService::class);
    }

    /**
     * Trả về trạng thái lượt chơi hiện có và phiếu thưởng của tài khoản.
     *
     * @return array<string, mixed>
     */
    public function status(int $userId): array
    {
        $attempt = DB::table('flappy_game_attempts')
            ->where('MaNguoiDung', $userId)
            ->first();

        if ($attempt === null) {
            return ['state' => 'available', 'gates_passed' => 0, 'discount_percent' => 0];
        }

        return $this->formatAttempt($attempt, $userId);
    }

    /**
     * Tạo lượt chơi. Ràng buộc UNIQUE trên tài khoản chặn lượt chơi thứ hai kể cả ở tab khác.
     *
     * @return array<string, mixed>
     */
    public function start(int $userId): array
    {
        $existing = DB::table('flappy_game_attempts')
            ->where('MaNguoiDung', $userId)
            ->first();

        if ($existing !== null) {
            return $this->formatAttempt($existing, $userId) + ['started_now' => false];
        }

        $now = Carbon::now();

        try {
            $attemptId = (int) DB::table('flappy_game_attempts')->insertGetId([
                'MaNguoiDung' => $userId,
                'SoCotDaVuot' => 0,
                'TrangThai' => 'playing',
                'BatDauLuc' => $now,
                'CotCuoiLuc' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ], 'MaLuotChoi');
        } catch (QueryException $exception) {
            $existing = DB::table('flappy_game_attempts')
                ->where('MaNguoiDung', $userId)
                ->first();

            if ($existing === null) {
                throw $exception;
            }

            return $this->formatAttempt($existing, $userId) + ['started_now' => false];
        }

        return $this->formatAttempt(
            DB::table('flappy_game_attempts')->where('MaLuotChoi', $attemptId)->first(),
            $userId
        ) + ['started_now' => true];
    }

    /**
     * Ghi nhận một cặp cột đã vượt; máy chủ tự tính điểm và giới hạn tốc độ ghi điểm.
     *
     * @return array<string, mixed>
     */
    public function passGate(int $userId): array
    {
        return DB::transaction(function () use ($userId): array {
            $attempt = DB::table('flappy_game_attempts')
                ->where('MaNguoiDung', $userId)
                ->lockForUpdate()
                ->first();

            if ($attempt === null) {
                return ['state' => 'unstarted', 'message' => 'Bạn chưa bắt đầu lượt chơi.'];
            }

            if ($attempt->TrangThai !== 'playing') {
                return $this->formatAttempt($attempt, $userId);
            }

            $now = Carbon::now();
            $lastGateAt = Carbon::parse($attempt->CotCuoiLuc);
            if ($now->lt($lastGateAt->copy()->addMilliseconds(self::MIN_GATE_INTERVAL_MILLISECONDS))) {
                return ['state' => 'too_fast', 'message' => 'Chưa đủ thời gian để ghi nhận lần vượt cột này.'];
            }

            $gatesPassed = min(self::MAX_GATES, (int) $attempt->SoCotDaVuot + 1);
            DB::table('flappy_game_attempts')
                ->where('MaLuotChoi', $attempt->MaLuotChoi)
                ->update([
                    'SoCotDaVuot' => $gatesPassed,
                    'CotCuoiLuc' => $now,
                    'updated_at' => $now,
                ]);

            return [
                'state' => 'playing',
                'gates_passed' => $gatesPassed,
                'discount_percent' => min(60, $gatesPassed * 0.5),
                'max_gates' => self::MAX_GATES,
            ];
        });
    }

    /**
     * Kết thúc lượt và tạo phiếu phần trăm một lần, đến hết ngày, nếu đã vượt ít nhất một cột.
     *
     * @return array<string, mixed>
     */
    public function finish(int $userId): array
    {
        return DB::transaction(function () use ($userId): array {
            $attempt = DB::table('flappy_game_attempts')
                ->where('MaNguoiDung', $userId)
                ->lockForUpdate()
                ->first();

            if ($attempt === null) {
                return ['state' => 'unstarted', 'message' => 'Bạn chưa bắt đầu lượt chơi.'];
            }

            if ($attempt->TrangThai === 'finished') {
                return $this->formatAttempt($attempt, $userId);
            }

            $now = Carbon::now();
            $discountPercent = min(60, (int) $attempt->SoCotDaVuot * 0.5);

            DB::table('flappy_game_attempts')
                ->where('MaLuotChoi', $attempt->MaLuotChoi)
                ->update([
                    'TrangThai' => 'finished',
                    'KetThucLuc' => $now,
                    'updated_at' => $now,
                ]);

            if ($discountPercent <= 0) {
                $attempt->TrangThai = 'finished';
                $attempt->KetThucLuc = $now;

                return $this->formatAttempt($attempt, $userId);
            }

            $couponCode = $this->uniqueCouponCode();
            $couponId = (int) DB::table('coupons')->insertGetId([
                'MaUuDai' => $couponCode,
                'LoaiPhieu' => 'san_pham',
                'LoaiGiamGia' => 'percent',
                'GiaTriGiam' => $discountPercent,
                'DonHangToiThieu' => 0,
                'SoLanSuDungToiDa' => 1,
                'SoLanSuDungToiDaMoiNguoi' => 1,
                'SoLanDaSuDung' => 0,
                'BatDauLuc' => $now,
                'KetThucLuc' => $now->copy()->endOfDay(),
                'TrangThai' => 'active',
                'NgayTao' => $now,
                'NgayCapNhat' => $now,
            ], 'MaPhieuGiamGia');

            DB::table('user_coupons')->insert([
                'MaNguoiDung' => $userId,
                'MaPhieuGiamGia' => $couponId,
                'NgayLuu' => $now,
            ]);

            DB::table('flappy_game_rewards')->insert([
                'MaNguoiDung' => $userId,
                'MaLuotChoi' => $attempt->MaLuotChoi,
                'MaPhieuGiamGia' => $couponId,
                'PhanTramGiam' => $discountPercent,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->notifications()->notifyPersonalCoupon($userId, $couponId, $couponCode, 'Flappy Bird', $discountPercent, $now);

            $attempt->TrangThai = 'finished';
            $attempt->KetThucLuc = $now;

            return $this->formatAttempt($attempt, $userId);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAttempt(object $attempt, int $userId): array
    {
        $reward = DB::table('flappy_game_rewards')
            ->join('coupons', 'coupons.MaPhieuGiamGia', '=', 'flappy_game_rewards.MaPhieuGiamGia')
            ->where('flappy_game_rewards.MaNguoiDung', $userId)
            ->select([
                'coupons.MaUuDai',
                'coupons.KetThucLuc',
                'flappy_game_rewards.PhanTramGiam',
            ])
            ->first();

        return [
            'state' => $attempt->TrangThai === 'finished' ? 'finished' : 'playing',
            'gates_passed' => (int) $attempt->SoCotDaVuot,
            'discount_percent' => min(60, (int) $attempt->SoCotDaVuot * 0.5),
            'reward' => $reward === null ? null : [
                'code' => $reward->MaUuDai,
                'discount_percent' => (float) $reward->PhanTramGiam,
                'expires_at' => Carbon::parse($reward->KetThucLuc)->toIso8601String(),
            ],
        ];
    }

    private function uniqueCouponCode(): string
    {
        do {
            $code = 'FLAPPY-' . Str::upper(Str::random(12));
        } while (DB::table('coupons')->where('MaUuDai', $code)->exists());

        return $code;
    }
}
