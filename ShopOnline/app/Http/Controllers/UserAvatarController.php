<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UserAvatarController extends Controller
{
    public function show(int $userId): Response
    {
        $avatar = DB::table('user_avatars')
            ->select(['DuLieuAnh', 'LoaiNoiDung'])
            ->where('MaNguoiDung', $userId)
            ->first();

        if ($avatar === null || ! is_string($avatar->DuLieuAnh) || $avatar->DuLieuAnh === '') {
            abort(404);
        }

        $contentType = match ($avatar->LoaiNoiDung) {
            'image/jpeg', 'image/png', 'image/webp' => $avatar->LoaiNoiDung,
            default => abort(404),
        };

        return response($avatar->DuLieuAnh)
            ->header('Content-Type', $contentType)
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'no-store');
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        abort_if($user === null || $user->isLocked(), 403);

        $file = $validated['avatar'];
        $contentType = $file->getMimeType();
        abort_unless(in_array($contentType, ['image/jpeg', 'image/png', 'image/webp'], true), 422);

        DB::table('user_avatars')->updateOrInsert(
            ['MaNguoiDung' => (int) $user->getKey()],
            [
                'DuLieuAnh' => $file->get(),
                'LoaiNoiDung' => $contentType,
                'NgayCapNhat' => now(),
            ]
        );

        return response()->json([
            'url' => route('user-avatars.show', (int) $user->getKey()),
        ]);
    }
}
