<?php
// Điều phối thanh toán, tạo đơn và trang xác nhận đơn hàng.

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\LoyaltyService;
use App\Support\BankTransfer;
use App\Support\VietQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller xử lý Thanh toán và Đặt hàng (A5).
 * Yêu cầu khách hàng đã đăng nhập (`auth`) mới được thanh toán và tạo đơn.
 */
class CheckoutController extends Controller
{
    private const COUPON_SESSION_KEY = 'applied_coupon_code';
    private const SHIPPING_COUPON_SESSION_KEY = 'applied_shipping_coupon_code';

    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutService $checkoutService,
        private readonly LoyaltyService $loyaltyService
    ) {
    }

    /**
     * Hiển thị trang Thanh toán (nhập địa chỉ giao hàng & chọn COD / Chuyển khoản).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null || $user->isLocked(), 403);

        $userId = (int) $user->getKey();
        $sessionKey = $request->session()->getId();
        $couponCode = $request->session()->get(self::COUPON_SESSION_KEY);
        $shippingCouponCode = $request->session()->get(self::SHIPPING_COUPON_SESSION_KEY);

        $summary = $this->cartService->getCartSummary(
            $userId,
            $sessionKey,
            is_string($couponCode) ? $couponCode : null,
            is_string($shippingCouponCode) ? $shippingCouponCode : null
        );

        if ($summary['items']->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Giỏ hàng của bạn đang trống. Vui lòng chọn sản phẩm trước khi thanh toán.');
        }

        if ($summary['has_invalid_items']) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Một số sản phẩm trong giỏ vượt quá tồn kho hoặc đã hết hàng. Vui lòng cập nhật lại giỏ hàng.');
        }

        $addresses = $this->checkoutService->getUserAddresses($userId);
        $defaultAddress = $addresses->firstWhere('MacDinh', 1) ?? $addresses->first();
        $bankTransferConfig = config('storefront.bank_transfer', []);
        $loyaltyQuote = $this->loyaltyService->quoteCheckout(
            $this->loyaltyService->checkoutInfo($userId),
            (float) $summary['subtotal'],
            (float) $summary['discount_amount'],
            (float) $summary['shipping_fee_after_discount']
        );

        return view('checkout.index', [
            'user' => $user,
            'summary' => $summary,
            'addresses' => $addresses,
            'defaultAddress' => $defaultAddress,
            'bankTransferConfig' => $bankTransferConfig,
            'bankTransferConfigured' => BankTransfer::isConfigured($bankTransferConfig),
            'loyaltyQuote' => $loyaltyQuote,
        ]);
    }

    /**
     * Xử lý tạo đơn hàng (COD hoặc Chuyển khoản).
     */
    public function store(CheckoutRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null || $user->isLocked(), 403);

        $userId = (int) $user->getKey();
        $sessionKey = $request->session()->getId();
        $couponCode = $request->session()->get(self::COUPON_SESSION_KEY);
        $shippingCouponCode = $request->session()->get(self::SHIPPING_COUPON_SESSION_KEY);

        $result = $this->checkoutService->placeOrder(
            $userId,
            $sessionKey,
            $request->validated(),
            is_string($couponCode) ? $couponCode : null,
            is_string($shippingCouponCode) ? $shippingCouponCode : null
        );

        if ($result['status'] !== 'ok' || empty($result['order'])) {
            return back()
                ->withInput()
                ->with('error', $result['message']);
        }

        $request->session()->forget(self::COUPON_SESSION_KEY);
        $request->session()->forget(self::SHIPPING_COUPON_SESSION_KEY);

        return redirect()
            ->route('checkout.success', ['orderNumber' => $result['order']->SoDonHang])
            ->with('success', $result['message']);
    }

    /**
     * Hiển thị trang Đặt hàng thành công kèm hướng dẫn chuyển khoản (nếu chọn Chuyển khoản).
     */
    public function success(Request $request, string $orderNumber): View
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $orderData = $this->checkoutService->getOrderForCustomer($orderNumber, (int) $user->getKey());
        abort_if($orderData === null, 404);

        $bankTransferConfig = config('storefront.bank_transfer', []);
        $transferNote = str_replace(
            '{ORDER_NUMBER}',
            $orderData['order']->SoDonHang,
            (string) ($bankTransferConfig['transfer_note_prefix'] ?? 'CM {ORDER_NUMBER}')
        );
        $bankTransferConfigured = BankTransfer::isConfigured($bankTransferConfig);
        $isPendingBankTransfer = ($orderData['payment']->PhuongThuc ?? '') === 'bank_transfer'
            && ($orderData['payment']->TrangThai ?? '') === 'pending';

        return view('checkout.success', [
            'order' => $orderData['order'],
            'items' => $orderData['items'],
            'payment' => $orderData['payment'],
            'coupon' => $orderData['coupon'],
            'bankTransferConfig' => $bankTransferConfig,
            'bankTransferConfigured' => $bankTransferConfigured,
            'transferNote' => $transferNote,
            'qrImageUrl' => $isPendingBankTransfer && $bankTransferConfigured
                ? VietQr::imageUrl($bankTransferConfig, (int) round((float) $orderData['order']->TongTien), $transferNote)
                : null,
        ]);
    }
}
