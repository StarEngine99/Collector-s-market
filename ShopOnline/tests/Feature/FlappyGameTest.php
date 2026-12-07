<?php
// Kiểm thử lượt chơi duy nhất, điểm do máy chủ ghi nhận và phiếu thưởng cá nhân.

namespace Tests\Feature;

use App\Models\User;
use App\Services\CouponManagementService;
use App\Services\FlappyGameService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FlappyGameTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('MaNguoiDung');
            $table->string('HoTen');
            $table->string('Email')->unique();
            $table->string('SoDienThoai')->nullable();
            $table->string('MatKhau');
            $table->string('TrangThai')->default('active');
            $table->timestamp('XacThucEmailLuc')->nullable();
            $table->string('MaGhiNho')->nullable();
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
            $table->timestamp('NgayXoa')->nullable();
        });

        Schema::create('coupons', function (Blueprint $table): void {
            $table->bigIncrements('MaPhieuGiamGia');
            $table->string('MaUuDai')->unique();
            $table->string('LoaiPhieu')->default('san_pham');
            $table->string('LoaiGiamGia');
            $table->decimal('GiaTriGiam', 12, 2);
            $table->decimal('DonHangToiThieu', 12, 2)->default(0);
            $table->unsignedInteger('SoLanSuDungToiDa')->nullable();
            $table->unsignedInteger('SoLanSuDungToiDaMoiNguoi')->nullable();
            $table->unsignedInteger('SoLanDaSuDung')->default(0);
            $table->dateTime('BatDauLuc');
            $table->dateTime('KetThucLuc');
            $table->string('TrangThai')->default('active');
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });

        Schema::create('user_coupons', function (Blueprint $table): void {
            $table->unsignedBigInteger('MaNguoiDung');
            $table->unsignedBigInteger('MaPhieuGiamGia');
            $table->timestamp('NgayLuu')->nullable();
            $table->primary(['MaNguoiDung', 'MaPhieuGiamGia']);
        });

        Schema::create('coupon_redemptions', function (Blueprint $table): void {
            $table->bigIncrements('MaLuotSuDung');
            $table->unsignedBigInteger('MaPhieuGiamGia');
            $table->unsignedBigInteger('MaNguoiDung')->nullable();
            $table->unsignedBigInteger('MaDonHang');
        });

        $migration = require database_path(
            'migrations/2026_12_07_000001_create_flappy_game_rewards_tables.php'
        );
        $migration->up();
        Carbon::setTestNow('2026-12-07 14:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_records_one_server_side_attempt_and_saves_a_same_day_personal_coupon(): void
    {
        $userId = $this->createUser('player');
        $game = app(FlappyGameService::class);

        $this->assertTrue($game->start($userId)['started_now']);
        $this->assertFalse($game->start($userId)['started_now']);
        $this->assertSame('too_fast', $game->passGate($userId)['state']);

        Carbon::setTestNow(Carbon::now()->addSecond());
        $firstGate = $game->passGate($userId);
        $this->assertSame(1, $firstGate['gates_passed']);
        $this->assertSame(0.5, $firstGate['discount_percent']);

        Carbon::setTestNow(Carbon::now()->addSecond());
        $secondGate = $game->passGate($userId);
        $this->assertSame(2, $secondGate['gates_passed']);
        $this->assertSame(1.0, $secondGate['discount_percent']);

        $result = $game->finish($userId);
        $this->assertSame('finished', $result['state']);
        $this->assertSame(1.0, $result['reward']['discount_percent']);
        $this->assertDatabaseHas('user_coupons', [
            'MaNguoiDung' => $userId,
            'MaPhieuGiamGia' => DB::table('coupons')->where('MaUuDai', $result['reward']['code'])->value('MaPhieuGiamGia'),
        ]);
        $this->assertSame('2026-12-07T23:59:59+00:00', $result['reward']['expires_at']);

        $this->assertSame('finished', $game->start($userId)['state']);
        $this->assertSame(2, $game->status($userId)['gates_passed']);
    }

    public function test_a_game_coupon_can_only_be_used_by_the_account_that_earned_it(): void
    {
        $ownerId = $this->createUser('owner');
        $otherId = $this->createUser('other');
        $game = app(FlappyGameService::class);

        $game->start($ownerId);
        Carbon::setTestNow(Carbon::now()->addSecond());
        $game->passGate($ownerId);
        $reward = $game->finish($ownerId)['reward'];

        $coupons = app(CouponManagementService::class);
        $this->assertTrue($coupons->validateAndCalculateDiscount(
            $reward['code'],
            100000,
            $ownerId,
            'san_pham'
        )['valid']);
        $this->assertFalse($coupons->validateAndCalculateDiscount(
            $reward['code'],
            100000,
            $otherId,
            'san_pham'
        )['valid']);
        $this->assertFalse($coupons->validateAndCalculateDiscount(
            $reward['code'],
            100000,
            null,
            'san_pham'
        )['valid']);
    }

    public function test_game_endpoints_require_login_and_a_started_attempt_cannot_be_restarted(): void
    {
        $this->getJson(route('mini-game.flappy.status'))->assertUnauthorized();

        $userId = $this->createUser('endpoint-player');
        $user = User::query()->findOrFail($userId);

        $this->actingAs($user)
            ->postJson(route('mini-game.flappy.start'))
            ->assertOk()
            ->assertJsonPath('state', 'playing')
            ->assertJsonPath('started_now', true);

        $this->postJson(route('mini-game.flappy.start'))
            ->assertOk()
            ->assertJsonPath('state', 'playing')
            ->assertJsonPath('started_now', false);
    }

    public function test_reward_is_capped_at_sixty_percent(): void
    {
        $userId = $this->createUser('max-score');
        $game = app(FlappyGameService::class);
        $game->start($userId);

        DB::table('flappy_game_attempts')
            ->where('MaNguoiDung', $userId)
            ->update(['SoCotDaVuot' => 119]);
        Carbon::setTestNow(Carbon::now()->addSecond());

        $lastGate = $game->passGate($userId);
        $this->assertSame(120, $lastGate['gates_passed']);
        $this->assertSame(60.0, $lastGate['discount_percent']);

        Carbon::setTestNow(Carbon::now()->addSecond());
        $this->assertSame(60.0, $game->passGate($userId)['discount_percent']);
        $this->assertSame(60.0, $game->finish($userId)['reward']['discount_percent']);
    }

    private function createUser(string $prefix): int
    {
        $now = Carbon::now();

        return (int) DB::table('users')->insertGetId([
            'HoTen' => ucfirst($prefix),
            'Email' => $prefix . '-' . uniqid() . '@example.test',
            'MatKhau' => 'unused',
            'TrangThai' => 'active',
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ], 'MaNguoiDung');
    }
}
