<?php

namespace Tests\Feature;

use App\Services\RaffleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class RaffleServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('raffle_entries');
        Schema::dropIfExists('raffle_campaigns');
        Schema::create('raffle_campaigns', function (Blueprint $table): void {
            $table->bigIncrements('MaRaffle');
            $table->string('TieuDe');
            $table->string('DuongDan')->unique();
            $table->text('MoTa')->nullable();
            $table->string('GiaiThuong');
            $table->text('TheLe');
            $table->unsignedTinyInteger('SoNguoiThang');
            $table->timestamp('BatDauLuc');
            $table->timestamp('KetThucLuc');
            $table->string('TrangThai');
            $table->char('SeedHash', 64);
            $table->text('SeedCipher');
            $table->text('SeedReveal')->nullable();
            $table->json('DanhSachVe')->nullable();
            $table->json('VeTrungThuong')->nullable();
            $table->unsignedBigInteger('MaNguoiTao')->nullable();
            $table->timestamp('RutThamLuc')->nullable();
            $table->timestamp('NgayTao')->nullable();
            $table->timestamp('NgayCapNhat')->nullable();
        });
        Schema::create('raffle_entries', function (Blueprint $table): void {
            $table->bigIncrements('MaThamGia');
            $table->unsignedBigInteger('MaRaffle');
            $table->unsignedBigInteger('MaNguoiDung');
            $table->char('MaVe', 12)->unique();
            $table->timestamp('NgayTao')->nullable();
            $table->unique(['MaRaffle', 'MaNguoiDung']);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_join_returns_the_existing_ticket_instead_of_creating_a_second_entry(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $service = app(RaffleService::class);
        $campaignId = $service->createCampaign($this->campaignData(), null);
        $slug = (string) DB::table('raffle_campaigns')->where('MaRaffle', $campaignId)->value('DuongDan');

        $firstTicket = $service->join($slug, 42);
        $secondTicket = $service->join($slug, 42);

        $this->assertSame($firstTicket, $secondTicket);
        $this->assertSame(1, DB::table('raffle_entries')->count());
    }

    public function test_join_is_rejected_before_start_and_after_end(): void
    {
        Carbon::setTestNow('2026-12-10 10:59:00');
        $service = app(RaffleService::class);
        $campaignId = $service->createCampaign($this->campaignData(), null);
        $slug = (string) DB::table('raffle_campaigns')->where('MaRaffle', $campaignId)->value('DuongDan');

        try {
            $service->join($slug, 42);
            $this->fail('Joining must not be possible before the advertised start.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('chưa bắt đầu', $exception->getMessage());
        }

        Carbon::setTestNow('2026-12-11 12:00:00');
        try {
            $service->join($slug, 42);
            $this->fail('Joining must not be possible after the advertised end.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('kết thúc', $exception->getMessage());
        }

        $this->assertSame(0, DB::table('raffle_entries')->count());
    }

    public function test_draw_is_blocked_until_the_published_end_time_and_reveals_the_committed_seed(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $service = app(RaffleService::class);
        $campaignId = $service->createCampaign($this->campaignData(), null);
        $slug = (string) DB::table('raffle_campaigns')->where('MaRaffle', $campaignId)->value('DuongDan');
        $service->join($slug, 42);
        $service->join($slug, 84);

        try {
            $service->draw($campaignId);
            $this->fail('Drawing must remain unavailable until the announced end.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('sau thời điểm kết thúc', $exception->getMessage());
        }

        Carbon::setTestNow('2026-12-12 12:00:00');
        $result = $service->draw($campaignId);
        $campaign = DB::table('raffle_campaigns')->where('MaRaffle', $campaignId)->first();

        $this->assertSame('drawn', $campaign->TrangThai);
        $this->assertSame(hash('sha256', $result['seed']), $campaign->SeedHash);
        $this->assertSame($result['seed'], $campaign->SeedReveal);
        $this->assertCount(1, $result['winners']);
        $this->assertSame($result['winners'], json_decode($campaign->VeTrungThuong, true));
    }

    public function test_campaign_with_no_entries_can_be_closed_without_inventing_a_winner(): void
    {
        Carbon::setTestNow('2026-12-12 12:00:00');
        $service = app(RaffleService::class);
        $campaignId = $service->createCampaign($this->campaignData(), null);
        Carbon::setTestNow('2026-12-12 12:00:01');

        $result = $service->draw($campaignId);
        $campaign = DB::table('raffle_campaigns')->where('MaRaffle', $campaignId)->first();

        $this->assertSame([], $result['tickets']);
        $this->assertSame([], $result['winners']);
        $this->assertSame('drawn', $campaign->TrangThai);
        $this->assertSame('[]', $campaign->DanhSachVe);
    }

    private function campaignData(): array
    {
        return [
            'TieuDe' => 'Raffle kiểm thử',
            'MoTa' => null,
            'GiaiThuong' => 'Figure mẫu',
            'TheLe' => 'Tham gia miễn phí, mỗi tài khoản nhận một vé.',
            'SoNguoiThang' => 1,
            'BatDauLuc' => '2026-12-10 11:00:00',
            'KetThucLuc' => '2026-12-11 12:00:00',
        ];
    }
}
