<?php
// Quản trị chương trình raffle miễn phí.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RaffleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class RaffleController extends Controller
{
    public function __construct(
        private readonly RaffleService $raffleService
    ) {
    }

    public function index(): View
    {
        $campaigns = DB::table('raffle_campaigns as rc')
            ->leftJoin('raffle_entries as re', 're.MaRaffle', '=', 'rc.MaRaffle')
            ->select('rc.*')
            ->selectRaw('COUNT(re.MaThamGia) AS SoVe')
            ->groupBy('rc.MaRaffle')
            ->orderByDesc('rc.MaRaffle')
            ->paginate(15);

        return view('admin.raffles.index', ['campaigns' => $campaigns]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'TieuDe' => ['required', 'string', 'min:3', 'max:180'],
            'MoTa' => ['nullable', 'string', 'max:5000'],
            'GiaiThuong' => ['required', 'string', 'min:2', 'max:200'],
            'TheLe' => ['required', 'string', 'min:10', 'max:10000'],
            'SoNguoiThang' => ['required', 'integer', 'min:1', 'max:20'],
            'BatDauLuc' => ['required', 'date', 'after_or_equal:now'],
            'KetThucLuc' => ['required', 'date', 'after:BatDauLuc'],
            'XacNhanMienPhi' => ['accepted'],
        ]);

        try {
            $campaignId = $this->raffleService->createCampaign(
                $validated,
                (int) $request->user()->getKey()
            );
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['TieuDe' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.raffles.index')
            ->with('success', 'Đã tạo raffle miễn phí #' . $campaignId . '. Công khai thể lệ trước khi chia sẻ chương trình.');
    }

    public function draw(Request $request, int $id): RedirectResponse
    {
        try {
            $result = $this->raffleService->draw($id);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = $result['winners'] === []
            ? 'Đã kết thúc chương trình: không có người tham gia nên không có vé trúng thưởng.'
            : 'Đã rút thăm công khai. Vé trúng: ' . implode(', ', $result['winners']);

        return back()->with('success', $message);
    }
}
