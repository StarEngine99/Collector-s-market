<?php
// Quản trị pool, tỉ lệ quay và phiếu nhận thưởng.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WishService;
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

    public function index(): View
    {
        return view('admin.wishes.index', $this->wishService->adminDashboard());
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'points_per_spin' => ['required', 'integer', 'min:1', 'max:1000000'],
            'special_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'rare_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'pity_threshold' => ['required', 'integer', 'min:1', 'max:10000'],
            'rare_expiry_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'daily_login_spins' => ['required', 'integer', 'min:0', 'max:10'],
            'completed_order_spins' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        try {
            $this->wishService->updateSettings($validated, Carbon::now());
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã lưu cài đặt Cầu Nguyện.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'MaSanPham' => ['required', 'integer', 'exists:products,MaSanPham'],
            'SoLuongTon' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);

        try {
            $this->wishService->createPoolItem(
                (int) $validated['MaSanPham'],
                $validated['SoLuongTon'] !== null ? (int) $validated['SoLuongTon'] : null,
                Carbon::now()
            );
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã thêm sản phẩm vào pool Đặc biệt.');
    }

    public function updateItem(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'SoLuongTon' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'TrangThai' => ['required', 'in:active,inactive'],
        ]);

        try {
            $this->wishService->updatePoolItem(
                $id,
                $validated['SoLuongTon'] !== null ? (int) $validated['SoLuongTon'] : null,
                (string) $validated['TrangThai'],
                Carbon::now()
            );
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã cập nhật phần thưởng.');
    }

    public function removeItem(int $id): RedirectResponse
    {
        try {
            $this->wishService->removePoolItem($id, Carbon::now());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã xóa hoặc ngừng phát phần thưởng.');
    }

    public function updateClaim(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'TrangThai' => ['required', 'in:approved,shipped,delivered,rejected'],
            'GhiChuAdmin' => ['nullable', 'string', 'max:1000'],
            'MaVanDon' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $this->wishService->updateClaimStatus(
                $id,
                (int) $request->user()->getKey(),
                $validated,
                Carbon::now()
            );
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Đã cập nhật phiếu nhận thưởng.');
    }
}
