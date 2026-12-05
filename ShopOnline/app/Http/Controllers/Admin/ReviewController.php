<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        $reviews = DB::table('product_reviews')
            ->join('products', 'products.MaSanPham', '=', 'product_reviews.MaSanPham')
            ->leftJoin('users', 'users.MaNguoiDung', '=', 'product_reviews.MaNguoiDung')
            ->select([
                'product_reviews.MaDanhGia',
                'product_reviews.SoSao',
                'product_reviews.NoiDung',
                'product_reviews.TrangThai',
                'product_reviews.NgayTao',
                'products.TenSanPham',
                'products.MaSKU',
                'users.HoTen',
                'users.Email',
            ])
            ->orderByDesc('product_reviews.NgayTao')
            ->paginate(20);

        return view('admin.reviews.index', compact('reviews'));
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
