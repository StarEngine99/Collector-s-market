<?php
// Trang công khai và đăng ký tham gia raffle miễn phí.

namespace App\Http\Controllers;

use App\Services\RaffleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class RaffleController extends Controller
{
    public function __construct(
        private readonly RaffleService $raffleService
    ) {
    }

    public function index(Request $request): View
    {
        return view('raffles.index', $this->raffleService->publicIndex(
            $request->user() !== null ? (int) $request->user()->getKey() : null
        ));
    }

    public function join(Request $request, string $slug): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null || $user->isLocked(), 403);

        try {
            $ticket = $this->raffleService->join($slug, (int) $user->getKey());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Bạn đã tham gia miễn phí. Mã vé của bạn: ' . $ticket);
    }
}
