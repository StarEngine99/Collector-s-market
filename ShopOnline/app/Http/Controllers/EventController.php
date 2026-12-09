<?php
// Hiển thị trang sự kiện, khuyến mãi và bài viết công khai cho khách hàng.

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();

        $promotions = Schema::hasTable('promotions')
            ? DB::table('promotions')
                ->where('TrangThai', 'active')
                ->where('BatDauLuc', '<=', $now)
                ->where('KetThucLuc', '>=', $now)
                ->orderByDesc('MaKhuyenMai')
                ->get()
            : collect();

        $posts = Schema::hasTable('posts')
            ? DB::table('posts')
                ->leftJoin('users', 'users.MaNguoiDung', '=', 'posts.MaTacGia')
                ->where('posts.TrangThai', 'published')
                ->where(function ($query) use ($now): void {
                    $query->whereNull('posts.NgayDang')->orWhere('posts.NgayDang', '<=', $now);
                })
                ->select([
                    'posts.MaBaiViet',
                    'posts.TieuDe',
                    'posts.DuongDan',
                    'posts.NoiDung',
                    'posts.NgayDang',
                    'posts.NgayTao',
                    'users.HoTen as TenTacGia',
                ])
                ->orderByDesc('posts.NgayDang')
                ->orderByDesc('posts.MaBaiViet')
                ->get()
            : collect();

        return view('events.index', [
            'promotions' => $promotions,
            'posts' => $posts,
        ]);
    }

    public function show(string $slug): View
    {
        abort_unless(Schema::hasTable('posts'), 404);

        $now = Carbon::now();
        $post = DB::table('posts')
            ->leftJoin('users', 'users.MaNguoiDung', '=', 'posts.MaTacGia')
            ->where('posts.DuongDan', $slug)
            ->where('posts.TrangThai', 'published')
            ->where(function ($query) use ($now): void {
                $query->whereNull('posts.NgayDang')->orWhere('posts.NgayDang', '<=', $now);
            })
            ->select([
                'posts.MaBaiViet',
                'posts.TieuDe',
                'posts.DuongDan',
                'posts.NoiDung',
                'posts.NgayDang',
                'posts.NgayTao',
                'users.HoTen as TenTacGia',
            ])
            ->first();

        abort_if($post === null, 404);

        return view('events.show', [
            'post' => $post,
        ]);
    }
}
