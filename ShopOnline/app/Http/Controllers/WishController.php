<?php
// Hiển thị và xử lý Cầu Nguyện cho khách hàng.

namespace App\Http\Controllers;

use App\Services\WishService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;

class WishController extends Controller
{
    public function __construct(private readonly WishService $wishService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null || $user->isLocked(), 403);

        return view('wish.index', $this->wishService->accountPage((int) $user->getKey()));
    }

    public function terms(): View
    {
        return view('wish.terms', $this->wishService->publicRules());
    }

    public function exchange(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null || $user->isLocked(), 403);
        $validated = $request->validate([
            'spin_count' => ['required', 'integer', 'between:1,10'],
        ]);

        try {
            $points = $this->wishService->exchangePoints(
                (int) $user->getKey(),
                (int) $validated['spin_count'],
                Carbon::now()
            );
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('wish.index')
            ->with('success', 'Đã đổi ' . number_format($points, 0, ',', '.') . ' điểm lấy ' . (int) $validated['spin_count'] . ' lượt Cầu Nguyện.');
    }

    public function draw(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null || $user->isLocked(), 403);
        $validated = $request->validate([
            'spin_count' => ['required', 'integer', 'in:1,10'],
            'exchange_missing' => ['sometimes', 'boolean'],
        ]);

        try {
            $result = $this->wishService->draw(
                (int) $user->getKey(),
                (int) $validated['spin_count'],
                Carbon::now(),
                (bool) ($validated['exchange_missing'] ?? false)
            );
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $result['results'] = array_map(function (array $reward): array {
            $reward['card_html'] = view('wish.partials.reward-card', [
                'rarity' => $reward['rarity'],
                'title' => $reward['title'],
                'caption' => $reward['caption'],
                'imageUrl' => $reward['image_url'],
                'pityStep' => $reward['pity_step'],
                'claimStatus' => null,
            ])->render();

            return $reward;
        }, $result['results']);

        return response()->json($result);
    }
}
