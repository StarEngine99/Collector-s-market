<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        $reviews = DB::table('product_reviews')
            ->join('products', 'products.MaSanPham', '=', 'product_reviews.MaSanPham')
            ->leftJoin('users', 'users.MaNguoiDung', '=', 'product_reviews.MaNguoiDung')
            ->leftJoin('user_avatars', 'user_avatars.MaNguoiDung', '=', 'users.MaNguoiDung')
            ->select([
                'product_reviews.MaDanhGia',
                'product_reviews.SoSao',
                'product_reviews.NoiDung',
                'product_reviews.TrangThai',
                'product_reviews.NgayTao',
                'product_reviews.PhanHoiCuaShop',
                'products.TenSanPham',
                'products.DuongDan',
                'products.MaSKU',
                'users.MaNguoiDung as ReviewUserId',
                'users.HoTen',
                'users.Email',
                'user_avatars.MaNguoiDung as HasAvatar',
            ])
            ->orderByDesc('product_reviews.NgayTao')
            ->paginate(20);

        return view('admin.reviews.index', compact('reviews'));
    }

    public function reply(Request $request, int $reviewId): RedirectResponse
    {
        $validated = $request->validate([
            'reply' => ['required', 'string', 'max:2000'],
        ]);

        $reviewExists = DB::table('product_reviews')
            ->where('MaDanhGia', $reviewId)
            ->exists();
        abort_if(! $reviewExists, 404);

        DB::table('product_reviews')
            ->where('MaDanhGia', $reviewId)
            ->update([
                'PhanHoiCuaShop' => trim($validated['reply']),
                'PhanHoiLuc' => now(),
            ]);

        return redirect()
            ->route('admin.reviews.index')
            ->with('success', 'Đã lưu phản hồi cho đánh giá.');
    }

    public function toggleVisibility(int $reviewId): RedirectResponse
    {
        $review = DB::table('product_reviews')
            ->where('MaDanhGia', $reviewId)
            ->first();
        abort_if($review === null, 404);

        $newStatus = $review->TrangThai === 'published' ? 'rejected' : 'published';
        DB::table('product_reviews')
            ->where('MaDanhGia', $reviewId)
            ->update([
                'TrangThai' => $newStatus,
                'NgayCapNhat' => now(),
            ]);

        return redirect()
            ->route('admin.reviews.index')
            ->with('success', $newStatus === 'published' ? 'Đã hiển thị đánh giá.' : 'Đã ẩn đánh giá.');
    }

    public function destroy(int $reviewId): RedirectResponse
    {
        $deleted = DB::table('product_reviews')
            ->where('MaDanhGia', $reviewId)
            ->delete();
        abort_if($deleted === 0, 404);

        return redirect()
            ->route('admin.reviews.index')
            ->with('success', 'Đã xóa đánh giá.');
    }
}
