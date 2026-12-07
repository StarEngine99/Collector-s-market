<?php
// Cung cấp trạng thái và thao tác lượt chơi Flappy Bird cho tài khoản đã đăng nhập.

namespace App\Http\Controllers;

use App\Services\FlappyGameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FlappyGameController extends Controller
{
    public function __construct(private readonly FlappyGameService $game)
    {
    }

    public function status(Request $request): JsonResponse
    {
        $this->ensureAccountCanPlay($request);

        return response()->json($this->game->status((int) $request->user()->getAuthIdentifier()));
    }

    public function start(Request $request): JsonResponse
    {
        $this->ensureAccountCanPlay($request);

        return response()->json($this->game->start((int) $request->user()->getAuthIdentifier()));
    }

    public function passGate(Request $request): JsonResponse
    {
        $this->ensureAccountCanPlay($request);
        $result = $this->game->passGate((int) $request->user()->getAuthIdentifier());

        return response()->json($result, $result['state'] === 'too_fast' ? 422 : 200);
    }

    public function finish(Request $request): JsonResponse
    {
        $this->ensureAccountCanPlay($request);

        return response()->json($this->game->finish((int) $request->user()->getAuthIdentifier()));
    }

    private function ensureAccountCanPlay(Request $request): void
    {
        abort_if($request->user()?->isLocked(), 403, 'Tài khoản này hiện không được phép chơi.');
    }
}
