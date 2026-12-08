<?php
// Xử lý danh sách sản phẩm yêu thích của khách hàng.

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WishlistController extends Controller
{
    public function markAlertsRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        DB::table('wishlist_alerts')
            ->where('MaNguoiDung', (int) $user->getKey())
            ->whereNull('DaDocLuc')
            ->update(['DaDocLuc' => Carbon::now()]);

        return back()->with('success', 'Đã đánh dấu tất cả thông báo sản phẩm là đã đọc.');
    }

    public function updateSettings(Request $request, int $productId): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $validated = $request->validate([
            'ThongBaoHetHang' => ['nullable', 'boolean'],
            'ThongBaoGiamGia' => ['nullable', 'boolean'],
            'GiaMongMuon' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        $updated = DB::table('wishlists')
            ->where('MaNguoiDung', (int) $user->getKey())
            ->where('MaSanPham', $productId)
            ->update([
                'ThongBaoHetHang' => $request->boolean('ThongBaoHetHang'),
                'ThongBaoGiamGia' => $request->boolean('ThongBaoGiamGia'),
                'GiaMongMuon' => $validated['GiaMongMuon'] !== null
                    ? (float) $validated['GiaMongMuon']
                    : null,
            ]);

        abort_if($updated === 0, 404);

        return back()->with('success', 'Đã lưu tùy chọn thông báo cho sản phẩm yêu thích.');
    }

    /**
     * Thêm / Bỏ yêu thích sản phẩm.
     */
    public function toggle(Request $request, int $productId): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        if (!$user) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vui lòng đăng nhập để lưu sản phẩm yêu thích!',
                    'redirect' => route('login'),
                ], 401);
            }
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để lưu sản phẩm yêu thích.');
        }

        $userId = (int) $user->getKey();
        $exists = DB::table('wishlists')
            ->where('MaNguoiDung', $userId)
            ->where('MaSanPham', $productId)
            ->first();

        if ($exists) {
            DB::table('wishlists')
                ->where('MaNguoiDung', $userId)
                ->where('MaSanPham', $productId)
                ->delete();
            $favorited = false;
            $msg = 'Đã bỏ sản phẩm khỏi danh sách yêu thích.';
        } else {
            DB::table('wishlists')->insertOrIgnore([
                'MaNguoiDung' => $userId,
                'MaSanPham' => $productId,
                'NgayTao' => Carbon::now(),
            ]);
            $favorited = true;
            $msg = 'Đã thêm sản phẩm vào danh sách yêu thích!';
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'favorited' => $favorited,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }
}
