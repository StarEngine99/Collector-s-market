<?php
// Hiển thị công khai các hạng thành viên và quyền lợi.

namespace App\Http\Controllers;

use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TierController extends Controller
{
    public function __construct(
        private readonly LoyaltyService $loyaltyService
    ) {
    }

    public function index(Request $request): View
    {
        $tiers = DB::table('tiers')->orderBy('ThuTu')->get();
        $membership = null;
        if ($request->user() !== null) {
            $membership = $this->loyaltyService->accountOverview((int) $request->user()->getKey());
        }

        return view('loyalty.tiers', [
            'tiers' => $tiers,
            'membership' => $membership,
        ]);
    }
}
