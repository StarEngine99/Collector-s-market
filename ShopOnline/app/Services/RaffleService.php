<?php
// Quản lý raffle khuyến mãi miễn phí và kết quả rút thăm có thể kiểm chứng.

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class RaffleService
{
    /**
     * @param array<string, mixed> $data
     */
    public function createCampaign(array $data, ?int $creatorId): int
    {
        $seed = bin2hex(random_bytes(32));
        $now = Carbon::now();
        $slug = Str::slug((string) $data['TieuDe']);
        $slug = $slug !== '' ? $slug : 'raffle';

        do {
            $candidate = $slug . '-' . Str::lower(Str::random(6));
            $exists = DB::table('raffle_campaigns')->where('DuongDan', $candidate)->exists();
        } while ($exists);

        return (int) DB::table('raffle_campaigns')->insertGetId([
            'TieuDe' => trim((string) $data['TieuDe']),
            'DuongDan' => $candidate,
            'MoTa' => $data['MoTa'] ?? null,
            'GiaiThuong' => trim((string) $data['GiaiThuong']),
            'TheLe' => trim((string) $data['TheLe']),
            'SoNguoiThang' => (int) $data['SoNguoiThang'],
            'BatDauLuc' => Carbon::parse((string) $data['BatDauLuc']),
            'KetThucLuc' => Carbon::parse((string) $data['KetThucLuc']),
            'TrangThai' => 'open',
            'SeedHash' => hash('sha256', $seed),
            'SeedCipher' => Crypt::encryptString($seed),
            'MaNguoiTao' => $creatorId,
            'NgayTao' => $now,
            'NgayCapNhat' => $now,
        ]);
    }

    /**
     * @return array{campaigns: LengthAwarePaginator, entries: array<int, object>, my_tickets: array<int, ?string>}
     */
    public function publicIndex(?int $userId = null): array
    {
        $campaigns = DB::table('raffle_campaigns')
            ->orderByRaw("CASE WHEN TrangThai = 'drawn' THEN 1 ELSE 0 END")
            ->orderByDesc('BatDauLuc')
            ->paginate(12);

        $ids = $campaigns->getCollection()->pluck('MaRaffle')->all();
        $entries = [];
        $myTickets = [];

        if ($ids !== []) {
            $entries = DB::table('raffle_entries')
                ->whereIn('MaRaffle', $ids)
                ->select('MaRaffle')
                ->selectRaw('COUNT(*) AS total')
                ->groupBy('MaRaffle')
                ->pluck('total', 'MaRaffle')
                ->all();

            if ($userId !== null) {
                $myTickets = DB::table('raffle_entries')
                    ->whereIn('MaRaffle', $ids)
                    ->where('MaNguoiDung', $userId)
                    ->pluck('MaVe', 'MaRaffle')
                    ->all();
            }
        }

        return [
            'campaigns' => $campaigns,
            'entries' => $entries,
            'my_tickets' => $myTickets,
        ];
    }

    public function join(string $slug, int $userId): string
    {
        return DB::transaction(function () use ($slug, $userId): string {
            $campaign = DB::table('raffle_campaigns')
                ->where('DuongDan', $slug)
                ->lockForUpdate()
                ->first();

            if ($campaign === null) {
                throw new RuntimeException('Không tìm thấy chương trình raffle.');
            }

            $now = Carbon::now();
            if (
                $campaign->TrangThai !== 'open' ||
                $now->lt(Carbon::parse($campaign->BatDauLuc)) ||
                $now->gte(Carbon::parse($campaign->KetThucLuc))
            ) {
                throw new RuntimeException('Thời gian tham gia chương trình đã kết thúc hoặc chưa bắt đầu.');
            }

            $existing = DB::table('raffle_entries')
                ->where('MaRaffle', $campaign->MaRaffle)
                ->where('MaNguoiDung', $userId)
                ->first();
            if ($existing !== null) {
                return (string) $existing->MaVe;
            }

            do {
                $ticket = strtoupper(bin2hex(random_bytes(6)));
                $ticketExists = DB::table('raffle_entries')->where('MaVe', $ticket)->exists();
            } while ($ticketExists);

            DB::table('raffle_entries')->insert([
                'MaRaffle' => $campaign->MaRaffle,
                'MaNguoiDung' => $userId,
                'MaVe' => $ticket,
                'NgayTao' => $now,
            ]);

            return $ticket;
        });
    }

    /**
     * Rút thăm theo thứ tự vé công khai, seed được cam kết trước khi mở và tiết lộ sau khi rút.
     */
    public function draw(int $campaignId): array
    {
        return DB::transaction(function () use ($campaignId): array {
            $campaign = DB::table('raffle_campaigns')
                ->where('MaRaffle', $campaignId)
                ->lockForUpdate()
                ->first();

            if ($campaign === null) {
                throw new RuntimeException('Không tìm thấy chương trình raffle.');
            }
            if ($campaign->TrangThai !== 'open') {
                throw new RuntimeException('Chương trình này không còn ở trạng thái có thể rút thăm.');
            }
            if (Carbon::now()->lt(Carbon::parse($campaign->KetThucLuc))) {
                throw new RuntimeException('Chỉ được rút thăm sau thời điểm kết thúc đã công bố.');
            }

            $entries = DB::table('raffle_entries')
                ->where('MaRaffle', $campaignId)
                ->orderBy('MaVe')
                ->pluck('MaVe')
                ->map(static fn ($ticket): string => (string) $ticket)
                ->all();

            $seed = Crypt::decryptString((string) $campaign->SeedCipher);
            if (! hash_equals((string) $campaign->SeedHash, hash('sha256', $seed))) {
                throw new RuntimeException('Seed kiểm chứng không khớp cam kết; đã dừng rút thăm.');
            }

            $winners = $this->selectWinners(
                $entries,
                min((int) $campaign->SoNguoiThang, count($entries)),
                $seed,
                $campaignId
            );

            DB::table('raffle_campaigns')->where('MaRaffle', $campaignId)->update([
                'TrangThai' => 'drawn',
                'SeedReveal' => $seed,
                'DanhSachVe' => json_encode($entries, JSON_THROW_ON_ERROR),
                'VeTrungThuong' => json_encode($winners, JSON_THROW_ON_ERROR),
                'RutThamLuc' => Carbon::now(),
                'NgayCapNhat' => Carbon::now(),
            ]);

            return [
                'tickets' => $entries,
                'winners' => $winners,
                'seed' => $seed,
            ];
        });
    }

    private function selectWinners(array $tickets, int $winnerCount, string $seed, int $campaignId): array
    {
        $pool = array_values($tickets);
        $counter = 0;
        $count = count($pool);
        $modulus = 4294967296;

        for ($i = $count - 1; $i > 0; $i--) {
            $range = $i + 1;
            $limit = intdiv($modulus, $range) * $range;
            do {
                $message = $campaignId . '|' . implode(',', $tickets) . '|' . $counter++;
                $digest = hash_hmac('sha256', $message, $seed, true);
                $value = unpack('Nvalue', substr($digest, 0, 4))['value'];
            } while ($value >= $limit);

            $swapIndex = $value % $range;
            [$pool[$i], $pool[$swapIndex]] = [$pool[$swapIndex], $pool[$i]];
        }

        return array_slice($pool, 0, $winnerCount);
    }
}
