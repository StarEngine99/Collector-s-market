<?php
// Quản trị chương trình điểm thưởng và hạng thành viên.

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LoyaltyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class LoyaltyController extends Controller
{
    public function __construct(
        private readonly LoyaltyService $loyaltyService
    ) {
    }

    public function index(Request $request): View
    {
        $tierId = filter_var($request->query('tier_id'), FILTER_VALIDATE_INT);

        return view('admin.loyalty.index', $this->loyaltyService->adminDashboard(
            $tierId !== false && $tierId !== null ? $tierId : null
        ));
    }

    public function updateTiers(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tiers' => ['required', 'array'],
            'tiers.*.MaHang' => ['required', 'integer', 'distinct', 'exists:tiers,MaHang'],
            'tiers.*.MocChiTieu' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'tiers.*.PhanTramGiam' => ['required', 'numeric', 'between:0,100'],
        ]);

        try {
            $this->loyaltyService->updateTiers($validated['tiers']);
        } catch (RuntimeException $exception) {
            return back()->withInput()->withErrors(['tiers' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.loyalty.index')
            ->with('success', 'Đã lưu các mốc hạng và cập nhật hạng thành viên.');
    }
}
