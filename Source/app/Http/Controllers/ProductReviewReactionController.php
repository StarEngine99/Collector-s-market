<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductReviewReactionController extends Controller
{
    public function store(Request $request, int $productId, int $reviewId): RedirectResponse
    {
        $validated = $request->validate([
            'reaction' => ['required', 'in:like,dislike'],
        ]);

        $review = DB::table('product_reviews')
            ->join('products', 'products.MaSanPham', '=', 'product_reviews.MaSanPham')
            ->select('products.DuongDan')
            ->where('product_reviews.MaDanhGia', $reviewId)
            ->where('product_reviews.MaSanPham', $productId)
            ->whereIn('product_reviews.TrangThai', ['published', 'approved'])
            ->first();
        abort_if($review === null, 404);

        $userId = (int) $request->user()->getKey();
        DB::transaction(function () use ($reviewId, $userId, $validated): void {
            $existing = DB::table('product_review_votes')
                ->where('MaDanhGia', $reviewId)
                ->where('MaNguoiDung', $userId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->Loai === $validated['reaction']) {
                DB::table('product_review_votes')
                    ->where('MaDanhGia', $reviewId)
                    ->where('MaNguoiDung', $userId)
                    ->delete();

                return;
            }

            DB::table('product_review_votes')->upsert(
                [[
                    'MaDanhGia' => $reviewId,
                    'MaNguoiDung' => $userId,
                    'Loai' => $validated['reaction'],
                    'NgayTao' => now(),
                    'NgayCapNhat' => now(),
                ]],
                ['MaDanhGia', 'MaNguoiDung'],
                ['Loai', 'NgayCapNhat']
            );
        });

        return redirect()->to(route('products.show', $review->DuongDan).'#review-'.$reviewId);
    }
}
